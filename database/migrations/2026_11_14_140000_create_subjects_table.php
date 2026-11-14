<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $defaultSubjects = [
            ['name' => 'Matematika SMA', 'category' => 'SMA'],
            ['name' => 'Fisika SMA', 'category' => 'SMA'],
            ['name' => 'Kimia SMA', 'category' => 'SMA'],
            ['name' => 'Biologi SMA', 'category' => 'SMA'],
            ['name' => 'Bahasa Inggris SMA', 'category' => 'SMA'],
            ['name' => 'Bahasa Indonesia SMA', 'category' => 'SMA'],
            ['name' => 'Ekonomi SMA', 'category' => 'SMA'],
            ['name' => 'Geografi SMA', 'category' => 'SMA'],
            ['name' => 'Sosiologi SMA', 'category' => 'SMA'],
            ['name' => 'Sejarah SMA', 'category' => 'SMA'],
            ['name' => 'Persiapan UTBK/SNBT', 'category' => 'UTBK'],
        ];

        $now = now();
        foreach ($defaultSubjects as $subject) {
            DB::table('subjects')->insertOrIgnore([
                'name' => $subject['name'],
                'slug' => Str::slug($subject['name']),
                'category' => $subject['category'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
