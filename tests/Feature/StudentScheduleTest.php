<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $tutorUser;
    private TutorProfile $tutorProfile;
    private CoverageDistrict $district;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Banjarsari',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'TUTOR',
        ]);

        $this->tutorProfile = TutorProfile::create([
            'user_id' => $this->tutorUser->id,
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'student_card_url' => 'cards/tutor.jpg',
            'hourly_rate' => 50000.00,
            'wallet_balance' => 0.00,
            'verification_status' => 'APPROVED',
        ]);
    }

    private function createBooking(string $status, string $date, string $startTime = '10:00:00', string $endTime = '12:00:00'): Booking
    {
        return Booking::create([
            'booking_code' => 'TGO-' . strtoupper(uniqid()),
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Slamet Riyadi No. 12',
            'gmaps_link' => 'https://maps.google.com/?q=-7.556,110.821',
            'scheduled_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'total_hours' => 2.0,
            'total_amount' => 120000.00,
            'platform_fee' => 20000.00,
            'tutor_earnings' => 100000.00,
            'status' => $status,
            'checkin_pin' => '123456',
        ]);
    }

    public function test_student_schedule_clamps_past_date_to_today(): void
    {
        $pastDate = Carbon::today()->subDays(5)->toDateString();

        $response = $this->actingAs($this->student)
            ->get(route('student.schedule', ['date' => $pastDate]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Schedule')
            ->where('selectedDate', Carbon::today()->toDateString())
            ->where('canGoPrevWeek', false)
        );
    }

    public function test_past_dates_never_have_green_dot_even_if_sessions_existed(): void
    {
        // Cari hari Senin minggu ini
        $monday = Carbon::today()->startOfWeek(Carbon::MONDAY);
        
        // Buat sesi pada hari Senin minggu ini jika hari ini bukan Senin
        if (!Carbon::today()->isSameDay($monday)) {
            $pastDay = $monday->toDateString();
            $this->createBooking('COMPLETED', $pastDay);

            $response = $this->actingAs($this->student)
                ->get(route('student.schedule'));

            $response->assertOk();
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Student/Schedule')
                ->where('weekDays.0.is_past', true)
                ->where('weekDays.0.has_bookings', false)
            );
        } else {
            // Jika hari ini Senin, tes tanggal kemarin
            $yesterday = Carbon::today()->subDay()->toDateString();
            $this->createBooking('COMPLETED', $yesterday);

            $response = $this->actingAs($this->student)
                ->get(route('student.schedule'));

            $response->assertOk();
        }
    }

    public function test_cancelled_bookings_do_not_trigger_green_dot(): void
    {
        $startOfWeek = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $sunday = $startOfWeek->copy()->addDays(6)->toDateString();
        $this->createBooking('CANCELLED', $sunday);

        $response = $this->actingAs($this->student)
            ->get(route('student.schedule'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Schedule')
            ->where('totalWeekBookings', 0)
            ->where('weekDays.6.has_bookings', false)
        );
    }

    public function test_active_future_booking_triggers_green_dot(): void
    {
        $startOfWeek = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $sunday = $startOfWeek->copy()->addDays(6)->toDateString();
        $this->createBooking('PAID', $sunday);

        $response = $this->actingAs($this->student)
            ->get(route('student.schedule'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/Schedule')
            ->where('totalWeekBookings', 1)
            ->where('weekDays.6.has_bookings', true)
        );
    }
}
