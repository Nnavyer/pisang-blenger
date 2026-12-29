<?php

use App\Http\Controllers\IngredientController;
use App\Http\Controllers\StockOpnameController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Bahan Baku, Restock & Stock Opname
|--------------------------------------------------------------------------
| File ini di-require dari routes/web.php (satu baris di bagian paling bawah)
| supaya tidak bentrok dengan route modul lain.
*/

Route::middleware('auth')->group(function () {

    // Daftar bahan & Restock: Owner + Crew
    Route::get('ingredients', [IngredientController::class, 'index'])->name('ingredients.index');
    Route::get('ingredients/{ingredient}/restock', [IngredientController::class, 'restockForm'])->name('ingredients.restock.form');
    Route::post('ingredients/{ingredient}/restock', [IngredientController::class, 'restock'])->name('ingredients.restock');

    // Stock Opname: Owner + Crew
    Route::resource('stock-opnames', StockOpnameController::class)->only(['index', 'create', 'store']);

    // Tambah / Edit / Hapus bahan baku: Owner saja
    Route::middleware('role:owner')->group(function () {
        Route::resource('ingredients', IngredientController::class)->except(['index', 'show']);
    });
});
