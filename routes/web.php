<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ChannelPaymentController;
use App\Http\Controllers\IngredientController;
use App\Http\Controllers\StockOpnameController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\IngredientReportController;
use App\Http\Controllers\CashShiftController;
use App\Http\Controllers\MenuAnalysisController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\StockTransferController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/midtrans/notification', [MidtransController::class, 'notification'])
    ->name('midtrans.notification');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Transaksi Kasir, Riwayat & Cetak Struk (Owner + Crew)
    Route::get('/pos', [TransactionController::class, 'create'])->name('pos.create');
    Route::post('/pos', [TransactionController::class, 'store'])->name('pos.store');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::patch('/transactions/{transaction}/status', [TransactionController::class, 'updateStatus'])->name('transactions.updateStatus');
    Route::get('/transactions/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('transactions.receipt');

    // Daftar bahan & Restock: Owner + Crew
    Route::get('ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::get('ingredients/{ingredient}/restock', [IngredientController::class, 'restockForm'])->name('ingredients.restock.form');
    Route::post('ingredients/{ingredient}/restock', [IngredientController::class, 'restock'])->name('ingredients.restock');

    // Stock Opname: Owner + Crew
    Route::resource('stock-opnames', StockOpnameController::class)->only(['index', 'create', 'store']);

    // Riwayat Pergerakan Stok
    Route::get('stock-movements', [StockMovementController::class, 'index'])
        ->name('stock-movements.index');

    // Laporan Bahan Baku
    Route::get('/reports/ingredients', [IngredientReportController::class, 'index'])
        ->name('reports.ingredients');

    // Manajemen Shift Kasir
    Route::get('/cash-shifts', [CashShiftController::class, 'index'])
        ->name('cash-shifts.index');

    Route::post('/cash-shifts', [CashShiftController::class, 'store'])
        ->name('cash-shifts.store');

    Route::get('/cash-shifts/{cashShift}', [CashShiftController::class, 'show'])
        ->name('cash-shifts.show');

    Route::post('/cash-shifts/{cashShift}/close', [CashShiftController::class, 'close'])
        ->name('cash-shifts.close');

    Route::get('/reports/menu-analysis', [MenuAnalysisController::class, 'index'])
        ->name('reports.menu-analysis');

    // Pembayaran Midtrans
    Route::get('/transactions/{transaction}/payment', [MidtransController::class, 'createSnap'])
        ->name('midtrans.create');

    Route::post('/midtrans/{transaction}/confirm-local', [MidtransController::class, 'confirmLocalPayment'])
        ->name('midtrans.confirmLocal');

    Route::get('/stock-transfers', [StockTransferController::class, 'index'])
    ->name('stock-transfers.index');

    Route::post('/stock-transfers/{stockTransfer}/receive', [StockTransferController::class, 'confirmReceive'])
        ->name('stock-transfers.receive');

    // Area khusus Owner (Admin)
    Route::middleware('role:owner')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);

        // Master Channel & Metode Pembayaran (Khusus Owner)
        Route::get('/master-channel-payment', [ChannelPaymentController::class, 'index'])->name('master.channel-payment.index');

        Route::post('/channels', [ChannelPaymentController::class, 'storeChannel'])->name('channels.store');
        Route::put('/channels/{channel}', [ChannelPaymentController::class, 'updateChannel'])->name('channels.update');
        Route::delete('/channels/{channel}', [ChannelPaymentController::class, 'destroyChannel'])->name('channels.destroy');

        Route::post('/payment-methods', [ChannelPaymentController::class, 'storePayment'])->name('payment-methods.store');
        Route::put('/payment-methods/{paymentMethod}', [ChannelPaymentController::class, 'updatePayment'])->name('payment-methods.update');
        Route::delete('/payment-methods/{paymentMethod}', [ChannelPaymentController::class, 'destroyPayment'])->name('payment-methods.destroy');

        Route::get('/stock-transfers/create', [StockTransferController::class, 'create'])
            ->name('stock-transfers.create');

        Route::post('/stock-transfers', [StockTransferController::class, 'store'])
            ->name('stock-transfers.store');
            
        Route::patch('/stock-transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])
            ->name('stock-transfers.cancel');

        // Master Menu
        Route::resource('menus', MenuController::class)
            ->except(['show']);

        // Master Outlet (Khusus Owner)
        Route::resource('outlets', OutletController::class)->only(['index', 'store', 'update', 'destroy']);

        // Tambah / Edit / Hapus bahan baku: Owner saja
        Route::resource('ingredients', IngredientController::class)->except(['index', 'show']);

        // Laporan & Export (PDF / CSV)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
        Route::get('/reports/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    });
});