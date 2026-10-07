<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function createBookingData(): array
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
            'name' => 'Fulan Siswa',
            'email' => 'fulan@tegoh.id',
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UI',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-MID1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Tebet No. 1',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'PENDING_PAYMENT',
        ]);

        $transaction = Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'TGO-MID1-ORDER',
            'payment_method' => 'MIDTRANS_SNAP',
            'amount' => 150000,
            'payment_status' => 'UNPAID',
            'escrow_status' => 'HELD',
        ]);

        return compact('student', 'booking', 'transaction');
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        Config::set('services.midtrans.server_key', 'test-server-key');

        $payload = [
            'order_id' => 'TGO-MID1-ORDER',
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => 'invalid-hash-string',
            'transaction_status' => 'settlement',
        ];

        $response = $this->postJson('/webhooks/payment/midtrans', $payload);
        $response->assertStatus(400);
        $response->assertJson(['status' => 'error', 'message' => 'Invalid signature key']);
    }

    public function test_webhook_successfully_settles_payment_with_valid_signature(): void
    {
        $serverKey = 'test-server-key-valid';
        Config::set('services.midtrans.server_key', $serverKey);

        $data = $this->createBookingData();
        $booking = $data['booking'];

        $orderId = 'TGO-MID1-ORDER';
        $statusCode = '200';
        $grossAmount = '150000.00';
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ];

        $response = $this->postJson('/webhooks/payment/midtrans', $payload);
        $response->assertOk();
        $response->assertJson(['status' => 'success']);

        $booking->refresh();
        $this->assertEquals('PAID', $booking->status);

        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'SETTLED',
            'payment_method' => 'QRIS',
        ]);
    }

    public function test_webhook_cancels_booking_on_expire(): void
    {
        $serverKey = 'test-server-key-valid';
        Config::set('services.midtrans.server_key', $serverKey);

        $data = $this->createBookingData();
        $booking = $data['booking'];

        $orderId = 'TGO-MID1-ORDER';
        $statusCode = '202';
        $grossAmount = '150000.00';
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'expire',
            'payment_type' => 'bank_transfer',
        ];

        $response = $this->postJson('/webhooks/payment/midtrans', $payload);
        $response->assertOk();

        $booking->refresh();
        $this->assertEquals('CANCELLED', $booking->status);

        $this->assertDatabaseHas('transactions', [
            'booking_id' => $booking->id,
            'payment_status' => 'EXPIRED',
        ]);
    }

    public function test_webhook_responds_200_to_get_probe(): void
    {
        $response = $this->get('/webhooks/payment/midtrans');
        $response->assertOk();
        $response->assertJson(['status' => 'ok']);
    }

    public function test_webhook_responds_200_to_empty_post_probe(): void
    {
        $response = $this->postJson('/webhooks/payment/midtrans', []);
        $response->assertOk();
        $response->assertJson(['status' => 'ok']);
    }

    public function test_webhook_responds_200_to_dummy_test_order(): void
    {
        $response = $this->postJson('/webhooks/payment/midtrans', [
            'order_id' => 'test-notification-probe',
        ]);
        $response->assertOk();
        $response->assertJson(['status' => 'ok', 'order_id' => 'test-notification-probe']);
    }
}
