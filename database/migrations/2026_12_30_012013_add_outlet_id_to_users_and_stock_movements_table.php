<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'outlet_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('outlet_id')
                    ->nullable()
                    ->after('outlet_name')
                    ->constrained('outlets')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('stock_movements', 'outlet_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->foreignId('outlet_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('outlets')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stock_movements', 'outlet_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('outlet_id');
            });
        }

        if (Schema::hasColumn('users', 'outlet_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('outlet_id');
            });
        }
    }
};