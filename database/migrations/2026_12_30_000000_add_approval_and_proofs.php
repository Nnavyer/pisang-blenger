<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $t) {
            $t->string('approval_status')->default('disetujui');
            $t->foreignId('requested_by')->nullable()->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reject_reason')->nullable();
        });
        Schema::create('restock_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ingredient_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->decimal('quantity', 10, 2);
            $t->decimal('approved_quantity', 10, 2)->nullable();
            $t->string('proof_path');
            $t->string('status')->default('menunggu');
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->timestamp('reviewed_at')->nullable();
            $t->string('reject_reason')->nullable();
            $t->timestamps();
        });
        Schema::table('transactions', fn (Blueprint $t) => $t->string('payment_proof')->nullable());
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_requests');
        Schema::table('transactions', fn (Blueprint $t) => $t->dropColumn('payment_proof'));
        Schema::table('ingredients', function (Blueprint $t) {
            $t->dropConstrainedForeignId('requested_by');
            $t->dropConstrainedForeignId('reviewed_by');
            $t->dropColumn(['approval_status', 'reviewed_at', 'reject_reason']);
        });
    }
};
