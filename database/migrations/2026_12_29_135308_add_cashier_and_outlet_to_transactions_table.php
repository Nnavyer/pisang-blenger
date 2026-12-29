<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('transactions', function (Blueprint $table) {
        if (!Schema::hasColumn('transactions', 'cashier_name')) {
            $table->string('cashier_name')->nullable()->after('user_id');
        }
        if (!Schema::hasColumn('transactions', 'outlet_name')) {
            $table->string('outlet_name')->nullable()->after('cashier_name');
        }
    });
}

public function down(): void
{
    Schema::table('transactions', function (Blueprint $table) {
        if (Schema::hasColumn('transactions', 'cashier_name')) {
            $table->dropColumn('cashier_name');
        }
        if (Schema::hasColumn('transactions', 'outlet_name')) {
            $table->dropColumn('outlet_name');
        }
    });
}
};
