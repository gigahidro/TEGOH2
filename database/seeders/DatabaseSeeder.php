<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\User;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\Booking;
use App\Models\Transaction;
use App\Models\Dispute;
use App\Models\Payout;
use App\Models\Review;
use App\Models\Material;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database idempotently with rich test data.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Ensure Coverage Districts (Soloraya)
        $districtsList = [
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Jebres'],
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Banjarsari'],
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Laweyan'],
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Pasar Kliwon'],
            ['province' => 'Jawa Tengah', 'city' => 'Surakarta', 'district_name' => 'Serengan'],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Kartasura'],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Grogol (Solo Baru)'],
            ['province' => 'Jawa Tengah', 'city' => 'Sukoharjo', 'district_name' => 'Sukoharjo Kota'],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Colomadu'],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Jaten (Palur)'],
            ['province' => 'Jawa Tengah', 'city' => 'Karanganyar', 'district_name' => 'Karanganyar Kota'],
        ];

        foreach ($districtsList as $dist) {
            CoverageDistrict::firstOrCreate(
                ['city' => $dist['city'], 'district_name' => $dist['district_name']],
                ['province' => $dist['province'], 'is_active' => true]
            );
        }

        // Seed Default Subjects & Structured Learning Modules
        $this->call([
            SubjectSeeder::class,
            LearningModuleSeeder::class,
        ]);

        $jebres = CoverageDistrict::where('district_name', 'Jebres')->first();
        $banjarsari = CoverageDistrict::where('district_name', 'Banjarsari')->first();
        $kartasura = CoverageDistrict::where('district_name', 'Kartasura')->first();

        // 2. Create Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@tegoh.id'],
            [
                'name' => 'Admin TEGOH',
                'password' => Hash::make('password'),
                'role' => 'ADMIN',
                'status' => 'ACTIVE',
                'phone' => '081299990001',
            ]
        );

        $student = User::firstOrCreate(
            ['email' => 'budi@student.com'],
            [
                'name' => 'Budi Pratama',
                'password' => Hash::make('password'),
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
                'phone' => '081234567890',
                'district_id' => $jebres?->id,
                'address' => 'Jl. Ir Sutami No. 36A, Jebres, Surakarta',
                'school_name' => 'SMA Negeri 1 Surakarta',
                'grade' => '12 SMA',
            ]
        );

        $tutorUser1 = User::firstOrCreate(
            ['email' => 'andi@tutor.com'],
            [
                'name' => 'Andi Susanto, S.Pd.',
                'password' => Hash::make('password'),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'phone' => '081298765432',
                'district_id' => $jebres?->id,
            ]
        );

        $tutorUser2 = User::firstOrCreate(
            ['email' => 'siti@tutor.com'],
            [
                'name' => 'Siti Aisyah, S.Si.',
                'password' => Hash::make('password'),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'phone' => '081255556666',
                'district_id' => $banjarsari?->id,
            ]
        );

        $tutorUser3 = User::firstOrCreate(
            ['email' => 'dewi@tutor.com'],
            [
                'name' => 'Dewi Lestari',
                'password' => Hash::make('password'),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'phone' => '081277778888',
                'district_id' => $kartasura?->id,
            ]
        );

        // 3. Create Tutor Profiles
        $tutor1 = TutorProfile::firstOrCreate(
            ['user_id' => $tutorUser1->id],
            [
                'university' => 'Universitas Sebelas Maret',
                'major' => 'Pendidikan Matematika',
                'semester' => 8,
                'student_card_url' => 'dummy/ktm1.jpg',
                'cv_url' => 'dummy/cv1.pdf',
                'bio' => 'Berpengalaman 3 tahun membimbing siswa SMA menghadapi UTBK SNBT dan olimpiade matematika.',
                'subjects' => ['Matematika SMA', 'Persiapan UTBK/SNBT'],
                'hourly_rate' => 75000,
                'verification_status' => 'APPROVED',
                'verified_at' => $now->copy()->subMonths(2),
                'rating_avg' => 4.90,
                'total_reviews' => 14,
                'wallet_balance' => 270000,
            ]
        );

        $tutor2 = TutorProfile::firstOrCreate(
            ['user_id' => $tutorUser2->id],
            [
                'university' => 'Universitas Gadjah Mada',
                'major' => 'Biologi',
                'semester' => 8,
                'student_card_url' => 'dummy/ktm2.jpg',
                'cv_url' => 'dummy/cv2.pdf',
                'bio' => 'Medalis OSN Biologi, fokus membimbing pemahaman konsep biologi dan kimia SMA secara sistematis.',
                'subjects' => ['Biologi SMA', 'Kimia SMA', 'Persiapan UTBK/SNBT'],
                'hourly_rate' => 80000,
                'verification_status' => 'APPROVED',
                'verified_at' => $now->copy()->subMonth(),
                'rating_avg' => 5.00,
                'total_reviews' => 9,
                'wallet_balance' => 160000,
            ]
        );

        $tutor3 = TutorProfile::firstOrCreate(
            ['user_id' => $tutorUser3->id],
            [
                'university' => 'Universitas Sebelas Maret',
                'major' => 'Pendidikan Fisika',
                'semester' => 6,
                'student_card_url' => 'dummy/ktm3.jpg',
                'cv_url' => 'dummy/cv3.pdf',
                'bio' => 'Tentor muda bersemangat tinggi, ahli rumus praktis Fisika dan metode belajar asik.',
                'subjects' => ['Fisika SMA'],
                'hourly_rate' => 70000,
                'verification_status' => 'PENDING',
                'rating_avg' => 0.00,
                'total_reviews' => 0,
                'wallet_balance' => 0,
            ]
        );

        // 4. Tutor Coverage Areas
        if ($jebres && $banjarsari) {
            DB::table('tutor_coverage_areas')->updateOrInsert(
                ['tutor_id' => $tutor1->id, 'district_id' => $jebres->id],
                ['id' => Str::uuid()->toString(), 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('tutor_coverage_areas')->updateOrInsert(
                ['tutor_id' => $tutor1->id, 'district_id' => $banjarsari->id],
                ['id' => Str::uuid()->toString(), 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('tutor_coverage_areas')->updateOrInsert(
                ['tutor_id' => $tutor2->id, 'district_id' => $jebres->id],
                ['id' => Str::uuid()->toString(), 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // 5. Availability Slots
        for ($day = 1; $day <= 5; $day++) {
            DB::table('availability_slots')->updateOrInsert(
                ['tutor_id' => $tutor1->id, 'day_of_week' => $day, 'start_time' => '15:00:00'],
                ['id' => Str::uuid()->toString(), 'end_time' => '18:00:00', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
            );
            DB::table('availability_slots')->updateOrInsert(
                ['tutor_id' => $tutor2->id, 'day_of_week' => $day, 'start_time' => '16:00:00'],
                ['id' => Str::uuid()->toString(), 'end_time' => '19:00:00', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // 6. Bookings & Transactions (Simulate Escrow Lifecycle)
        
        // Skenario A: Booking Akan Datang (PAID - Escrow HELD)
        $booking1 = Booking::firstOrCreate(
            ['booking_code' => 'BKG-2026-0001'],
            [
                'student_id' => $student->id,
                'tutor_id' => $tutor1->id,
                'district_id' => $jebres->id,
                'subject_name' => 'Matematika SMA',
                'learning_address' => 'Jl. Ir Sutami No. 36A, Jebres',
                'gmaps_link' => 'https://maps.app.goo.gl/dummy',
                'address_notes' => 'Rumah pagar hitam samping fotokopi',
                'scheduled_date' => Carbon::now()->addDays(2)->toDateString(),
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'total_hours' => 2,
                'total_amount' => 150000,
                'platform_fee' => 15000,
                'tutor_earnings' => 135000,
                'status' => 'PAID',
                'checkin_pin' => '482910',
            ]
        );

        Transaction::firstOrCreate(
            ['booking_id' => $booking1->id],
            [
                'payment_gateway_ref' => 'ORDER-BKG0001-MIDTRANS',
                'payment_method' => 'GOPAY',
                'amount' => 150000,
                'payment_status' => 'SETTLED',
                'escrow_status' => 'HELD',
                'paid_at' => $now->copy()->subHours(3),
                'snap_token' => 'dummy-snap-token-bkg-0001',
            ]
        );

        // Skenario B: Booking Selesai Sukses (COMPLETED - Escrow DISBURSED + Review)
        $booking2 = Booking::firstOrCreate(
            ['booking_code' => 'BKG-2026-0002'],
            [
                'student_id' => $student->id,
                'tutor_id' => $tutor2->id,
                'district_id' => $banjarsari->id,
                'subject_name' => 'Biologi SMA',
                'learning_address' => 'Jl. Ir Sutami No. 36A, Jebres',
                'gmaps_link' => 'https://maps.app.goo.gl/dummy',
                'scheduled_date' => Carbon::now()->subDays(3)->toDateString(),
                'start_time' => '16:00:00',
                'end_time' => '18:00:00',
                'total_hours' => 2,
                'total_amount' => 160000,
                'platform_fee' => 16000,
                'tutor_earnings' => 144000,
                'status' => 'COMPLETED',
                'checkin_pin' => '193847',
                'checked_in_at' => Carbon::now()->subDays(3)->setTime(16, 5),
                'student_confirmed_at' => Carbon::now()->subDays(3)->setTime(18, 5),
                'tutor_confirmed_at' => Carbon::now()->subDays(3)->setTime(18, 2),
            ]
        );

        Transaction::firstOrCreate(
            ['booking_id' => $booking2->id],
            [
                'payment_gateway_ref' => 'ORDER-BKG0002-MIDTRANS',
                'payment_method' => 'BCA_VA',
                'amount' => 160000,
                'payment_status' => 'SETTLED',
                'escrow_status' => 'DISBURSED',
                'paid_at' => Carbon::now()->subDays(4),
                'disbursed_at' => Carbon::now()->subDays(3)->setTime(18, 10),
            ]
        );

        Review::firstOrCreate(
            ['booking_id' => $booking2->id],
            [
                'student_id' => $student->id,
                'tutor_id' => $tutor2->id,
                'rating' => 5,
                'comment' => 'Penjelasan Kak Siti sangat gamblang dan mudah dicerna! Soal biologi olimpiade jadi terasa jauh lebih mudah.',
            ]
        );

        // Skenario C: Booking Mengalami Sengketa / Dispute (DISPUTED - Escrow HELD - Needs Admin Decision)
        $booking3 = Booking::firstOrCreate(
            ['booking_code' => 'BKG-2026-0003'],
            [
                'student_id' => $student->id,
                'tutor_id' => $tutor1->id,
                'district_id' => $jebres->id,
                'subject_name' => 'Matematika SMA',
                'learning_address' => 'Jl. Ir Sutami No. 36A, Jebres',
                'gmaps_link' => 'https://maps.app.goo.gl/dummy',
                'scheduled_date' => Carbon::now()->subDay()->toDateString(),
                'start_time' => '15:00:00',
                'end_time' => '17:00:00',
                'total_hours' => 2,
                'total_amount' => 150000,
                'platform_fee' => 15000,
                'tutor_earnings' => 135000,
                'status' => 'DISPUTED',
                'checkin_pin' => '998811',
            ]
        );

        Transaction::firstOrCreate(
            ['booking_id' => $booking3->id],
            [
                'payment_gateway_ref' => 'ORDER-BKG0003-MIDTRANS',
                'payment_method' => 'QRIS',
                'amount' => 150000,
                'payment_status' => 'SETTLED',
                'escrow_status' => 'HELD',
                'paid_at' => Carbon::now()->subDays(2),
            ]
        );

        Dispute::firstOrCreate(
            ['booking_id' => $booking3->id],
            [
                'raised_by' => $student->id,
                'reason' => 'Tentor berhalangan hadir tiba-tiba saat waktu sesi tiba dan tidak ada jadwal pengganti. Mohon kembalikan dana (refund).',
                'status' => 'OPEN',
            ]
        );

        // 7. Payout Requests
        Payout::firstOrCreate(
            ['tutor_id' => $tutor1->id, 'amount' => 135000],
            [
                'bank_name' => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_name' => 'Andi Susanto',
                'status' => 'PENDING',
                'requested_at' => Carbon::now()->subHours(5),
            ]
        );

        Payout::firstOrCreate(
            ['tutor_id' => $tutor2->id, 'amount' => 144000],
            [
                'bank_name' => 'Bank Mandiri',
                'bank_account_number' => '9876543210',
                'bank_account_name' => 'Siti Aisyah',
                'status' => 'COMPLETED',
                'requested_at' => Carbon::now()->subDays(5),
                'processed_at' => Carbon::now()->subDays(4),
            ]
        );

        // 8. Materials
        Material::firstOrCreate(
            ['title' => 'Kumpulan Soal UTBK Matematika Saintek 2026'],
            [
                'uploaded_by' => $admin->id,
                'subject_name' => 'Matematika',
                'category' => 'BANK_SOAL',
                'education_level' => 'SMA',
                'description' => 'Berisi 50 soal prediksi UTBK terbaru beserta pembahasan lengkap.',
                'storage_key' => 'materials/mtk-utbk-2026.pdf',
                'file_type' => 'PDF',
                'file_size_kb' => 2048,
                'download_count' => 18,
            ]
        );

        Material::firstOrCreate(
            ['title' => 'Ringkasan Materi Termodinamika Fisika'],
            [
                'uploaded_by' => $admin->id,
                'subject_name' => 'Fisika',
                'category' => 'MATERI',
                'education_level' => 'SMA',
                'description' => 'Rangkuman lengkap rumus, grafik PV, dan contoh kasus termodinamika SMA.',
                'storage_key' => 'materials/fisika-termo.pdf',
                'file_type' => 'PDF',
                'file_size_kb' => 1536,
                'download_count' => 25,
            ]
        );
    }
}
