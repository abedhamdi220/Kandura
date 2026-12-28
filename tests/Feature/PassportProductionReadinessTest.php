<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Services\PassportSigningKeyLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use phpseclib3\Crypt\RSA;
use League\OAuth2\Server\ResourceServer;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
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

    public function test_invalid_configured_environment_key_pair_falls_back_to_persistent_keys(): void
    {
        $storedKeys = DB::table('passport_signing_keys')
            ->where('id', 1)
            ->first();

        $this->assertNotNull($storedKeys);

        $expectedPrivateKey = Crypt::decryptString($storedKeys->private_key);
        $expectedPublicKey = Crypt::decryptString($storedKeys->public_key);

        // Supply a separately valid RSA private key with the production
        // public key. Each PEM is parseable, but the pair does not match.
        $differentPrivateKey = RSA::createKey(2048);

        config([
            'passport.private_key' => (string) $differentPrivateKey,
            'passport.public_key' => $expectedPublicKey,
        ]);

        app(PassportSigningKeyLoader::class)->load();

        $loadedPrivateDetails = openssl_pkey_get_details(
            openssl_pkey_get_private(config('passport.private_key'))
        );
        $expectedPrivateDetails = openssl_pkey_get_details(
            openssl_pkey_get_private($expectedPrivateKey)
        );

        $this->assertSame(
            trim($expectedPrivateDetails['key']),
            trim($loadedPrivateDetails['key'])
        );
        $this->assertSame(
            trim($expectedPublicKey),
            trim(config('passport.public_key'))
        );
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

        $token = $customer->createToken('registration-readiness-test');

        $this->assertNotEmpty($token->accessToken);
        $this->assertDatabaseHas('oauth_access_tokens', [
            'user_id' => $customer->id,
            'name' => 'registration-readiness-test',
            'revoked' => false,
        ]);
    }

    public function test_unauthenticated_customer_profile_request_returns_401(): void
    {
        $this->getJson('/api/v1/account/profile')
            ->assertUnauthorized();
    }

    public function test_customer_bearer_token_is_validated_with_persistent_public_key(): void
    {
        config([
            'passport.private_key' => null,
            'passport.public_key' => null,
        ]);

        $customer = Customer::create([
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 18),
            'password' => 'test-password',
        ]);

        $customer->profile()->create([
            'name' => [
                'en' => 'Passport Test Customer',
                'ar' => 'عميل اختبار Passport',
            ],
            'is_active' => true,
        ]);

        $permission = Permission::firstOrCreate([
            'name' => 'profile.view',
            'guard_name' => 'customer',
        ]);

        $role = Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'customer',
        ]);

        $role->givePermissionTo($permission);
        $customer->assignRole($role);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Issue the token using the database-backed private key.
        $token = $customer->createToken('profile-bearer-auth-test');

        // Emulate a fresh production request where Passport must independently
        // load the public key before validating the Bearer token.
        config([
            'passport.private_key' => null,
            'passport.public_key' => null,
        ]);
        app()->forgetInstance(ResourceServer::class);

        $this->withHeader('Authorization', 'Bearer ' . $token->accessToken)
            ->getJson('/api/v1/account/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.name', 'Passport Test Customer');
    }
}
