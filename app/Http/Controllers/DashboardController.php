<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $today = now()->toDateString();

        // Bahan baku yang stoknya menipis (<= min_stock)
        $lowStocks = Ingredient::whereColumn('stock', '<=', 'min_stock')->get();

        // 5 transaksi terakhir (eager load relasi user untuk nama kasir & outlet)
        $recentTransactions = Transaction::with(['channel', 'paymentMethod', 'user'])
            ->latest()
            ->take(5)
            ->get();

        if ($user->isOwner()) {
            $startDate = $request->input('start_date', $today);
            $endDate   = $request->input('end_date', $today);

            // Pastikan startDate <= endDate kalau user kebalik input
            if ($startDate > $endDate) {
                [$startDate, $endDate] = [$endDate, $startDate];
            }

            $filteredTrx = Transaction::whereDate('created_at', '>=', $startDate)
                ->whereDate('created_at', '<=', $endDate)
                ->where('status', 'selesai');

            $todayOmzet = (clone $filteredTrx)->sum('total_amount');
            $todaySales = $todayOmzet;
            $todayHpp   = (clone $filteredTrx)->sum('total_hpp');
            $todayProfit = $todayOmzet - $todayHpp;
            $todayCount = (clone $filteredTrx)->count();
            $totalUsers = User::count();

            // Data Grafik Jam Ramai Outlet (Operasional 10:00 - 22:00) sesuai filter tanggal
            $hourlyRaw = (clone $filteredTrx)
                ->select(
                    DB::raw('HOUR(created_at) as hour'),
                    DB::raw('COUNT(*) as total_orders')
                )
                ->groupBy('hour')
                ->pluck('total_orders', 'hour')
                ->toArray();

            $hours = [];
            $orderCounts = [];
            for ($h = 10; $h <= 22; $h++) {
                $hours[] = sprintf('%02d:00', $h);
                $orderCounts[] = $hourlyRaw[$h] ?? 0;
            }

            // Label periode dinamis untuk tampilan
            $isToday = ($startDate === $today && $endDate === $today);
            $periodLabel = $isToday
                ? 'Hari Ini'
                : ($startDate === $endDate
                    ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
                    : \Carbon\Carbon::parse($startDate)->format('d/m/Y') . ' - ' . \Carbon\Carbon::parse($endDate)->format('d/m/Y'));

            return view('dashboard.owner', compact(
                'todayOmzet', 'todaySales', 'todayHpp', 'todayProfit', 'todayCount',
                'totalUsers', 'lowStocks', 'recentTransactions', 'hours', 'orderCounts',
                'startDate', 'endDate', 'periodLabel'
            ));
        }

        // Dashboard khusus Crew (tanpa angka omzet/HPP)
        $todayCount = Transaction::whereDate('created_at', $today)->count();
        $activeOrders = Transaction::where('status', 'diproses')->count();

        return view('dashboard.crew', compact(
            'todayCount', 'activeOrders', 'lowStocks', 'recentTransactions'
        ));
    }
}