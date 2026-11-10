<?php

namespace Tests\Feature;

use App\Actions\Wallet\ProcessTopUpAction;
use App\Actions\Wallet\ProcessWithdrawAction;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WalletDepositWithdrawTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $admin;
    private User $tutorUser;
    private TutorProfile $tutorProfile;
    private CoverageDistrict $district;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('r2');

        $this->district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Semarang',
            'district_name' => 'Banyumanik',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'wallet_balance' => 0.00,
            'district_id' => $this->district->id,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'TUTOR',
            'district_id' => $this->district->id,
        ]);

        $this->tutorProfile = TutorProfile::create([
            'user_id' => $this->tutorUser->id,
            'university' => 'Universitas Diponegoro',
            'major' => 'Matematika',
            'semester' => 5,
            'student_card_url' => 'card.jpg',
            'hourly_rate' => 50000.00,
            'verification_status' => 'APPROVED',
            'wallet_balance' => 0.00,
        ]);
    }

    public function test_student_can_view_wallet_page(): void
    {
        $response = $this->actingAs($this->student)->get(route('student.wallet'));

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Student/Wallet')
            ->has('balance')
            ->has('platformAccounts')
            ->has('transactions')
        );
    }

    public function test_student_can_submit_top_up_request_with_receipt(): void
    {
        $file = UploadedFile::fake()->image('receipt.png', 400, 600);

        $response = $this->actingAs($this->student)->post(route('student.wallet.top_up'), [
            'amount' => 150000,
            'payment_method' => 'BANK_BCA',
            'bank_name' => 'BCA',
            'bank_account_name' => 'Budi Santoso',
            'proof_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 150000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_BCA',
        ]);
    }

    public function test_admin_can_approve_top_up_and_funds_credit_to_student(): void
    {
        $transaction = WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 200000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_BCA',
            'description' => 'Top Up Saldo via BCA',
        ]);

        $action = new ProcessTopUpAction();
        $action->execute($transaction, 'APPROVE', $this->admin, 'Transfer BCA terverifikasi');

        $this->student->refresh();
        $transaction->refresh();

        $this->assertEquals(200000.00, (float) $this->student->wallet_balance);
        $this->assertEquals('COMPLETED', $transaction->status);
        $this->assertEquals($this->admin->id, $transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
    }

    public function test_admin_can_reject_top_up_without_crediting_balance(): void
    {
        $transaction = WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 100000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_MANDIRI',
        ]);

        $action = new ProcessTopUpAction();
        $action->execute($transaction, 'REJECT', $this->admin, 'Struk transfer tidak terbaca');

        $this->student->refresh();
        $transaction->refresh();

        $this->assertEquals(0.00, (float) $this->student->wallet_balance);
        $this->assertEquals('REJECTED', $transaction->status);
        $this->assertEquals('Struk transfer tidak terbaca', $transaction->admin_notes);
    }

    public function test_student_can_pay_booking_using_wallet_balance_without_midtrans(): void
    {
        // Beri saldo pada murid
        $this->student->update(['wallet_balance' => 200000.00]);

        $booking = Booking::create([
            'booking_code' => 'TG-20261110-001',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'subject_name' => 'Matematika SMA',
            'hourly_rate' => 50000.00,
            'total_hours' => 2,
            'tutor_earnings' => 100000.00,
            'platform_fee' => 20000.00,
            'total_amount' => 120000.00,
            'status' => 'PENDING_PAYMENT',
            'learning_address' => 'Jl. Pemuda No. 10, Semarang',
            'gmaps_link' => 'https://maps.google.com/?q=-7.0,110.4',
            'checkin_pin' => '123456',
        ]);

        Transaction::create([
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'REF-WAL-001',
            'payment_method' => 'WALLET',
            'amount' => 120000.00,
            'payment_status' => 'PENDING',
            'escrow_status' => 'UNPAID',
        ]);

        // Bayar dengan wallet
        $response = $this->actingAs($this->student)->post(route('student.booking.pay_wallet', $booking->id));

        $response->assertRedirect(route('student.booking.show', $booking->id));
        $response->assertSessionHas('success');

        $this->student->refresh();
        $booking->refresh();

        // Saldo berkurang: 200.000 - 120.000 = 80.000
        $this->assertEquals(80000.00, (float) $this->student->wallet_balance);
        $this->assertEquals('PAID', $booking->status);
        $this->assertEquals('SETTLED', $booking->transaction->payment_status);
        $this->assertEquals('HELD', $booking->transaction->escrow_status);

        // Tercatat mutasi pembayaran
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $this->student->id,
            'type' => 'BOOKING_PAYMENT',
            'amount' => 120000.00,
            'status' => 'COMPLETED',
            'reference_id' => $booking->id,
        ]);
    }

    public function test_student_can_request_withdraw_and_locks_balance(): void
    {
        $this->student->update(['wallet_balance' => 150000.00]);

        $response = $this->actingAs($this->student)->post(route('student.wallet.withdraw'), [
            'amount' => 50000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->student->refresh();

        // Saldo langsung terpotong 50.000 menjadi 100.000
        $this->assertEquals(100000.00, (float) $this->student->wallet_balance);

        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $this->student->id,
            'type' => 'WITHDRAWAL',
            'amount' => 50000.00,
            'status' => 'PENDING',
        ]);
    }

    public function test_rejecting_withdraw_refunds_balance_to_student(): void
    {
        $this->student->update(['wallet_balance' => 100000.00]);

        $transaction = WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'WITHDRAWAL',
            'amount' => 50000.00,
            'status' => 'PENDING',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
        ]);

        $action = new ProcessWithdrawAction();
        $action->execute($transaction, 'REJECT', $this->admin, 'Nomor rekening tidak aktif');

        $this->student->refresh();
        $transaction->refresh();

        // Saldo dikembalikan: 100.000 + 50.000 = 150.000
        $this->assertEquals(150000.00, (float) $this->student->wallet_balance);
        $this->assertEquals('REJECTED', $transaction->status);
    }
}
