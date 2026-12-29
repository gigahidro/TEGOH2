<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminCreatedAccountLoginTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['STUDENT'])]
    #[TestWith(['TUTOR'])]
    public function test_account_created_by_admin_can_open_dashboard_without_email_verification(string $role): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']), ['*']);

        $this->postJson('/api/admin/users', [
            'name' => 'Akun Demo',
            'email' => 'demo@example.test',
            'role' => $role,
            'password' => 'rahasia123',
        ])->assertCreated();

        $user = User::where('email', 'demo@example.test')->firstOrFail();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->actingAs($user, 'web')->get(route('dashboard'))->assertOk();
    }
}
