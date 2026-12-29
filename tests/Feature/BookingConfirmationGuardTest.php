<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingConfirmationGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $tutorUser;
    private TutorProfile $tutor;

    private function makeBooking(string $status): Booking
    {
        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Jebres',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create(['role' => 'STUDENT']);
        $this->tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $this->tutor = TutorProfile::create([
            'user_id' => $this->tutorUser->id,
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Fisika',
            'semester' => 7,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 50000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
            'wallet_balance' => 0,
        ]);

        $booking = Booking::create([
            'booking_code' => 'TGH-' . strtoupper(Str::random(8)),
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutor->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Ir. Sutami No. 36A',
            'gmaps_link' => 'https://maps.google.com/?q=jebres',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => $status,
            'checkin_pin' => '654321',
        ]);

        Transaction::create([
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'REF-' . $booking->booking_code,
            'payment_method' => 'QRIS',
            'amount' => 120000,
            'payment_status' => $status === 'PENDING_PAYMENT' ? 'UNPAID' : 'SETTLED',
            'escrow_status' => 'HELD',
        ]);

        return $booking;
    }

    public static function inactiveStatuses(): array
    {
        return [
            'belum dibayar' => ['PENDING_PAYMENT'],
            'dibatalkan' => ['CANCELLED'],
            'sengketa' => ['DISPUTED'],
            'sudah selesai' => ['COMPLETED'],
        ];
    }

    #[DataProvider('inactiveStatuses')]
    public function test_inactive_booking_cannot_be_confirmed(string $status): void
    {
        $booking = $this->makeBooking($status);

        $this->actingAs($this->student)->post("/booking/{$booking->id}/confirm")
            ->assertSessionHasErrors('booking');
        $this->actingAs($this->tutorUser)->post("/booking/{$booking->id}/confirm", ['pin' => '654321'])
            ->assertSessionHasErrors('booking');

        $booking->refresh();
        $this->assertSame($status, $booking->status);
        $this->assertNull($booking->student_confirmed_at);
        $this->assertNull($booking->tutor_confirmed_at);
        $this->assertEquals(0, $this->tutor->fresh()->wallet_balance);
        $this->assertSame('HELD', $booking->transaction->escrow_status);
    }

    public function test_tutor_must_send_the_correct_pin(): void
    {
        $booking = $this->makeBooking('IN_PROGRESS');

        foreach ([[], ['pin' => ''], ['pin' => '000000'], ['pin' => ['654321']]] as $payload) {
            $this->actingAs($this->tutorUser)->post("/booking/{$booking->id}/confirm", $payload)
                ->assertSessionHasErrors('pin');
        }

        $this->assertNull($booking->fresh()->tutor_confirmed_at);
    }

    public function test_funds_are_released_only_once_after_both_parties_confirm(): void
    {
        $booking = $this->makeBooking('IN_PROGRESS');

        $this->actingAs($this->tutorUser)->post("/booking/{$booking->id}/confirm", ['pin' => '654321'])
            ->assertSessionHasNoErrors();
        $this->assertSame('IN_PROGRESS', $booking->fresh()->status);
        $this->assertEquals(0, $this->tutor->fresh()->wallet_balance);

        // Klik berulang dari kedua pihak tidak boleh mencairkan dana lagi.
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($this->student)->post("/booking/{$booking->id}/confirm")
                ->assertSessionHasNoErrors();
            $this->actingAs($this->tutorUser)->post("/booking/{$booking->id}/confirm", ['pin' => '654321'])
                ->assertSessionHasNoErrors();
        }

        $booking->refresh();
        $this->assertSame('COMPLETED', $booking->status);
        $this->assertSame('DISBURSED', $booking->transaction->escrow_status);
        $this->assertEquals(100000, $this->tutor->fresh()->wallet_balance);
        $this->assertSame(1, WalletTransaction::where('type', 'TUTOR_EARNING')->count());
    }

    public function test_mock_payment_is_unavailable_in_production(): void
    {
        $booking = $this->makeBooking('PENDING_PAYMENT');
        // CSRF hanya dilewati otomatis saat environment testing.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
        $this->app['env'] = 'production';

        $this->actingAs($this->student)->post("/booking/{$booking->id}/mock-pay")->assertNotFound();

        $this->assertSame('PENDING_PAYMENT', $booking->fresh()->status);
    }
}
