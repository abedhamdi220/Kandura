<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\PassportSigningKeyLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

class PassportProductionReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_passport_signing_keys_are_encrypted_and_form_a_matching_rsa_pair(): void
    {
        $storedKeys = DB::table('passport_signing_keys')
            ->where('id', 1)
            ->first();

        $this->assertNotNull($storedKeys);
        $this->assertStringNotContainsString('BEGIN', $storedKeys->private_key);
        $this->assertStringNotContainsString('BEGIN', $storedKeys->public_key);

        $privateKey = Crypt::decryptString($storedKeys->private_key);
        $publicKey = Crypt::decryptString($storedKeys->public_key);

        $privateKeyResource = openssl_pkey_get_private($privateKey);
        $publicKeyResource = openssl_pkey_get_public($publicKey);

        $this->assertNotFalse($privateKeyResource);
        $this->assertNotFalse($publicKeyResource);

        $privateDetails = openssl_pkey_get_details($privateKeyResource);
        $publicDetails = openssl_pkey_get_details($publicKeyResource);

        $this->assertSame(
            trim($privateDetails['key']),
            trim($publicDetails['key'])
        );
    }

    public function test_passport_signing_key_loader_populates_configuration_from_the_database(): void
    {
        config([
            'passport.private_key' => null,
            'passport.public_key' => null,
        ]);

        app(PassportSigningKeyLoader::class)->load();

        $this->assertTrue(openssl_pkey_get_private(config('passport.private_key')) !== false);
        $this->assertTrue(openssl_pkey_get_public(config('passport.public_key')) !== false);
    }

    public function test_customer_personal_access_client_exists_and_is_reused_without_duplicates(): void
    {
        $repository = app(ClientRepository::class);
        $client = $repository->personalAccessClient('customers');

        $this->assertSame('customers', $client->provider);
        $this->assertFalse($client->revoked);
        $this->assertTrue($client->hasGrantType('personal_access'));

        $clientCount = DB::table('oauth_clients')->count();
        $migration = require database_path(
            'migrations/2026_12_28_160001_ensure_customer_personal_access_client.php'
        );
        $migration->up();

        $this->assertSame($clientCount, DB::table('oauth_clients')->count());
    }

    public function test_customer_can_create_a_passport_token_using_the_persistent_signing_keys(): void
    {
        config([
            'passport.private_key' => null,
            'passport.public_key' => null,
        ]);

        $customer = Customer::create([
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 18),
            'password' => 'test-password',
        ]);

        // This call exercises the same Passport AuthorizationServer resolution
        // path used by AuthService::register() after a customer is created.
        $token = $customer->createToken('registration-readiness-test');

        $this->assertNotEmpty($token->accessToken);
        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $customer->id,
            'name' => 'registration-readiness-test',
            'revoked' => false,
        ]);
    }
}
