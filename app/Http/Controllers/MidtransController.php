<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransController extends Controller
{
    private function configureMidtrans(): void
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    /**
     * Membuat Snap Token untuk transaksi.
     */
    public function createSnap(Transaction $transaction)
    {
        $user = auth()->user();

        // Membatasi akses transaksi
        if (
            !$user->isOwner() &&
            (int) $transaction->user_id !== (int) $user->id
        ) {
            abort(403, 'Kamu tidak memiliki akses ke transaksi ini.');
        }

        $transaction->load('paymentMethod');

        // Memastikan metode pembayaran adalah Pembayaran Lainnya
        if (strtolower(trim($transaction->paymentMethod?->name ?? '')) !== 'pembayaran lainnya') {
            return back()->with(
                'error',
                'Transaksi ini tidak menggunakan pembayaran Midtrans (Pembayaran Lainnya).'
            );
        }

        if ($transaction->payment_status === 'paid') {
            return back()->with('error', 'Transaksi ini sudah dibayar.');
        }

        if (
            $transaction->payment_status !== 'pending' ||
            $transaction->status !== 'diproses'
        ) {
            return back()->with(
                'error',
                'Status pembayaran transaksi tidak valid.'
            );
        }

        if ($transaction->snap_token) {
            return view('pos.payment', compact('transaction'));
        }

        $this->configureMidtrans();

        try {
            $params = [
                'transaction_details' => [
                    'order_id' => $transaction->invoice_code,
                    'gross_amount' => (int) round($transaction->total_amount),
                ],
                'customer_details' => [
                    'first_name' => $transaction->cashier_name,
                ],
                'callbacks' => [
                    'finish' => route('transactions.index'),
                ],
            ];

            $snapToken = Snap::getSnapToken($params);

            $transaction->update([
                'snap_token' => $snapToken,
            ]);

            return view('pos.payment', compact('transaction'));
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Error: ' . $e->getMessage());

            return back()->with(
                'error',
                'Gagal menghubungkan pembayaran ke Midtrans. Silakan coba lagi.'
            );
        }
    }

    /**
     * Konfirmasi pembayaran lokal (hanya untuk testing di localhost tanpa ngrok).
     */
    public function confirmLocalPayment(Request $request, Transaction $transaction)
    {
        abort_unless(app()->environment('local'), 403);

        $user = auth()->user();
        if (
            !$user->isOwner() &&
            (int) $transaction->user_id !== (int) $user->id
        ) {
            abort(403, 'Kamu tidak memiliki akses ke transaksi ini.');
        }

        if (
            $transaction->payment_status === 'pending' &&
            $transaction->status === 'diproses'
        ) {
            $transaction->update([
                'payment_status' => 'paid',
                'payment_type' => $request->input('payment_type') ?: null,
                'midtrans_transaction_id' => $request->input('transaction_id') ?: null,
                'paid_at' => $transaction->paid_at ?? now(),
            ]);
        }

        return redirect()
            ->route('transactions.index')
            ->with(
                'success',
                "Pembayaran {$transaction->invoice_code} berhasil dikonfirmasi (mode lokal)."
            );
    }

    /**
     * Menerima notifikasi pembayaran dari Midtrans.
     */
    public function notification(Request $request)
    {
        $payload = $request->all();

        $serverKey = config('services.midtrans.server_key');

        $signature = hash(
            'sha512',
            ($payload['order_id'] ?? '') .
            ($payload['status_code'] ?? '') .
            ($payload['gross_amount'] ?? '') .
            $serverKey
        );

        if (!hash_equals($signature, $payload['signature_key'] ?? '')) {
            return response()->json([
                'message' => 'Invalid signature',
            ], 403);
        }

        $transaction = Transaction::where(
            'invoice_code',
            $payload['order_id'] ?? ''
        )->first();

        if (!$transaction) {
            return response()->json([
                'message' => 'Transaction not found',
            ], 404);
        }

        $transaction->load('paymentMethod');

        if (strtolower(trim($transaction->paymentMethod?->name ?? '')) !== 'pembayaran lainnya') {
            return response()->json([
                'message' => 'Invalid payment method',
            ], 422);
        }

        // Memastikan nominal pembayaran sesuai dengan transaksi
        $receivedAmount = number_format(
            (float) ($payload['gross_amount'] ?? 0),
            2,
            '.',
            ''
        );

        $expectedAmount = number_format(
            (float) $transaction->total_amount,
            2,
            '.',
            ''
        );

        if ($receivedAmount !== $expectedAmount) {
            Log::warning('Midtrans amount mismatch', [
                'invoice' => $transaction->invoice_code,
                'received' => $receivedAmount,
                'expected' => $expectedAmount,
            ]);

            return response()->json([
                'message' => 'Payment amount mismatch',
            ], 422);
        }

        DB::transaction(function () use ($transaction, $payload) {
            $locked = Transaction::whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            $status = $payload['transaction_status'] ?? '';
            $fraud = $payload['fraud_status'] ?? '';

            // Pembayaran berhasil
            if (
                $status === 'settlement' ||
                ($status === 'capture' && $fraud === 'accept')
            ) {
                // Jangan mengaktifkan kembali transaksi yang sudah dibatalkan
                if (
                    in_array($locked->payment_status, [
                        'expired',
                        'cancelled',
                        'failed',
                    ]) ||
                    $locked->status === 'dibatalkan'
                ) {
                    return;
                }

                $locked->update([
                    'payment_status' => 'paid',
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
                    'payment_type' => $payload['payment_type'] ?? null,
                    'paid_at' => $locked->paid_at ?? now(),
                ]);

                return;
            }

            // Pembayaran masih menunggu
            if ($status === 'pending') {
                if ($locked->payment_status === 'pending') {
                    return;
                }

                return;
            }

            // Pembayaran gagal, expired, atau dibatalkan
            $failureStatuses = [
                'expire' => 'expired',
                'cancel' => 'cancelled',
                'deny' => 'failed',
            ];

            if (!isset($failureStatuses[$status])) {
                return;
            }

            // Jangan mengubah transaksi yang sudah dibayar
            if ($locked->payment_status === 'paid') {
                return;
            }

            $locked->update([
                'payment_status' => $failureStatuses[$status],
            ]);

            // Pengembalian stok hanya dilakukan sekali
            if ($locked->status === 'diproses') {
                $locked->load('details.menu.ingredients');

                foreach ($locked->details as $detail) {
                    if (!$detail->menu) {
                        continue;
                    }

                    foreach ($detail->menu->ingredients as $ingredient) {
                        $restoreQuantity =
                            (float) $detail->qty *
                            (float) $ingredient->pivot->quantity_needed;

                        $lockedIngredient = Ingredient::whereKey($ingredient->id)
                            ->lockForUpdate()
                            ->first();

                        if ($lockedIngredient) {
                            $lockedIngredient->increment(
                                'stock',
                                $restoreQuantity
                            );
                        }
                    }
                }

                $locked->update([
                    'status' => 'dibatalkan',
                ]);
            }
        });

        return response()->json([
            'message' => 'Notification processed',
        ]);
    }
}