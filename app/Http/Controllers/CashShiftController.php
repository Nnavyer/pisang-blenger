<?php

namespace App\Http\Controllers;

use App\Models\CashShift;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashShiftController extends Controller
{
    // Menampilkan daftar shift dan rekap
    public function index()
    {
        $user = auth()->user();

        $query = CashShift::with('user')->latest('opened_at');

        if (!$user->isOwner()) {
            $query->where('user_id', $user->id);
        }

        $shifts = $query->paginate(15);

        $activeShift = CashShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        return view('cash-shifts.index', compact(
            'shifts',
            'activeShift'
        ));
    }

    // Membuka shift kasir
    public function store(Request $request)
    {
        $request->validate([
            'opening_cash' => 'required|numeric|min:0',
            'cashier_name' => 'required|string|max:100',
            'outlet_name' => 'required|string|max:100',
        ]);

        $user = auth()->user();

        $existingShift = CashShift::where('user_id', $user->id)
            ->where('status', 'open')
            ->exists();

        if ($existingShift) {
            return back()->with('error', 'Kamu masih memiliki shift yang aktif.');
        }

        CashShift::create([
            'user_id' => $user->id,
            'cashier_name' => $request->cashier_name,
            'outlet_name' => $request->outlet_name,
            'opening_cash' => $request->opening_cash,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return redirect()->route('cash-shifts.index')
            ->with('success', 'Shift kasir berhasil dibuka.');
    }

    // Melihat rincian satu shift
    public function show(CashShift $cashShift)
    {
        $user = auth()->user();

        if (!$user->isOwner() && $cashShift->user_id !== $user->id) {
            abort(403, 'Kamu tidak memiliki akses ke shift ini.');
        }

        $cashShift->load('user');

        // Hanya transaksi selesai dan sudah dibayar yang masuk rekap
        $transactions = $cashShift->transactions()
            ->with(['paymentMethod', 'channel'])
            ->where('status', 'selesai')
            ->where('payment_status', 'paid')
            ->latest()
            ->get();

        $cashSales = $transactions
            ->filter(fn ($trx) => $trx->paymentMethod?->name === 'Cash')
            ->sum('total_amount');

        $nonCashSales = $transactions
            ->filter(fn ($trx) => $trx->paymentMethod?->name !== 'Cash')
            ->sum('total_amount');

        $expectedCash = (float) $cashShift->opening_cash + $cashSales;

        $paymentSummary = $transactions
            ->groupBy(fn ($trx) => $trx->paymentMethod?->name ?? 'Tidak diketahui')
            ->map(fn ($group) => [
                'count' => $group->count(),
                'total' => $group->sum('total_amount'),
            ]);

        return view('cash-shifts.show', compact(
            'cashShift',
            'transactions',
            'cashSales',
            'nonCashSales',
            'expectedCash',
            'paymentSummary'
        ));
    }

    // Menutup shift kasir
    public function close(Request $request, CashShift $cashShift)
    {
        $user = auth()->user();

        if (!$user->isOwner() && $cashShift->user_id !== $user->id) {
            abort(403, 'Kamu tidak memiliki akses ke shift ini.');
        }

        if ($cashShift->status !== 'open') {
            return back()->with('error', 'Shift ini sudah ditutup.');
        }

        $request->validate([
            'closing_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        $canClose = DB::transaction(function () use ($request, $cashShift) {

            $lockedShift = CashShift::whereKey($cashShift->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedShift->status !== 'open') {
                return false;
            }

            // Cegah penutupan jika masih ada pesanan diproses
            $pendingOrders = $lockedShift->transactions()
                ->where('status', 'diproses')
                ->exists();

            // Cegah penutupan jika masih ada pembayaran belum selesai
            $pendingPayments = $lockedShift->transactions()
                ->where('payment_status', 'pending')
                ->exists();

            if ($pendingOrders || $pendingPayments) {
                return false;
            }

            // Hanya transaksi selesai dan sudah dibayar yang dihitung
            $transactions = $lockedShift->transactions()
                ->where('status', 'selesai')
                ->where('payment_status', 'paid')
                ->with('paymentMethod')
                ->get();

            $cashSales = $transactions
                ->filter(fn ($trx) => $trx->paymentMethod?->name === 'Cash')
                ->sum('total_amount');

            $nonCashSales = $transactions
                ->filter(fn ($trx) => $trx->paymentMethod?->name !== 'Cash')
                ->sum('total_amount');

            $expectedCash = (float) $lockedShift->opening_cash + $cashSales;
            $closingCash = (float) $request->closing_cash;

            $lockedShift->update([
                'cash_sales' => $cashSales,
                'non_cash_sales' => $nonCashSales,
                'expected_cash' => $expectedCash,
                'closing_cash' => $closingCash,
                'difference' => $closingCash - $expectedCash,
                'status' => 'closed',
                'closed_at' => now(),
                'notes' => $request->notes,
            ]);

            return true;
        });

        if (!$canClose) {
            return back()->with(
                'error',
                'Shift belum bisa ditutup. Pastikan tidak ada pesanan yang masih diproses atau pembayaran yang belum selesai.'
            );
        }

        return redirect()->route('cash-shifts.show', $cashShift)
            ->with('success', 'Shift berhasil ditutup.');
    }
}
