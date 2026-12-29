<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Database\Query\JoinClause;

class MenuAnalysisController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->isOwner()) {
            abort(403, 'Halaman ini hanya dapat diakses Owner.');
        }

        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $startDate = $request->start_date;
        $endDate = $request->end_date;

        // Mengambil seluruh menu beserta data penjualan yang sudah dibayar.
        // Menu yang belum pernah terjual tetap ditampilkan.
        $menus = Menu::query()
            ->leftJoin(
                'transaction_details',
                'menus.id',
                '=',
                'transaction_details.menu_id'
            )
            ->leftJoin('transactions', function (JoinClause $join) use ($startDate, $endDate) {
                $join->on(
                    'transactions.id',
                    '=',
                    'transaction_details.transaction_id'
                )
                ->where('transactions.status', '=', 'selesai')
                ->where('transactions.payment_status', '=', 'paid');

                if ($startDate) {
                    $join->whereDate('transactions.created_at', '>=', $startDate);
                }

                if ($endDate) {
                    $join->whereDate('transactions.created_at', '<=', $endDate);
                }
            })
            ->select(
                'menus.id',
                'menus.name',
                'menus.category'
            )
            ->selectRaw('
                COALESCE(SUM(
                    CASE WHEN transactions.id IS NOT NULL
                    THEN transaction_details.qty ELSE 0 END
                ), 0) as total_sold
            ')
            ->selectRaw('
                COALESCE(SUM(
                    CASE WHEN transactions.id IS NOT NULL
                    THEN transaction_details.subtotal ELSE 0 END
                ), 0) as total_revenue
            ')
            ->selectRaw('
                COUNT(DISTINCT transactions.id) as transaction_count
            ')
            ->groupBy('menus.id', 'menus.name', 'menus.category')
            ->orderByDesc('total_sold')
            ->orderByDesc('total_revenue')
            ->get();

        // Rekap hanya transaksi selesai dan sudah dibayar.
        $transactionQuery = Transaction::where('status', 'selesai')
            ->where('payment_status', 'paid');

        if ($startDate) {
            $transactionQuery->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $transactionQuery->whereDate('created_at', '<=', $endDate);
        }

        $totalTransactions = (clone $transactionQuery)->count();

        $totalOmzet = (clone $transactionQuery)->sum('total_amount');

        $totalMenuSold = $menus->sum('total_sold');

        $bestSellingMenu = $menus->first();

        $leastSellingMenu = $menus->last();

        return view('reports.menu-analysis', compact(
            'menus',
            'startDate',
            'endDate',
            'totalTransactions',
            'totalOmzet',
            'totalMenuSold',
            'bestSellingMenu',
            'leastSellingMenu'
        ));
    }
}
