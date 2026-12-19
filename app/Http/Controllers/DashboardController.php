<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\DB;
>>>>>>> rafif

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = now()->toDateString();

        // Bahan baku yang stoknya menipis (<= min_stock)
        $lowStocks = Ingredient::whereColumn('stock', '<=', 'min_stock')->get();

        // 5 transaksi terakhir
        $recentTransactions = Transaction::with(['channel', 'paymentMethod'])
            ->latest()
            ->take(5)
            ->get();

        if ($user->isOwner()) {
<<<<<<< HEAD
            $todaySales = Transaction::whereDate('created_at', $today)
                ->where('status', 'selesai')
                ->sum('total_amount');

            $todayHpp = Transaction::whereDate('created_at', $today)
                ->where('status', 'selesai')
                ->sum('total_hpp');

            $todayProfit = $todaySales - $todayHpp;
            $totalUsers = User::count();

            return view('dashboard.owner', compact(
                'todaySales', 'todayHpp', 'todayProfit', 'totalUsers', 'lowStocks', 'recentTransactions'
=======
            $todayTrx = Transaction::whereDate('created_at', $today)
                ->where('status', 'selesai');

            $todayOmzet = (clone $todayTrx)->sum('total_amount');
            $todaySales = $todayOmzet; // jaga-jaga kalau masih ada yang manggil $todaySales
            $todayHpp = (clone $todayTrx)->sum('total_hpp');
            $todayProfit = $todayOmzet - $todayHpp;
            $todayCount = (clone $todayTrx)->count();
            $totalUsers = User::count();

            // Data Grafik Jam Ramai Outlet (Operasional 10:00 - 22:00)
            $hourlyRaw = Transaction::select(
                    DB::raw('HOUR(created_at) as hour'),
                    DB::raw('COUNT(*) as total_orders')
                )
                ->where('status', 'selesai')
                ->groupBy('hour')
                ->pluck('total_orders', 'hour')
                ->toArray();

            $hours = [];
            $orderCounts = [];
            for ($h = 10; $h <= 22; $h++) {
                $hours[] = sprintf('%02d:00', $h);
                $orderCounts[] = $hourlyRaw[$h] ?? 0;
            }

            return view('dashboard.owner', compact(
                'todayOmzet', 'todaySales', 'todayHpp', 'todayProfit', 'todayCount',
                'totalUsers', 'lowStocks', 'recentTransactions', 'hours', 'orderCounts'
>>>>>>> rafif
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