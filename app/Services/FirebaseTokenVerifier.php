<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    /**
     * Memverifikasi Firebase ID Token (RS256) terhadap sertifikat publik Google.
     *
     * @return array{uid: string, email: string, name: string, picture: ?string, email_verified: bool, provider: string}
     */
    public function verify(string $idToken, bool $requireEmailVerified = true): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format token Firebase tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (!is_array($header) || !is_array($payload) || $signature === '') {
            throw new RuntimeException('Isi token Firebase tidak dapat dibaca.');
        }

        if (($header['alg'] ?? '') !== 'RS256' || empty($header['kid'])) {
            throw new RuntimeException('Algoritma atau key ID token Firebase tidak valid.');
        }

        $certs = $this->fetchPublicCertificates();
        $kid = (string) $header['kid'];
        if (!isset($certs[$kid])) {
            Cache::forget('firebase_securetoken_certs');
            $certs = $this->fetchPublicCertificates();
        }

        if (!isset($certs[$kid])) {
            throw new RuntimeException('Sertifikat publik Google untuk token ini tidak ditemukan.');
        }

        $publicKey = openssl_pkey_get_public($certs[$kid]);
        if ($publicKey === false) {
            throw new RuntimeException('Gagal memuat kunci publik Google.');
        }

        $verified = openssl_verify(
            "{$encodedHeader}.{$encodedPayload}",
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        );

        if ($verified !== 1) {
            throw new RuntimeException('Tanda tangan token Firebase tidak valid.');
        }

        $projectId = (string) config('services.firebase.project_id', 'tegoh-admin');
        $expectedIssuer = "https://securetoken.google.com/{$projectId}";
        $now = time();

        if (($payload['aud'] ?? '') !== $projectId) {
            throw new RuntimeException('Audience token Firebase tidak cocok dengan proyek TEGOH.');
        }

        if (($payload['iss'] ?? '') !== $expectedIssuer) {
            throw new RuntimeException('Issuer token Firebase tidak valid.');
        }

        if ((int) ($payload['exp'] ?? 0) <= $now) {
            throw new RuntimeException('Token Firebase sudah kedaluwarsa. Silakan ulangi masuk dengan Google.');
        }

        if ((int) ($payload['iat'] ?? ($now + 999)) > ($now + 300)) {
            throw new RuntimeException('Waktu penerbitan token Firebase tidak valid.');
        }

        $uid = trim((string) ($payload['sub'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $emailVerified = (bool) ($payload['email_verified'] ?? false);
        $provider = trim((string) ($payload['firebase']['sign_in_provider'] ?? ''));

        if ($uid === '' || $email === '') {
            throw new RuntimeException('Data akun Firebase (UID/Email) tidak lengkap.');
        }

        if ($requireEmailVerified && !$emailVerified) {
            throw new RuntimeException('Email akun belum terverifikasi. Silakan cek kotak masuk atau folder spam email Anda.');
        }

        return [
            'uid' => $uid,
            'email' => $email,
            'name' => trim((string) ($payload['name'] ?? explode('@', $email)[0])),
            'picture' => !empty($payload['picture']) ? (string) $payload['picture'] : null,
            'email_verified' => $emailVerified,
            'provider' => $provider,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function fetchPublicCertificates(): array
    {
        return Cache::remember('firebase_securetoken_certs', 3600, function () {
            $response = Http::timeout(10)->get(self::CERTS_URL);
            if (!$response->successful() || !is_array($response->json())) {
                throw new RuntimeException('Gagal mengambil sertifikat publik Firebase.');
            }

            return $response->json();
        });
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($input, '-_', '+/')) ?: '';
    }
}
