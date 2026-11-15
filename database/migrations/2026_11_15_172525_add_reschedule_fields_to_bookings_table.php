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
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('reschedule_status', 30)->nullable()->after('tutor_confirmed_at');
            $table->string('reschedule_requested_by', 20)->nullable()->after('reschedule_status');
            $table->text('reschedule_reason')->nullable()->after('reschedule_requested_by');
            $table->date('reschedule_proposed_date')->nullable()->after('reschedule_reason');
            $table->time('reschedule_proposed_start_time')->nullable()->after('reschedule_proposed_date');
            $table->time('reschedule_proposed_end_time')->nullable()->after('reschedule_proposed_start_time');
            $table->timestamp('reschedule_requested_at')->nullable()->after('reschedule_proposed_end_time');
            $table->timestamp('reschedule_responded_at')->nullable()->after('reschedule_requested_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'reschedule_status',
                'reschedule_requested_by',
                'reschedule_reason',
                'reschedule_proposed_date',
                'reschedule_proposed_start_time',
                'reschedule_proposed_end_time',
                'reschedule_requested_at',
                'reschedule_responded_at',
            ]);
        });
    }
};
