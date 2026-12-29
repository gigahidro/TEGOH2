<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FirebaseTokenVerifier
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';

    private const GOOGLE_CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';

    /** OAuth client ID web milik proyek Firebase TEGOH (nilai publik, bukan rahasia). */
    private const GOOGLE_CLIENT_ID = '438027187869-41b6k5of0e7o61jeobj1t3pq1e17bm0i.apps.googleusercontent.com';

    /**
     * Memverifikasi Firebase ID Token (RS256) terhadap sertifikat publik Google.
     *
     * @return array{uid: string, email: string, name: string, picture: ?string, email_verified: bool, provider: string, google_ids: array<int, string>}
     */
    public function verify(string $idToken, bool $requireEmailVerified = true): array
    {
        $payload = $this->decodeSignedToken($idToken, self::CERTS_URL, 'firebase_securetoken_certs');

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
            'google_ids' => array_map('strval', (array) ($payload['firebase']['identities']['google.com'] ?? [])),
        ];
    }

    /**
     * Memverifikasi login lewat popup Google.
     *
     * Firebase dapat menandai email akun Google sebagai belum terverifikasi, misalnya setelah kata sandi
     * ditautkan. Dalam kondisi itu kepemilikan email harus dibuktikan oleh ID token asli dari Google.
     * Status provider saja tidak cukup, karena akun Google lain bisa ditautkan ke email milik orang lain.
     */
    public function verifyGoogleSignIn(string $idToken, ?string $googleIdToken = null): array
    {
        $claims = $this->verify($idToken, false);

        if ($claims['email_verified'] || $this->googleConfirmsEmail($claims, $googleIdToken)) {
            return ['email_verified' => true] + $claims;
        }

        throw new RuntimeException('Akun Google ini belum dapat dikonfirmasi. Silakan masuk dengan email dan kata sandi, atau gunakan menu Lupa Kata Sandi.');
    }

    private function googleConfirmsEmail(array $claims, ?string $googleIdToken): bool
    {
        if (!$googleIdToken || $claims['provider'] !== 'google.com') {
            return false;
        }

        $google = $this->decodeSignedToken($googleIdToken, self::GOOGLE_CERTS_URL, 'google_oauth_certs');

        return ($google['aud'] ?? '') === self::GOOGLE_CLIENT_ID
            && in_array($google['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            && (int) ($google['exp'] ?? 0) > time()
            && ($google['email_verified'] ?? false) === true
            && strtolower(trim((string) ($google['email'] ?? ''))) === $claims['email']
            && in_array((string) ($google['sub'] ?? ''), $claims['google_ids'], true);
    }

    /**
     * Memeriksa tanda tangan RS256 terhadap sertifikat publik Google, lalu mengembalikan isi token.
     */
    private function decodeSignedToken(string $token, string $certsUrl, string $cacheKey): array
    {
        $parts = explode('.', $token);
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

        $certs = $this->fetchPublicCertificates($certsUrl, $cacheKey);
        $kid = (string) $header['kid'];
        if (!isset($certs[$kid])) {
            Cache::forget($cacheKey);
            $certs = $this->fetchPublicCertificates($certsUrl, $cacheKey);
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

        return $payload;
    }

    /**
     * @return array<string, string>
     */
    protected function fetchPublicCertificates(string $url = self::CERTS_URL, string $cacheKey = 'firebase_securetoken_certs'): array
    {
        return Cache::remember($cacheKey, 3600, function () use ($url) {
            $response = Http::timeout(10)->get($url);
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
