<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Outlet;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = StockTransfer::with([
            'outlet',
            'sender',
            'receiver',
            'items.ingredient',
        ])->latest('sent_at');

        if (!$user->isOwner()) {
            $query->where('outlet_id', $user->outlet_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('outlet_id') && $user->isOwner()) {
            $query->where('outlet_id', $request->outlet_id);
        }

        $transfers = $query->paginate(10)->withQueryString();
        $outlets = $user->isOwner() ? Outlet::where('is_active', true)->get() : collect();

        return view('stock-transfers.index', compact('transfers', 'outlets'));
    }

    public function create()
    {
        $outlets = Outlet::where('is_active', true)->orderBy('name')->get();
        $ingredients = Ingredient::orderBy('name')->get();

        return view('stock-transfers.create', compact('outlets', 'ingredients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'outlet_id' => 'required|exists:outlets,id',
            'notes' => 'nullable|string|max:500',
            'items' => 'required|array|min:1',
            'items.*.ingredient_id' => 'required|exists:ingredients,id',
            'items.*.qty_sent' => 'required|numeric|min:0.01',
        ], [
            'outlet_id.required' => 'Pilih outlet tujuan terlebih dahulu.',
            'items.required' => 'Tambahkan minimal 1 bahan yang dikirim.',
        ]);

        try {
            $transfer = DB::transaction(function () use ($request) {
                $transfer = StockTransfer::create([
                    'transfer_code' => 'TRF-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
                    'outlet_id' => $request->outlet_id,
                    'sent_by' => Auth::id(),
                    'status' => 'dikirim',
                    'sent_at' => now(),
                    'notes' => $request->notes,
                ]);

                foreach ($request->items as $item) {
                    $transfer->items()->create([
                        'ingredient_id' => $item['ingredient_id'],
                        'qty_sent' => $item['qty_sent'],
                    ]);
                }

                return $transfer;
            });

            return redirect()
                ->route('stock-transfers.index')
                ->with('success', "Pengiriman {$transfer->transfer_code} berhasil dibuat dan menunggu konfirmasi outlet.");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Gagal membuat pengiriman: ' . $e->getMessage());
        }
    }

    public function confirmReceive(Request $request, StockTransfer $stockTransfer)
    {
        $user = Auth::user();

        if ($user->isOwner()) {
            return back()->with('error', 'Konfirmasi penerimaan hanya dilakukan oleh Crew outlet tujuan.');
        }

        if ((int) $stockTransfer->outlet_id !== (int) $user->outlet_id) {
            abort(403, 'Pengiriman ini bukan untuk outlet kamu.');
        }

        $request->validate([
            'receive_notes' => 'nullable|string|max:500',
            'items' => 'required|array',
            'items.*.qty_received' => 'required|numeric|min:0',
        ]);

        try {
            $resultStatus = DB::transaction(function () use ($request, $stockTransfer, $user) {
                $locked = StockTransfer::whereKey($stockTransfer->id)
                    ->with('items.ingredient')
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== 'dikirim') {
                    throw new \Exception('Pengiriman ini sudah diproses sebelumnya.');
                }

                $hasMismatch = false;

                foreach ($locked->items as $item) {
                    $qtyReceived = (float) ($request->input("items.{$item->id}.qty_received", $item->qty_sent));

                    if (abs($qtyReceived - (float) $item->qty_sent) > 0.0001) {
                        $hasMismatch = true;
                    }

                    $item->update([
                        'qty_received' => $qtyReceived,
                    ]);

                    if ($qtyReceived <= 0) {
                        continue;
                    }

                    // 1. Update stok di tabel pivot outlet_ingredients
                    $pivotRow = DB::table('outlet_ingredients')
                        ->where('outlet_id', $locked->outlet_id)
                        ->where('ingredient_id', $item->ingredient_id)
                        ->lockForUpdate()
                        ->first();

                    if ($pivotRow) {
                        $stockBefore = (float) $pivotRow->stock;
                        $stockAfter = $stockBefore + $qtyReceived;

                        DB::table('outlet_ingredients')
                            ->where('id', $pivotRow->id)
                            ->update([
                                'stock' => $stockAfter,
                                'updated_at' => now(),
                            ]);
                    } else {
                        $stockBefore = 0.0;
                        $stockAfter = $qtyReceived;

                        DB::table('outlet_ingredients')->insert([
                            'outlet_id' => $locked->outlet_id,
                            'ingredient_id' => $item->ingredient_id,
                            'stock' => $stockAfter,
                            'min_stock' => $item->ingredient?->min_stock ?? 10,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    // 2. Catat di stock_movements
                    StockMovement::create([
                        'ingredient_id' => $item->ingredient_id,
                        'user_id' => $user->id,
                        'outlet_id' => $locked->outlet_id,
                        'type' => 'transfer_in',
                        'quantity' => $qtyReceived,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'note' => "Terima stok {$locked->transfer_code}" . ($hasMismatch ? ' (ada selisih)' : ''),
                    ]);
                }

                $finalStatus = $hasMismatch ? 'bermasalah' : 'diterima';

                $locked->update([
                    'status' => $finalStatus,
                    'received_by' => $user->id,
                    'received_at' => now(),
                    'receive_notes' => $request->receive_notes,
                ]);

                return $finalStatus;
            });

            $msg = $resultStatus === 'diterima'
                ? "Pengiriman {$stockTransfer->transfer_code} berhasil dikonfirmasi DITERIMA."
                : "Pengiriman {$stockTransfer->transfer_code} dikonfirmasi dengan catatan SELISIH/BERMASALAH.";

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancel(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->status !== 'dikirim') {
            return back()->with('error', 'Hanya pengiriman berstatus Dikirim yang dapat dibatalkan.');
        }

        $stockTransfer->update([
            'status' => 'dibatalkan',
        ]);

        return back()->with('success', "Pengiriman {$stockTransfer->transfer_code} berhasil dibatalkan.");
    }
}