<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_code')->unique(); // Contoh: PB-20261126-001
            $table->foreignId('user_id')->constrained(); // Crew yang input
            $table->foreignId('channel_id')->constrained(); // Pilih Channel
            $table->string('payment_method'); // Pilih Cara Bayar (Cash, QRIS, Debit, Transfer, App Merchant)
            $table->decimal('total_amount', 12, 2)->default(0); // Total Omzet
            $table->decimal('total_hpp', 12, 2)->default(0); // Total Modal Bahan Baku
            $table->enum('status', ['diproses', 'selesai', 'dibatalkan'])->default('diproses');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
