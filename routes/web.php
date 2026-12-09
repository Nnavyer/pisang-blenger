<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChannelPaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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
    });
});