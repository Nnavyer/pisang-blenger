<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Menu;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['channel', 'paymentMethod', 'user', 'details.menu']);

        if (!auth()->user()->isOwner()) {
            $query->whereDate('created_at', today());
        }

        // 1. Search (Kode Invoice atau Nama Menu)
        if ($request->filled('search')) {
            $search =$request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', "\%{$search}%")
                    ->orWhereHas('details.menu', function ($qMenu) use ($search) {
                        $qMenu->where('name', 'like', "\%{$search}%");
                    });
            });
        }

        // 2. Filter (Channel, Metode Bayar, Tanggal, Status)
        if ($request->filled('channel_id')) {
            $query->where('channel_id',$request->channel_id);
        }
        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id',$request->payment_method_id);
        }
        if ($request->filled('status')) {
            $query->where('status',$request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=',$request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=',$request->end_date);
        }

        // 3. Sorting
        switch ($request->sort) {
            case 'oldest':
                $query->oldest();
                break;
            case 'highest':
                $query->orderByDesc('total_amount');
                break;
            case 'lowest':
                $query->orderBy('total_amount');
                break;
            default:
                $query->latest();
                break;
        }

        $transactions =$query->paginate(15)->withQueryString();
        $channels = Channel::where('is_active', true)->get();$paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('pos.index', compact('transactions', 'channels', 'paymentMethods'));
    }

    public function create()
    {
        $menus = Menu::with('ingredients')->where('is_available', true)->get();$channels = Channel::where('is_active', true)->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();$outlets = Outlet::where('is_active', true)->get();

        return view('pos.create', compact('menus', 'channels', 'paymentMethods', 'outlets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cashier_name' => 'required|string|max:100',
            'outlet_name' => 'required|string|max:100',
            'channel_id' => 'required|exists:channels,id',
            'payment_method_id' => 'required|exists:payment_methods,id',
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|exists:menus,id',
            'items.*.qty' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ], [
            'cashier_name.required' => 'Nama kasir yang melayani wajib diisi.',
            'outlet_name.required' => 'Outlet wajib dipilih.',
            'items.required' => 'Pilih minimal 1 menu sebelum menyimpan pesanan.',
        ]);

        try {
            DB::transaction(function () use ($request) {$totalAmount = 0;
                $totalHpp = 0;
                $detailsData = [];

                foreach ($request->items as$item) {
                    $menu = Menu::with('ingredients')->findOrFail($item['menu_id']);
                    $qty = (int)$item['qty'];

                    // Validasi kecukupan stok bahan baku sesuai resep
                    foreach ($menu->ingredients as $ingredient) {$needed = $ingredient->pivot->quantity_needed * $qty;
                        if ($ingredient->stock <$needed) {
                            $sisa = Qty::format($ingredient->stock);
                            throw new \Exception("Stok {$ingredient->name} kurang (sisa {$sisa} {$ingredient->unit}) untuk {$menu->name}.");
                        }
                    }

                    $unitPrice =$menu->price;
                    $unitHpp =$menu->hpp;
                    $subtotal = $unitPrice * $qty;

                    $totalAmount +=$subtotal;
                    $totalHpp += ($unitHpp * $qty);

                    $detailsData[] = [
                        'menu' => $menu,
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'unit_hpp' => $unitHpp,
                        'subtotal' => $subtotal,
                    ];
                }

                $transaction = Transaction::create([
                    'invoice_code' => 'PB-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'user_id' => Auth::id(),
                    'cashier_name' => $request->cashier_name,
                    'outlet_name' => $request->outlet_name,
                    'channel_id' => $request->channel_id,
                    'payment_method_id' => $request->payment_method_id,
                    'total_amount' => $totalAmount,
                    'total_hpp' => $totalHpp,
                    'status' => 'diproses',
                    'notes' => $request->notes,
                ]);

                // Simpan Detail & Potong Stok Otomatis
                foreach ($detailsData as $detail) {$transaction->details()->create([
                        'menu_id' => $detail['menu']->id,
                        'qty' => $detail['qty'],
                        'unit_price' => $detail['unit_price'],
                        'unit_hpp' => $detail['unit_hpp'],
                        'subtotal' => $detail['subtotal'],
                    ]);

                    foreach ($detail['menu']->ingredients as $ingredient) {$used = $ingredient->pivot->quantity_needed * $detail['qty'];
                        $ingredient->decrement('stock',$used);
                    }
                }
            });

            return redirect()->route('transactions.index')->with('success', 'Pesanan berhasil dibuat! Stok bahan baku otomatis terpotong.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Transaction$transaction)
    {
        $request->validate([
            'status' => 'required|in:selesai,dibatalkan',
        ]);

        if ($transaction->status !== 'diproses') {
            return back()->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak bisa diubah lagi.');
        }

        DB::transaction(function () use ($request,$transaction) {
            // Rollback stok bahan baku jika pesanan dibatalkan (misal EDC error)
            if ($request->status === 'dibatalkan') {$transaction->load('details.menu.ingredients');
                foreach ($transaction->details as$detail) {
                    foreach ($detail->menu->ingredients as $ingredient) {$returned = $ingredient->pivot->quantity_needed * $detail->qty;
                        $ingredient->increment('stock',$returned);
                    }
                }
            }

            $transaction->update(['status' =>$request->status]);
        });

        $msg =$request->status === 'selesai'
            ? "Pesanan {$transaction->invoice_code} ditandai SELESAI."
            : "Pesanan {$transaction->invoice_code} DIBATALKAN dan stok bahan baku telah dikembalikan.";

        return back()->with('success', $msg);
    }

    // Struk Transaksi
    public function receipt(Transaction $transaction)
    {
        $transaction->load(['channel', 'paymentMethod', 'user', 'details.menu']);

        return view('pos.receipt', compact('transaction'));
    }
}