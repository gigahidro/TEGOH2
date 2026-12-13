<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FcmNotificationService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function notifyAdmins(
        string $eventType,
        string $title,
        string $message,
        array $extraData = [],
        bool $persistDatabase = true,
    ): bool {
        $notificationId = null;

        if ($persistDatabase) {
            try {
                $admin = User::where('role', 'ADMIN')->orderBy('created_at')->first();
                if ($admin) {
                    $notificationId = (string) Str::uuid();
                    DB::table('notifications')->insert([
                        'id' => $notificationId,
                        'type' => 'App\\Notifications\\AdminOperationalNotification',
                        'notifiable_type' => User::class,
                        'notifiable_id' => $admin->id,
                        'data' => json_encode(array_merge([
                            'type' => $eventType,
                            'title' => $title,
                            'message' => $message,
                        ], $extraData)),
                        'read_at' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                $notificationId = null;
                Log::warning('Gagal menyimpan notifikasi database admin.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $topic = (string) config('services.firebase.admin_topic', 'tegoh_admin_alerts');
        $fcmData = array_merge(['type' => $eventType], $extraData);
        if ($notificationId !== null) {
            $fcmData['notification_id'] = $notificationId;
        }

        return $this->sendToTopic(
            topic: $topic,
            title: $title,
            body: $message,
            data: $fcmData,
        );
    }

    public function sendToTopic(string $topic, string $title, string $body, array $data = []): bool
    {
        try {
            $credentials = $this->loadCredentials();
            if ($credentials === null) {
                return false;
            }

            $accessToken = $this->getAccessToken($credentials);
            if ($accessToken === null) {
                return false;
            }

            $projectId = trim((string) ($credentials['project_id'] ?? config('services.firebase.project_id', 'tegoh-admin')));
            if ($projectId === '') {
                return false;
            }

            $normalizedData = [];
            foreach (array_merge([
                'title' => $title,
                'body' => $body,
            ], $data) as $key => $value) {
                $normalizedData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
            }

            $payload = [
                'message' => [
                    'topic' => $topic,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => $normalizedData,
                    'android' => [
                        'priority' => 'HIGH',
                        'notification' => [
                            'channel_id' => 'tegoh_admin_high',
                            'icon' => 'ic_stat_tegoh',
                            'color' => '#355982',
                            'visibility' => 'PUBLIC',
                            'default_sound' => true,
                            'default_vibrate_timings' => true,
                        ],
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)
                ->timeout(4)
                ->acceptJson()
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $payload);

            if ($response->successful()) {
                return true;
            }

            Log::warning('Pengiriman FCM HTTP v1 gagal.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::warning('Kesalahan saat mengirim FCM HTTP v1.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function loadCredentials(): ?array
    {
        $path = (string) config('services.firebase.credentials_path', storage_path('app/firebase-credentials.json'));
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return null;
        }

        if (empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    protected function getAccessToken(array $credentials): ?string
    {
        $clientEmail = (string) $credentials['client_email'];
        $cacheKey = 'fcm_oauth_access_token_' . md5($clientEmail);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $clientEmail,
            'scope' => self::FCM_SCOPE,
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = "{$header}.{$claims}";
        $signature = '';
        $signed = openssl_sign($signingInput, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (!$signed) {
            return null;
        }

        $jwt = "{$signingInput}." . $this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(4)
            ->post(self::OAUTH_TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (!$response->successful()) {
            Log::warning('Gagal mendapatkan token OAuth FCM.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return null;
        }

        $token = $response->json('access_token');
        if (!is_string($token) || $token === '') {
            return null;
        }

        $expiresIn = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($cacheKey, $token, now()->addSeconds($expiresIn));

        return $token;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
