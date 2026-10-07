<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookingPaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setupBooking(string $status = 'PENDING_PAYMENT', int $minutesAgo = 5): array
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
            'name' => 'Adit Siswa',
            'email' => 'adit@tegoh.id',
        ]);

        $otherStudent = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
            'name' => 'Budi Siswa',
            'email' => 'budi@tegoh.id',
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Indonesia',
            'major' => 'Fisika',
            'semester' => 7,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 80000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $createdAt = now()->subMinutes($minutesAgo);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-' . strtoupper(Str::random(6)),
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Tebet Barat No. 10',
            'gmaps_link' => 'https://maps.google.com/?q=tebet',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'total_hours' => 2,
            'total_amount' => 165000,
            'platform_fee' => 5000,
            'tutor_earnings' => 160000,
            'status' => $status,
            'checkin_pin' => '654321',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        DB::table('bookings')->where('id', $booking->id)->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $transaction = Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'REF-' . $booking->booking_code,
            'payment_method' => 'MIDTRANS_SNAP',
            'amount' => 165000,
            'payment_status' => $status === 'PAID' ? 'SETTLED' : 'UNPAID',
            'escrow_status' => 'HELD',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return compact('student', 'otherStudent', 'tutorUser', 'tutorProfile', 'booking', 'transaction');
    }

    public function test_student_can_cancel_pending_booking(): void
    {
        $data = $this->setupBooking('PENDING_PAYMENT');
        $student = $data['student'];
        $booking = $data['booking'];

        $response = $this->actingAs($student)->post("/booking/{$booking->id}/cancel");
        $response->assertRedirect("/booking/{$booking->id}");
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertEquals('CANCELLED', $booking->status);

        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'CANCELLED',
        ]);
    }

    public function test_other_student_cannot_cancel_booking(): void
    {
        $data = $this->setupBooking('PENDING_PAYMENT');
        $otherStudent = $data['otherStudent'];
        $booking = $data['booking'];

        $response = $this->actingAs($otherStudent)->post("/booking/{$booking->id}/cancel");
        $response->assertStatus(403);

        $booking->refresh();
        $this->assertEquals('PENDING_PAYMENT', $booking->status);
    }

    public function test_booking_automatically_expires_after_60_minutes_on_view(): void
    {
        // Buat booking 65 menit yang lalu
        $data = $this->setupBooking('PENDING_PAYMENT', 65);
        $student = $data['student'];
        $booking = $data['booking'];

        $response = $this->actingAs($student)->get("/booking/{$booking->id}");
        $response->assertOk();

        $booking->refresh();
        $this->assertEquals('CANCELLED', $booking->status);

        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'EXPIRED',
        ]);
    }

    public function test_check_payment_status_endpoint_returns_json(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $booking = $data['booking'];

        $response = $this->actingAs($student)->postJson("/booking/{$booking->id}/check-status");
        $response->assertOk();
        $response->assertJson([
            'status' => 'PAID',
        ]);
    }
}
