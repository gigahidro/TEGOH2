<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminNotificationsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_fetch_and_mark_notifications_as_read(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);

        $notifId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notifId,
            'type' => 'App\\Notifications\\DisputeNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $admin->id,
            'data' => json_encode([
                'type' => 'DISPUTE_RAISED',
                'title' => 'Kendala Sesi',
                'message' => 'Pesanan #TGH-01 butuh mediasi.',
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_count', 1);

        $this->postJson("/api/admin/notifications/{$notifId}/read")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('updated', true);

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);
    }

    public function test_admin_can_mark_all_notifications_as_read(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);

        foreach (range(1, 2) as $i) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\BookingPaidNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $admin->id,
                'data' => json_encode([
                    'type' => 'BOOKING_PAID',
                    'title' => "Pesanan {$i}",
                    'message' => 'Pembayaran diterima.',
                ]),
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);
    }
}
