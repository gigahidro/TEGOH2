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
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 30); // TOP_UP, WITHDRAWAL, BOOKING_PAYMENT, BOOKING_REFUND, TUTOR_EARNING, TUTOR_COMPENSATION
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('PENDING'); // PENDING, COMPLETED, REJECTED, CANCELLED
            $table->string('payment_method', 50)->nullable(); // BANK_BCA, BANK_MANDIRI, BANK_BRI, QRIS, WALLET
            $table->string('proof_url')->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_number', 50)->nullable();
            $table->string('bank_account_name', 150)->nullable();
            $table->string('reference_id', 100)->nullable();
            $table->string('description')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
