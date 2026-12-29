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
    Schema::table('ingredients', function (Blueprint $table) {
        $table->enum('type', ['utama', 'pelengkap'])->default('utama')->after('name');
        $table->date('expired_date')->nullable()->after('cost_per_unit');
    });
}

public function down(): void
{
    Schema::table('ingredients', function (Blueprint $table) {
        $table->dropColumn(['type', 'expired_date']);
    });
}
};
