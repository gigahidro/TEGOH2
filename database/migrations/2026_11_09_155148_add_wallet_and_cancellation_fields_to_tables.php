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
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('wallet_balance', 12, 2)->default(0.00)->after('status');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cancelled_by', 20)->nullable()->after('status'); // STUDENT, TUTOR, ADMIN
            $table->text('cancellation_reason')->nullable()->after('cancelled_by');
            $table->decimal('cancellation_fee', 12, 2)->default(0.00)->after('cancellation_reason');
            $table->decimal('refund_amount', 12, 2)->default(0.00)->after('cancellation_fee');
            $table->timestamp('cancelled_at')->nullable()->after('refund_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'cancelled_by',
                'cancellation_reason',
                'cancellation_fee',
                'refund_amount',
                'cancelled_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('wallet_balance');
        });
    }
};
