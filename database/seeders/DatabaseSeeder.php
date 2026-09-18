<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Create Users
        $adminId = Str::uuid()->toString();
        $studentId = Str::uuid()->toString();
        $tutor1Id = Str::uuid()->toString();
        $tutor2Id = Str::uuid()->toString();

        DB::table('users')->insert([
            [
                'id' => $adminId,
                'name' => 'Admin TEGOH',
                'email' => 'admin@tegoh.id',
                'password' => Hash::make('password'),
                'role' => 'ADMIN',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $studentId,
                'name' => 'Budi Siswa',
                'email' => 'budi@student.com',
                'password' => Hash::make('password'),
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $tutor1Id,
                'name' => 'Andi Susanto',
                'email' => 'andi@tutor.com',
                'password' => Hash::make('password'),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $tutor2Id,
                'name' => 'Siti Aisyah',
                'email' => 'siti@tutor.com',
                'password' => Hash::make('password'),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        // 2. Create Coverage Districts
        DB::table('coverage_districts')->insert([
            ['id' => 1, 'province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Jebres', 'is_active' => true],
            ['id' => 2, 'province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Banjarsari', 'is_active' => true],
            ['id' => 3, 'province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Laweyan', 'is_active' => true],
        ]);

        // 3. Create Tutor Profiles
        $tutor1ProfileId = Str::uuid()->toString();
        $tutor2ProfileId = Str::uuid()->toString();

        DB::table('tutor_profiles')->insert([
            [
                'id' => $tutor1ProfileId,
                'user_id' => $tutor1Id,
                'university' => 'Universitas Sebelas Maret',
                'major' => 'Pendidikan Matematika',
                'semester' => 6,
                'student_card_url' => 'dummy/ktm1.jpg',
                'bio' => 'Berpengalaman mengajar matematika SMA dengan metode asik dan mudah dipahami.',
                'hourly_rate' => 75000,
                'verification_status' => 'APPROVED',
                'rating_avg' => 4.9,
                'total_reviews' => 12,
                'wallet_balance' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => $tutor2ProfileId,
                'user_id' => $tutor2Id,
                'university' => 'Universitas Gadjah Mada',
                'major' => 'Biologi',
                'semester' => 8,
                'student_card_url' => 'dummy/ktm2.jpg',
                'bio' => 'Lulusan olimpiade biologi, siap membantu persiapan UTBK/SNBT.',
                'hourly_rate' => 80000,
                'verification_status' => 'APPROVED',
                'rating_avg' => 5.0,
                'total_reviews' => 8,
                'wallet_balance' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        // 4. Tutor Coverage Areas
        DB::table('tutor_coverage_areas')->insert([
            ['id' => Str::uuid()->toString(), 'tutor_id' => $tutor1ProfileId, 'district_id' => 1],
            ['id' => Str::uuid()->toString(), 'tutor_id' => $tutor1ProfileId, 'district_id' => 2],
            ['id' => Str::uuid()->toString(), 'tutor_id' => $tutor2ProfileId, 'district_id' => 2],
            ['id' => Str::uuid()->toString(), 'tutor_id' => $tutor2ProfileId, 'district_id' => 3],
        ]);

        // 5. Bookings
        $booking1Id = Str::uuid()->toString();
        DB::table('bookings')->insert([
            [
                'id' => $booking1Id,
                'booking_code' => 'BKG-0001',
                'student_id' => $studentId,
                'tutor_id' => $tutor1ProfileId,
                'district_id' => 1,
                'subject_name' => 'Matematika SMA',
                'learning_address' => 'Jl. Ir Sutami No. 36A, Jebres',
                'gmaps_link' => 'https://maps.app.goo.gl/dummy',
                'address_notes' => 'Rumah pagar hitam',
                'scheduled_date' => Carbon::now()->addDays(2)->toDateString(),
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'total_hours' => 2,
                'total_amount' => 150000,
                'platform_fee' => 15000,
                'tutor_earnings' => 135000,
                'status' => 'PAID', // Upcoming session
                'created_at' => $now,
                'updated_at' => $now,
            ]
        ]);

        // 6. Materials
        DB::table('materials')->insert([
            [
                'id' => Str::uuid()->toString(),
                'uploaded_by' => $adminId,
                'subject_name' => 'Matematika',
                'title' => 'Kumpulan Soal UTBK Matematika Saintek 2026',
                'category' => 'BANK_SOAL',
                'education_level' => 'SMA',
                'description' => 'Berisi 50 soal prediksi UTBK terbaru beserta pembahasannya.',
                'storage_key' => 'materials/mtk-utbk-2026.pdf',
                'file_type' => 'PDF',
                'file_size_kb' => 2048,
                'created_at' => Carbon::now()->subDays(2),
                'updated_at' => Carbon::now()->subDays(2),
            ],
            [
                'id' => Str::uuid()->toString(),
                'uploaded_by' => $adminId,
                'subject_name' => 'Fisika',
                'title' => 'Ringkasan Materi Termodinamika Fisika',
                'category' => 'MATERI',
                'education_level' => 'SMA',
                'description' => 'Rangkuman lengkap rumus dan konsep termodinamika kelas 11.',
                'storage_key' => 'materials/fisika-termo.pdf',
                'file_type' => 'PDF',
                'file_size_kb' => 1536,
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subDays(5),
            ]
        ]);
    }
}
