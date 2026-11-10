<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminWalletApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'wallet_balance' => 0.00,
        ]);
    }

    public function test_admin_can_fetch_wallet_transactions_via_api(): void
    {
        WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 100000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_BCA',
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/admin/wallet-transactions?type=TOP_UP&status=PENDING');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonPath('data.total', 1);
        $response->assertJsonPath('data.data.0.type', 'TOP_UP');
        $response->assertJsonPath('data.data.0.status', 'PENDING');
    }

    public function test_admin_can_approve_top_up_via_api(): void
    {
        $transaction = WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 150000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_BCA',
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->postJson("/api/admin/wallet-transactions/{$transaction->id}/action", [
            'action' => 'APPROVE',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->student->refresh();
        $transaction->refresh();

        $this->assertEquals(150000.00, (float) $this->student->wallet_balance);
        $this->assertEquals('COMPLETED', $transaction->status);
    }

    public function test_admin_can_reject_top_up_via_api(): void
    {
        $transaction = WalletTransaction::create([
            'user_id' => $this->student->id,
            'type' => 'TOP_UP',
            'amount' => 100000.00,
            'status' => 'PENDING',
            'payment_method' => 'BANK_MANDIRI',
        ]);

        Sanctum::actingAs($this->admin);

        $response = $this->postJson("/api/admin/wallet-transactions/{$transaction->id}/action", [
            'action' => 'REJECT',
            'rejection_note' => 'Bukti buram',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->student->refresh();
        $transaction->refresh();

        $this->assertEquals(0.00, (float) $this->student->wallet_balance);
        $this->assertEquals('REJECTED', $transaction->status);
        $this->assertEquals('Bukti buram', $transaction->admin_notes);
    }
}
