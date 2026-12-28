<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\ProductionSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionSuperAdminSeederTest extends TestCase
{
    use RefreshDatabase;

    private array $originalEnvironment = [];

    private array $environmentKeys = [
        'INITIAL_ADMIN_PROVISIONING_ENABLED',
        'INITIAL_ADMIN_EMAIL',
        'INITIAL_ADMIN_PASSWORD',
        'INITIAL_ADMIN_NAME',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach ($this->environmentKeys as $key) {
            $this->originalEnvironment[$key] = [
                'getenv' => getenv($key),
                'env_exists' => array_key_exists($key, $_ENV),
                'env' => $_ENV[$key] ?? null,
                'server_exists' => array_key_exists($key, $_SERVER),
                'server' => $_SERVER[$key] ?? null,
            ];
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $key => $original) {
            if ($original['getenv'] === false) {
                putenv($key);
            } else {
                putenv($key.'='.$original['getenv']);
            }

            if ($original['env_exists']) {
                $_ENV[$key] = $original['env'];
            } else {
                unset($_ENV[$key]);
            }

            if ($original['server_exists']) {
                $_SERVER[$key] = $original['server'];
            } else {
                unset($_SERVER[$key]);
            }
        }

        parent::tearDown();
    }

    public function test_it_creates_only_the_configured_super_admin_and_is_idempotent(): void
    {
        $email = 'initial-admin@example.com';
        $password = 'N3v3r-Reuse-This-Long-Secret!';
        $this->configureProvisioning($email, $password);

        $seeder = app(ProductionSuperAdminSeeder::class);
        $seeder->run();

        $admin = Admin::query()->where('email', $email)->firstOrFail();
        $storedPassword = $admin->getRawOriginal('password');

        $this->assertTrue($admin->is_super_admin);
        $this->assertTrue(Hash::check($password, $storedPassword));
        $this->assertTrue($admin->hasRole('super_admin', 'admin'));
        $this->assertSame('Super Admin', $admin->profile->getTranslation('name', 'en'));
        $this->assertSame(1, Admin::query()->count());
        $this->assertDatabaseCount('customers', 0);

        $admin->password = 'A different password that must remain unchanged!';
        $admin->save();

        $seeder->run();

        $admin->refresh();

        $this->assertSame(1, Admin::query()->count());
        $this->assertTrue(Hash::check(
            'A different password that must remain unchanged!',
            $admin->getRawOriginal('password')
        ));
        $this->assertTrue($admin->hasRole('super_admin', 'admin'));
    }

    public function test_it_does_not_promote_an_existing_regular_admin_by_email(): void
    {
        $email = 'existing-admin@example.com';
        $this->configureProvisioning($email, 'N3v3r-Reuse-This-Long-Secret!');

        $existingAdmin = Admin::query()->create([
            'email' => $email,
            'password' => 'Existing-Password-Not-To-Be-Changed!',
            'is_super_admin' => false,
        ]);
        $originalPasswordHash = $existingAdmin->getRawOriginal('password');
        $originalRoleCount = Role::query()->count();

        try {
            app(ProductionSuperAdminSeeder::class)->run();
            $this->fail('The seeder should refuse to promote an existing regular admin.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('existing non-super-admin', $exception->getMessage());
        }

        $existingAdmin->refresh();

        $this->assertFalse($existingAdmin->is_super_admin);
        $this->assertSame($originalPasswordHash, $existingAdmin->getRawOriginal('password'));
        $this->assertFalse($existingAdmin->hasRole('super_admin', 'admin'));
        $this->assertSame(1, Admin::query()->count());
        $this->assertSame($originalRoleCount, Role::query()->count());
    }

    public function test_it_requires_the_explicit_one_time_provisioning_switch(): void
    {
        $this->setEnvironment('INITIAL_ADMIN_PROVISIONING_ENABLED', 'false');
        $this->setEnvironment('INITIAL_ADMIN_EMAIL', 'initial-admin@example.com');
        $this->setEnvironment('INITIAL_ADMIN_PASSWORD', 'N3v3r-Reuse-This-Long-Secret!');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Super Admin provisioning is disabled');

        app(ProductionSuperAdminSeeder::class)->run();
    }

    private function configureProvisioning(string $email, string $password): void
    {
        $this->setEnvironment('INITIAL_ADMIN_PROVISIONING_ENABLED', 'true');
        $this->setEnvironment('INITIAL_ADMIN_EMAIL', $email);
        $this->setEnvironment('INITIAL_ADMIN_PASSWORD', $password);
        $this->setEnvironment('INITIAL_ADMIN_NAME', 'Super Admin');
    }

    private function setEnvironment(string $key, string $value): void
    {
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
