<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Services\FcmNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FcmNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_notify_admins_persists_database_notification_and_sends_fcm_http_v1(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);

        $tempCredFile = tempnam(sys_get_temp_dir(), 'fcm_test_');
        file_put_contents($tempCredFile, json_encode([
            'project_id' => 'tegoh-admin',
            'client_email' => 'firebase-adminsdk-test@tegoh-admin.iam.gserviceaccount.com',
            'private_key' => 'test-key-placeholder',
        ]));

        config([
            'services.firebase.project_id' => 'tegoh-admin',
            'services.firebase.credentials_path' => $tempCredFile,
            'services.firebase.admin_topic' => 'tegoh_admin_alerts',
        ]);
        Cache::flush();

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/tegoh-admin/messages:send' => Http::response([
                'name' => 'projects/tegoh-admin/messages/12345',
            ], 200),
        ]);

        $service = new class extends FcmNotificationService {
            protected function getAccessToken(array $credentials): ?string
            {
                return 'fake-google-oauth-token';
            }
        };

        try {
            $sent = $service->notifyAdmins(
                eventType: 'BOOKING_CREATED',
                title: 'Booking Sesi Baru',
                message: 'Budi memesan Matematika SMA.',
                extraData: ['booking_id' => 'b-1'],
            );

            $this->assertTrue($sent);

            $this->assertDatabaseHas('notifications', [
                'notifiable_id' => $admin->id,
            ]);

            Http::assertSent(function ($request) {
                if ($request->url() !== 'https://fcm.googleapis.com/v1/projects/tegoh-admin/messages:send') {
                    return false;
                }
                $body = $request->data();
                return ($body['message']['topic'] ?? '') === 'tegoh_admin_alerts'
                    && ($body['message']['notification']['title'] ?? '') === 'Booking Sesi Baru'
                    && ($body['message']['android']['notification']['channel_id'] ?? '') === 'tegoh_admin_high'
                    && ($body['message']['android']['priority'] ?? '') === 'HIGH';
            });
        } finally {
            @unlink($tempCredFile);
        }
    }

    public function test_notify_admins_fails_gracefully_when_credentials_missing(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);

        config([
            'services.firebase.credentials_path' => sys_get_temp_dir().'/does-not-exist-fcm.json',
        ]);

        $sent = app(FcmNotificationService::class)->notifyAdmins(
            eventType: 'WALLET_TOPUP',
            title: 'Deposit Baru',
            message: 'Pengajuan top up Rp 100.000',
        );

        $this->assertFalse($sent);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
        ]);
    }
}
