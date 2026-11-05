<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DisputeTest extends TestCase
{
    use RefreshDatabase;

    protected function setupBooking(string $status = 'PAID'): array
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Kebayoran Baru',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
        ]);

        $otherUser = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Indonesia',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 100000,
            'wallet_balance' => 50000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $admin = User::factory()->create(['role' => 'ADMIN']);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-' . strtoupper(Str::random(6)),
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Senopati No. 12',
            'gmaps_link' => 'https://maps.google.com/?q=senopati',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 205000,
            'platform_fee' => 5000,
            'tutor_earnings' => 200000,
            'status' => $status,
            'checkin_pin' => '123456',
        ]);

        $transaction = Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'REF-' . $booking->booking_code,
            'payment_method' => 'MIDTRANS_SNAP',
            'amount' => 205000,
            'payment_status' => 'SETTLED',
            'escrow_status' => 'HELD',
        ]);

        return compact('student', 'otherUser', 'tutorUser', 'tutorProfile', 'admin', 'booking', 'transaction');
    }

    public function test_student_can_raise_dispute_on_paid_booking(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $booking = $data['booking'];
        $transaction = $data['transaction'];

        $response = $this->actingAs($student)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Tentor tidak hadir di lokasi bimbingan sama sekali tanpa pemberitahuan.',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('disputes', [
            'booking_id' => $booking->id,
            'raised_by' => $student->id,
            'status' => 'OPEN',
            'reason' => 'Tentor tidak hadir di lokasi bimbingan sama sekali tanpa pemberitahuan.',
        ]);

        $booking->refresh();
        $this->assertEquals('DISPUTED', $booking->status);

        $transaction->refresh();
        $this->assertEquals('HELD', $transaction->escrow_status);
    }

    public function test_tutor_can_also_raise_dispute(): void
    {
        $data = $this->setupBooking('IN_PROGRESS');
        $tutorUser = $data['tutorUser'];
        $booking = $data['booking'];

        $response = $this->actingAs($tutorUser)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Siswa menolak menyelesaikan sesi setelah materi disampaikan penuh.',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('disputes', [
            'booking_id' => $booking->id,
            'raised_by' => $tutorUser->id,
            'status' => 'OPEN',
        ]);

        $booking->refresh();
        $this->assertEquals('DISPUTED', $booking->status);
    }

    public function test_unrelated_user_cannot_raise_dispute(): void
    {
        $data = $this->setupBooking('PAID');
        $otherUser = $data['otherUser'];
        $booking = $data['booking'];

        $response = $this->actingAs($otherUser)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Saya tidak ada hubungan tapi ingin komplain sesi ini.',
        ]);

        $response->assertSessionHasErrors(['booking']);
        $this->assertDatabaseCount('disputes', 0);
    }

    public function test_cannot_raise_dispute_if_booking_status_is_invalid(): void
    {
        $data = $this->setupBooking('PENDING_PAYMENT');
        $student = $data['student'];
        $booking = $data['booking'];

        $response = $this->actingAs($student)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Sesi belum dibayar tapi mau komplain.',
        ]);

        $response->assertSessionHasErrors(['status']);
        $this->assertDatabaseCount('disputes', 0);
    }

    public function test_cannot_raise_duplicate_dispute_for_same_booking(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $booking = $data['booking'];

        // First dispute
        $this->actingAs($student)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Komplain pertama mengenai kendala kehadiran.',
        ]);
        $this->assertDatabaseCount('disputes', 1);

        // Second dispute attempt
        $response = $this->actingAs($student)->post("/bookings/{$booking->id}/dispute", [
            'reason' => 'Komplain kedua untuk booking yang sama.',
        ]);

        $response->assertSessionHasErrors(['booking']);
        $this->assertDatabaseCount('disputes', 1);
    }

    public function test_admin_can_list_disputes_via_api(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $admin = $data['admin'];
        $booking = $data['booking'];

        Dispute::create([
            'booking_id' => $booking->id,
            'raised_by' => $student->id,
            'reason' => 'Tentor tidak hadir tepat waktu.',
            'status' => 'OPEN',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/disputes');

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'booking_id',
                            'raised_by',
                            'reason',
                            'status',
                            'booking' => [
                                'student',
                                'tutor',
                            ],
                            'raiser',
                        ],
                    ],
                ],
            ]);
    }

    public function test_admin_can_resolve_dispute_with_refund(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $admin = $data['admin'];
        $booking = $data['booking'];
        $transaction = $data['transaction'];

        $dispute = Dispute::create([
            'booking_id' => $booking->id,
            'raised_by' => $student->id,
            'reason' => 'Tentor berhalangan hadir total.',
            'status' => 'OPEN',
        ]);
        $booking->update(['status' => 'DISPUTED']);

        $response = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/disputes/{$dispute->id}/resolve", [
            'decision' => 'REFUND',
            'resolution_note' => 'Dana dikembalikan 100% kepada murid karena tentor terbukti absen.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'RESOLVED_REFUND',
                    'resolution_note' => 'Dana dikembalikan 100% kepada murid karena tentor terbukti absen.',
                    'admin_id' => $admin->id,
                ],
            ]);

        $dispute->refresh();
        $this->assertEquals('RESOLVED_REFUND', $dispute->status);
        $this->assertEquals($admin->id, $dispute->admin_id);
        $this->assertNotNull($dispute->resolved_at);

        $booking->refresh();
        $this->assertEquals('CANCELLED', $booking->status);

        $transaction->refresh();
        $this->assertEquals('REFUNDED', $transaction->escrow_status);
    }

    public function test_admin_can_resolve_dispute_with_release(): void
    {
        $data = $this->setupBooking('PAID');
        $student = $data['student'];
        $admin = $data['admin'];
        $booking = $data['booking'];
        $transaction = $data['transaction'];
        $tutorProfile = $data['tutorProfile'];

        $initialBalance = (float) $tutorProfile->wallet_balance;

        $dispute = Dispute::create([
            'booking_id' => $booking->id,
            'raised_by' => $student->id,
            'reason' => 'Klaim sepihak murid bahwa materi tidak selesai.',
            'status' => 'OPEN',
        ]);
        $booking->update(['status' => 'DISPUTED']);

        $response = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/disputes/{$dispute->id}/resolve", [
            'decision' => 'RELEASE',
            'resolution_note' => 'Bukti pengajaran terverifikasi lengkap. Escrow diteruskan ke tentor.',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => 'RESOLVED_RELEASE',
                    'admin_id' => $admin->id,
                ],
            ]);

        $dispute->refresh();
        $this->assertEquals('RESOLVED_RELEASE', $dispute->status);
        $this->assertEquals($admin->id, $dispute->admin_id);
        $this->assertNotNull($dispute->resolved_at);

        $booking->refresh();
        $this->assertEquals('COMPLETED', $booking->status);

        $transaction->refresh();
        $this->assertEquals('DISBURSED', $transaction->escrow_status);
        $this->assertNotNull($transaction->disbursed_at);

        $tutorProfile->refresh();
        $this->assertEquals($initialBalance + (float) $booking->tutor_earnings, (float) $tutorProfile->wallet_balance);
    }
}
