<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('university', 150);
            $table->string('major', 150);
            $table->integer('semester');
            $table->text('student_card_url');
            $table->text('bio')->nullable();
            $table->decimal('hourly_rate', 12, 2);
            $table->string('verification_status')->default('PENDING'); // PENDING, APPROVED, REJECTED
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0.00);
            $table->integer('total_reviews')->default(0);
            $table->decimal('wallet_balance', 12, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('coverage_districts', function (Blueprint $table) {
            $table->id(); // BIGSERIAL
            $table->string('province', 100);
            $table->string('city', 100);
            $table->string('district_name', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            $table->index(['city', 'district_name']);
        });

        Schema::create('tutor_coverage_areas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tutor_id')->constrained('tutor_profiles')->cascadeOnDelete();
            $table->foreignId('district_id')->constrained('coverage_districts')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['tutor_id', 'district_id']);
        });

        Schema::create('availability_slots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tutor_id')->constrained('tutor_profiles')->cascadeOnDelete();
            $table->smallInteger('day_of_week'); // 0=Sun, 6=Sat
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('booking_code', 30)->unique();
            $table->foreignUuid('student_id')->constrained('users');
            $table->foreignUuid('tutor_id')->constrained('tutor_profiles');
            $table->foreignId('district_id')->constrained('coverage_districts');
            $table->string('subject_name', 100);
            $table->text('learning_address');
            $table->text('gmaps_link');
            $table->text('address_notes')->nullable();
            $table->date('scheduled_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('total_hours', 4, 2);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('platform_fee', 12, 2);
            $table->decimal('tutor_earnings', 12, 2);
            $table->string('status'); // PENDING_PAYMENT, PAID, CONFIRMED_BY_TUTOR, IN_PROGRESS, COMPLETED, CANCELLED, REFUNDED, DISPUTED
            $table->string('checkin_pin', 6)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('student_confirmed_at')->nullable();
            $table->timestamp('tutor_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('payment_gateway_ref', 100);
            $table->string('payment_method', 50)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('payment_status'); // UNPAID, SETTLED, EXPIRED, FAILED
            $table->string('escrow_status')->default('HELD'); // HELD, DISBURSED, REFUNDED
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings');
            $table->foreignUuid('sender_id')->constrained('users');
            $table->text('message');
            $table->text('attachment_url')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps(); // includes created_at
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('uploaded_by')->constrained('users'); // Role must be ADMIN
            $table->string('subject_name', 100);
            $table->string('title', 200);
            $table->string('category'); // MATERI, BANK_SOAL
            $table->string('education_level', 20)->default('SMA');
            $table->text('description')->nullable();
            $table->text('storage_key');
            $table->string('file_type'); // PDF, SLIDE, DOCUMENT
            $table->integer('file_size_kb')->nullable();
            $table->integer('download_count')->default(0);
            $table->timestamps();

            $table->index(['category', 'education_level', 'subject_name']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->cascadeOnDelete()->unique();
            $table->foreignUuid('student_id')->constrained('users');
            $table->foreignUuid('tutor_id')->constrained('tutor_profiles');
            $table->smallInteger('rating'); // 1-5
            $table->text('comment')->nullable();
            $table->timestamps(); // includes created_at
        });

        Schema::create('payouts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tutor_id')->constrained('tutor_profiles')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('bank_name', 100);
            $table->string('bank_account_number', 50);
            $table->string('bank_account_name', 150);
            $table->string('status')->default('PENDING'); // PENDING, PROCESSING, COMPLETED, REJECTED
            $table->text('rejection_note')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignUuid('raised_by')->constrained('users');
            $table->text('reason');
            $table->string('status')->default('OPEN'); // OPEN, UNDER_REVIEW, RESOLVED_REFUND, RESOLVED_RELEASE, REJECTED
            $table->foreignUuid('admin_id')->nullable()->constrained('users');
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps(); // includes created_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('payouts');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('availability_slots');
        Schema::dropIfExists('tutor_coverage_areas');
        Schema::dropIfExists('coverage_districts');
        Schema::dropIfExists('tutor_profiles');
    }
};
