<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_status')
                ->default('paid')
                ->after('status');

            $table->string('snap_token')
                ->nullable()
                ->after('payment_status');

            $table->string('midtrans_transaction_id')
                ->nullable()
                ->after('snap_token');

            $table->string('payment_type')
                ->nullable()
                ->after('midtrans_transaction_id');

            $table->timestamp('paid_at')
                ->nullable()
                ->after('payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn([
                'payment_status',
                'snap_token',
                'midtrans_transaction_id',
                'payment_type',
                'paid_at',
            ]);
        });
    }
};
