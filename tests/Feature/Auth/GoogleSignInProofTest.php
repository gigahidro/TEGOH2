<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Memakai token RS256 bertanda tangan asli; hanya sertifikat publik Google yang dipalsukan.
 */
class GoogleSignInProofTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'siswa@gmail.com';
    private const CLIENT_ID = '438027187869-41b6k5of0e7o61jeobj1t3pq1e17bm0i.apps.googleusercontent.com';

    private static ?OpenSSLAsymmetricKey $key = null;

    protected function setUp(): void
    {
        parent::setUp();

        self::$key ??= $this->newKey();
        $certs = ['test-key' => openssl_pkey_get_details(self::$key)['key']];

        Http::preventStrayRequests();
        Http::fake(['www.googleapis.com/*' => Http::response($certs)]);
        config(['services.firebase.project_id' => 'tegoh-admin']);
    }

    private function newKey(): OpenSSLAsymmetricKey
    {
        // Berkas konfigurasi minimal agar pembuatan kunci juga berjalan di Windows
        $config = tempnam(sys_get_temp_dir(), 'ossl');
        file_put_contents($config, "[req]\ndistinguished_name = dn\n[dn]\n");
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $config]);
        unlink($config);

        $this->assertNotFalse($key);

        return $key;
    }

    private function sign(array $payload, ?OpenSSLAsymmetricKey $key = null): string
    {
        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $body = $encode(json_encode(['alg' => 'RS256', 'kid' => 'test-key'])) . '.' . $encode(json_encode($payload));
        openssl_sign($body, $signature, $key ?? self::$key, OPENSSL_ALGO_SHA256);

        return $body . '.' . $encode($signature);
    }

    private function firebaseToken(array $overrides = []): string
    {
        return $this->sign(array_replace_recursive([
            'aud' => 'tegoh-admin',
            'iss' => 'https://securetoken.google.com/tegoh-admin',
            'iat' => time(),
            'exp' => time() + 3600,
            'sub' => 'firebase-uid',
            'email' => self::EMAIL,
            'email_verified' => false,
            'firebase' => ['sign_in_provider' => 'google.com', 'identities' => ['google.com' => ['google-123']]],
        ], $overrides));
    }

    private function googlePayload(array $overrides = []): array
    {
        return $overrides + [
            'aud' => self::CLIENT_ID,
            'iss' => 'https://accounts.google.com',
            'exp' => time() + 3600,
            'sub' => 'google-123',
            'email' => self::EMAIL,
            'email_verified' => true,
        ];
    }

    private function victim(): User
    {
        return User::factory()->create(['email' => self::EMAIL, 'role' => 'STUDENT', 'status' => 'ACTIVE', 'google_id' => null]);
    }

    public function test_google_account_with_linked_password_can_still_sign_in(): void
    {
        $user = $this->victim();

        $this->post('/auth/google', [
            'id_token' => $this->firebaseToken(),
            'google_id_token' => $this->sign($this->googlePayload()),
            'role' => 'STUDENT',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_verified_firebase_token_does_not_need_google_token(): void
    {
        $user = $this->victim();

        $this->post('/auth/google', ['id_token' => $this->firebaseToken(['email_verified' => true]), 'role' => 'STUDENT'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public static function invalidProofs(): array
    {
        return [
            'akun Google penyusup' => [['sub' => 'google-999', 'email' => 'penyusup@gmail.com']],
            'akun Google tidak tertaut' => [['sub' => 'google-999']],
            'email berbeda' => [['email' => 'penyusup@gmail.com']],
            'email Google belum terverifikasi' => [['email_verified' => false]],
            'token untuk aplikasi lain' => [['aud' => 'aplikasi-lain.apps.googleusercontent.com']],
            'penerbit palsu' => [['iss' => 'https://penyusup.example']],
            'kedaluwarsa' => [['exp' => 1]],
        ];
    }

    #[DataProvider('invalidProofs')]
    public function test_invalid_google_proof_is_rejected(array $overrides): void
    {
        $this->victim();

        $this->post('/auth/google', [
            'id_token' => $this->firebaseToken(),
            'google_id_token' => $this->sign($this->googlePayload($overrides)),
            'role' => 'STUDENT',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_missing_forged_or_non_google_proof_is_rejected(): void
    {
        $this->victim();
        $valid = $this->sign($this->googlePayload());

        $attempts = [
            'tanpa token Google' => [$this->firebaseToken(), null],
            'tanda tangan palsu' => [$this->firebaseToken(), $this->sign($this->googlePayload(), $this->newKey())],
            'login kata sandi' => [$this->firebaseToken(['firebase' => ['sign_in_provider' => 'password']]), $valid],
        ];

        foreach ($attempts as $label => [$firebase, $google]) {
            $this->post('/auth/google', ['id_token' => $firebase, 'google_id_token' => $google, 'role' => 'STUDENT'])
                ->assertSessionHasErrors('email');
            $this->assertGuest(null, $label);
        }
    }
}
