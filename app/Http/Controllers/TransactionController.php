<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Menu;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Transaction;
use App\Models\CashShift;
use App\Support\Qty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransactionController extends Controller
{
    // Menampilkan daftar transaksi
    public function index(Request $request)
    {
        $query = Transaction::with([
            'channel',
            'paymentMethod',
            'user',
            'details.menu'
        ]);

        if (!auth()->user()->isOwner()) {
            $query->whereDate('created_at', today());
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('invoice_code', 'like', "%{$search}%")
                    ->orWhereHas('details.menu', function ($qMenu) use ($search) {
                        $qMenu->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('channel_id')) {
            $query->where('channel_id', $request->channel_id);
        }

        if ($request->filled('payment_method_id')) {
            $query->where('payment_method_id', $request->payment_method_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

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

        $transactions = $query->paginate(15)->withQueryString();

        $channels = Channel::where('is_active', true)->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();

        return view('pos.index', compact(
            'transactions',
            'channels',
            'paymentMethods'
        ));
    }

    // Menampilkan halaman pembuatan transaksi
    public function create()
    {
        $menus = Menu::with('ingredients')
            ->where('is_available', true)
            ->get();

        $channels = Channel::where('is_active', true)->get();
        $paymentMethods = PaymentMethod::where('is_active', true)->get();
        $outlets = Outlet::where('is_active', true)->get();

        $activeShift = CashShift::where('user_id', Auth::id())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        return view('pos.create', compact(
            'menus',
            'channels',
            'paymentMethods',
            'outlets',
            'activeShift'
        ));
    }

    // Menyimpan transaksi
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
            'payment_proof' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => strtolower(PaymentMethod::find($request->payment_method_id)?->name ?? '') === 'transfer'),
                'nullable', 'image', 'max:4096',
            ],
        ], [
            'cashier_name.required' => 'Nama kasir yang melayani wajib diisi.',
            'outlet_name.required' => 'Outlet wajib dipilih.',
            'payment_proof.required' => 'Foto bukti transfer wajib dilampirkan.',
            'items.required' => 'Pilih minimal 1 menu sebelum menyimpan pesanan.',
        ]);

        try {
            $paymentMethod = PaymentMethod::findOrFail(
                $request->payment_method_id
            );

            $isMidtrans = strtolower(trim($paymentMethod->name)) === 'midtrans';

            $transaction = DB::transaction(function () use (
                $request,
                $paymentMethod,
                $isMidtrans
            ) {
                // Mengunci shift kasir aktif
                $activeShift = CashShift::where('user_id', Auth::id())
                    ->where('status', 'open')
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();

                if (!$activeShift) {
                    throw new \Exception(
                        'Silakan buka shift kasir terlebih dahulu sebelum membuat transaksi.'
                    );
                }

                $totalAmount = 0;
                $totalHpp = 0;
                $detailsData = [];

                // Validasi stok dan hitung total transaksi
                foreach ($request->items as $item) {
                    $menu = Menu::with('ingredients')
                        ->findOrFail($item['menu_id']);

                    $qty = (int) $item['qty'];

                    foreach ($menu->ingredients as $ingredient) {
                        $needed = $ingredient->pivot->quantity_needed * $qty;

                        if ($ingredient->stock < $needed) {
                            $sisa = Qty::format($ingredient->stock);

                            throw new \Exception(
                                "Stok {$ingredient->name} kurang (sisa {$sisa} {$ingredient->unit}) untuk {$menu->name}."
                            );
                        }
                    }

                    $unitPrice = $menu->price;
                    $unitHpp = $menu->hpp;
                    $subtotal = $unitPrice * $qty;

                    $totalAmount += $subtotal;
                    $totalHpp += $unitHpp * $qty;

                    $detailsData[] = [
                        'menu' => $menu,
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'unit_hpp' => $unitHpp,
                        'subtotal' => $subtotal,
                    ];
                }

                // Membuat transaksi
                $transaction = Transaction::create([
                    'invoice_code' => 'PB-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'user_id' => Auth::id(),
                    'cash_shift_id' => $activeShift->id,
                    'cashier_name' => $activeShift->cashier_name,
                    'outlet_name' => $activeShift->outlet_name,
                    'channel_id' => $request->channel_id,
                    'payment_method_id' => $paymentMethod->id,
                    'total_amount' => $totalAmount,
                    'total_hpp' => $totalHpp,
                    'status' => 'diproses',
                    'payment_status' => $isMidtrans ? 'pending' : 'paid',
                    'paid_at' => $isMidtrans ? null : now(),
                    'notes' => $request->notes,
                    'payment_proof' => strtolower($paymentMethod->name) === 'transfer'
                        ? $request->file('payment_proof')->store('bukti-transfer', 'local')
                        : null,
                ]);

                // Menyimpan detail transaksi dan mengurangi stok
                foreach ($detailsData as $detail) {
                    $transaction->details()->create([
                        'menu_id' => $detail['menu']->id,
                        'qty' => $detail['qty'],
                        'unit_price' => $detail['unit_price'],
                        'unit_hpp' => $detail['unit_hpp'],
                        'subtotal' => $detail['subtotal'],
                    ]);

                    foreach ($detail['menu']->ingredients as $ingredient) {
                        $used = $ingredient->pivot->quantity_needed * $detail['qty'];

                        $ingredient->decrement('stock', $used);
                    }
                }

                return $transaction;
            });

            // Jika menggunakan Midtrans, arahkan ke halaman pembayaran
            if ($isMidtrans) {
                return redirect()->route('midtrans.create', $transaction);
            }

            return redirect()
                ->route('transactions.index')
                ->with(
                    'success',
                    'Pesanan berhasil dibuat! Stok bahan baku otomatis terpotong.'
                );

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    // Mengubah status transaksi
    public function updateStatus(Request $request, Transaction $transaction)
    {
        $request->validate([
            'status' => 'required|in:selesai,dibatalkan',
        ]);

        $result = DB::transaction(function () use ($request, $transaction) {

            $lockedTransaction = Transaction::whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->status !== 'diproses') {
                return false;
            }

            // Transaksi Midtrans harus sudah dibayar sebelum diselesaikan
            if (
                $request->status === 'selesai' &&
                $lockedTransaction->payment_status !== 'paid'
            ) {
                return false;
            }

            // Transaksi yang belum dibayar tidak boleh dibatalkan lewat antrean
            if (
                $request->status === 'dibatalkan' &&
                $lockedTransaction->payment_status === 'pending'
            ) {
                return false;
            }

            // Mengembalikan stok jika transaksi dibatalkan
            if ($request->status === 'dibatalkan') {
                $lockedTransaction->load('details.menu.ingredients');

                foreach ($lockedTransaction->details as $detail) {
                    foreach ($detail->menu->ingredients as $ingredient) {
                        $returned = $ingredient->pivot->quantity_needed * $detail->qty;

                        $ingredient->increment('stock', $returned);
                    }
                }
            }

            $lockedTransaction->update([
                'status' => $request->status,
            ]);

            return true;
        });

        if (!$result) {
            return back()->with(
                'error',
                'Status pembayaran atau pesanan belum memenuhi syarat untuk perubahan ini.'
            );
        }

        $msg = $request->status === 'selesai'
            ? "Pesanan {$transaction->invoice_code} ditandai SELESAI."
            : "Pesanan {$transaction->invoice_code} DIBATALKAN dan stok bahan baku telah dikembalikan.";

        return back()->with('success', $msg);
    }

    public function proof(Transaction $transaction)
    {
        abort_unless($transaction->payment_proof && (auth()->user()->isOwner() || $transaction->user_id === auth()->id()), 403);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($transaction->payment_proof);
    }

    // Menampilkan struk transaksi
    public function receipt(Transaction $transaction)
    {
        $transaction->load([
            'channel',
            'paymentMethod',
            'user',
            'details.menu'
        ]);

        return view('pos.receipt', compact('transaction'));
    }
}
