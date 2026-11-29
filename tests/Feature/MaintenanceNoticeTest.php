<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_exposes_maintenance_notice_when_enabled(): void
    {
        config()->set('app.maintenance_notice', [
            'enabled' => true,
            'title' => 'Pemeliharaan Sistem',
            'message' => 'Sedang ada pembaruan.',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Pemeliharaan Sistem');
    }

    public function test_login_and_register_posts_are_blocked_when_maintenance_notice_enabled(): void
    {
        config()->set('app.maintenance_notice.enabled', true);

        $this->post('/login', [
            'email' => 'user@example.com',
            'password' => 'password',
        ])->assertStatus(503);

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertStatus(503);
    }
}
