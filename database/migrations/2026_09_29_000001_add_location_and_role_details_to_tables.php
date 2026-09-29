<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('phone')->constrained('coverage_districts')->nullOnDelete();
            $table->text('address')->nullable()->after('district_id');
            $table->string('school_name', 150)->nullable()->after('address');
            $table->string('grade', 50)->nullable()->after('school_name');
        });

        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->text('cv_url')->nullable()->after('student_card_url');
            $table->json('subjects')->nullable()->after('bio');
        });

        // Add additional districts if not exist
        $districts = [
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Pasar Kliwon', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Serengan', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Kartasura', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Grogol (Solo Baru)', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Sukoharjo Kota', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Colomadu', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Jaten (Palur)', 'is_active' => true],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Karanganyar Kota', 'is_active' => true],
        ];

        foreach ($districts as $d) {
            $exists = DB::table('coverage_districts')
                ->where('city', $d['city'])
                ->where('district_name', $d['district_name'])
                ->exists();
            if (!$exists) {
                DB::table('coverage_districts')->insert(array_merge($d, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }

        // Set default subjects for existing tutors
        DB::table('tutor_profiles')->whereNull('subjects')->update([
            'subjects' => json_encode(['Matematika SMA', 'Fisika SMA'])
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tutor_profiles', function (Blueprint $table) {
            $table->dropColumn(['cv_url', 'subjects']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn(['address', 'school_name', 'grade']);
        });
    }
};
