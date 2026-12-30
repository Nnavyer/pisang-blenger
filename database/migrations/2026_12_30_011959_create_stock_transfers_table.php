<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_transfers')) {
            Schema::create('stock_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_code')->unique();
                $table->foreignId('outlet_id')->constrained('outlets');
                $table->foreignId('sent_by')->constrained('users');
                $table->foreignId('received_by')->nullable()->constrained('users');
                $table->enum('status', ['dikirim', 'diterima', 'bermasalah', 'dibatalkan'])->default('dikirim');
                $table->timestamp('sent_at')->useCurrent();
                $table->timestamp('received_at')->nullable();
                $table->text('notes')->nullable();
                $table->text('receive_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};