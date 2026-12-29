<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pendaftaran tentor tidak lagi meminta foto KTM, jadi kolomnya boleh kosong.
     */
    public function up(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->text('student_card_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja dibiarkan nullable: data yang sudah kosong akan menggagalkan perubahan balik.
    }
};
