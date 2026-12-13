<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile/edit');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile/edit');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_profile_edit_shares_has_password_and_google_link_flags(): void
    {
        $googleUser = User::factory()->create([
            'password' => null,
            'google_id' => 'google-uid-456',
        ]);

        $this->actingAs($googleUser)
            ->get('/profile/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('hasPassword', false)
                ->where('isGoogleLinked', true)
            );

        $regularUser = User::factory()->create([
            'google_id' => null,
        ]);

        $this->actingAs($regularUser)
            ->get('/profile/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('hasPassword', true)
                ->where('isGoogleLinked', false)
            );
    }

    public function test_google_user_without_password_can_delete_account_with_confirm_email(): void
    {
        $googleUser = User::factory()->create([
            'email' => 'murid.google@example.com',
            'password' => null,
            'google_id' => 'google-uid-789',
        ]);

        // Email tidak cocok -> ditolak
        $this->actingAs($googleUser)
            ->from('/profile/edit')
            ->delete('/profile', [
                'confirm_email' => 'salah@example.com',
            ])
            ->assertSessionHasErrors('confirm_email')
            ->assertRedirect('/profile/edit');

        $this->assertNotNull($googleUser->fresh());

        // Email cocok -> berhasil dihapus
        $this->actingAs($googleUser)
            ->delete('/profile', [
                'confirm_email' => 'murid.google@example.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($googleUser->fresh());
    }
}
