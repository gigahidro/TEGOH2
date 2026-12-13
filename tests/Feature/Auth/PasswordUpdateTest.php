<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');
    }

    public function test_google_user_without_password_can_create_initial_password_without_current_password(): void
    {
        $user = User::factory()->create([
            'password' => null,
            'google_id' => 'google-uid-123',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile/edit')
            ->put('/password', [
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile/edit');

        $user->refresh();
        $this->assertNotNull($user->password);
        $this->assertTrue(Hash::check('new-secret-password', $user->password));

        // Setelah password dibuat, perubahan berikutnya wajib menyertakan current_password
        $secondAttempt = $this
            ->actingAs($user)
            ->from('/profile/edit')
            ->put('/password', [
                'password' => 'another-secret-password',
                'password_confirmation' => 'another-secret-password',
            ]);

        $secondAttempt
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile/edit');
    }
}
