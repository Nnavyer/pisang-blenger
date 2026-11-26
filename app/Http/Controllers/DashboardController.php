<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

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