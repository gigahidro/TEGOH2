<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu booking hanya boleh punya satu ulasan, dan satu user satu profil tentor.
     * unique() setelah constrained() di migration awal tidak membuat index unik.
     */
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->unique('booking_id');
        });

        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        // MySQL menolak menghapus index yang masih dibutuhkan foreign key,
        // jadi index biasa dibuat lebih dulu.
        Schema::table('reviews', function (Blueprint $table) {
            $table->index('booking_id');
        });
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique(['booking_id']);
        });

        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->index('user_id');
        });
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }
};
