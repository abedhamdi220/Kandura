<?php

namespace Tests\Feature;

use App\Http\Resources\MediaResource;
use App\Models\Customer;
use App\Models\Design;
use App\Models\Size;
use App\Policies\DesignPolicy;
use App\Services\DesignService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PrivateDesignMediaTest extends TestCase
{
    use DatabaseMigrations;

    public function test_private_design_uploads_use_the_private_disk_when_the_feature_is_enabled(): void
    {
        Storage::fake('private');
        config([
            'filesystems.private_design_media_enabled' => true,
            'filesystems.private_media_disk' => 'private',
        ]);

        $customer = $this->makeCustomer('private-design-upload');

        $design = app(DesignService::class)->createDesign([
            'name' => ['en' => 'Private design'],
            'size_id' => $this->makeSize()->id,
            'is_public' => false,
            'images' => [
                UploadedFile::fake()->image('private-design.png', 20, 20),
            ],
        ], $customer->id);

        $media = $design->media()->firstOrFail();

        $this->assertSame('private', $media->disk);
        $this->assertSame('private', $media->visibility);
        Storage::disk('private')->assertExists($media->file_path);

        $url = $media->file_url;
        $this->assertStringContainsString('/api/v1/public/media/' . $media->id . '/download', $url);
        $this->assertNotSame(Storage::disk('private')->url($media->file_path), $url);
        $this->assertTrue(URL::hasValidSignature(Request::create($url)));
    }

    public function test_disabled_private_design_media_keeps_the_existing_public_disk_behavior(): void
    {
        Storage::fake('public');
        config([
            'filesystems.private_design_media_enabled' => false,
            'filesystems.media_disk' => 'public',
        ]);

        $customer = $this->makeCustomer('public-design-upload-fallback');

        $design = app(DesignService::class)->createDesign([
            'name' => ['en' => 'Public-compatible design'],
            'size_id' => $this->makeSize()->id,
            'is_public' => false,
            'images' => [
                UploadedFile::fake()->image('design.png', 20, 20),
            ],
        ], $customer->id);

        $media = $design->media()->firstOrFail();

        $this->assertSame('public', $media->visibility);
        $this->assertSame('public', $media->disk);
        $this->assertSame(
            Storage::disk('public')->url($media->file_path),
            $media->file_url
        );
    }

    public function test_private_media_route_streams_the_object_without_exposing_its_storage_url(): void
    {
        Storage::fake('private');
        $profile = $this->makeCustomer('private-media-download')->profile()->create([
            'name' => ['en' => 'Private media customer'],
            'is_active' => true,
        ]);

        $path = 'uploads/designs/private-file.txt';
        Storage::disk('private')->put($path, 'private-media-payload');

        $media = $profile->media()->create([
            'file_name' => 'private-file.txt',
            'file_path' => $path,
            'mime_type' => 'text/plain',
            'file_type' => 'text',
            'file_size' => 21,
            'disk' => 'private',
            'visibility' => 'private',
        ]);

        $url = (new MediaResource($media))->toArray(request())['url'];
        $this->assertStringContainsString('/api/v1/public/media/' . $media->id . '/download', $url);
        $this->assertNotSame(Storage::disk('private')->url($path), $url);

        $response = $this->get($url);

        $response->assertOk();
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertStreamed();
        $response->assertStreamedContent('private-media-payload');
    }

    public function test_private_media_rejects_tampered_and_expired_signed_urls(): void
    {
        Storage::fake('private');
        $profile = $this->makeCustomer('private-media-expired')->profile()->create([
            'name' => ['en' => 'Private media customer'],
            'is_active' => true,
        ]);

        $path = 'uploads/designs/expiring-file.txt';
        Storage::disk('private')->put($path, 'private');

        $media = $profile->media()->create([
            'file_name' => 'expiring-file.txt',
            'file_path' => $path,
            'mime_type' => 'text/plain',
            'file_type' => 'text',
            'file_size' => 7,
            'disk' => 'private',
            'visibility' => 'private',
        ]);

        $validUrl = $media->file_url;
        $parts = parse_url($validUrl);
        parse_str($parts['query'] ?? '', $query);
        $query['signature'] = Str::random(40);
        $tamperedUrl = $parts['scheme'] . '://' . $parts['host']
            . ($parts['port'] ?? null ? ':' . $parts['port'] : '')
            . $parts['path'] . '?' . http_build_query($query);

        $this->get($tamperedUrl)->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute(
            'media.download',
            now()->subMinute(),
            ['media' => $media->id]
        );

        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_private_design_policy_allows_the_owner_and_denies_other_customers(): void
    {
        $owner = $this->makeCustomer('private-design-owner');
        $other = $this->makeCustomer('private-design-other');
        $design = Design::create([
            'customer_id' => $owner->id,
            'size_id' => $this->makeSize()->id,
            'name' => ['en' => 'Private design'],
            'description' => ['en' => 'Owner-only design'],
            'total_price' => 150,
            'is_active' => true,
            'is_public' => false,
        ]);

        $policy = new DesignPolicy();

        $this->assertTrue($policy->view($owner, $design));
        $this->assertFalse($policy->view($other, $design));
    }

    public function test_owner_can_fetch_private_design_but_another_customer_cannot(): void
    {
        Storage::fake('private');
        config([
            'filesystems.private_design_media_enabled' => true,
            'filesystems.private_media_disk' => 'private',
        ]);

        $owner = $this->makeCustomer('private-design-api-owner');
        $other = $this->makeCustomer('private-design-api-other');

        $design = app(DesignService::class)->createDesign([
            'name' => ['en' => 'Private API design'],
            'size_id' => $this->makeSize()->id,
            'is_public' => false,
            'images' => [
                UploadedFile::fake()->image('private-api-design.png', 20, 20),
            ],
        ], $owner->id);

        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();
        $permission = Permission::findOrCreate('designs.view', 'customer');
        $owner->givePermissionTo($permission);
        $other->givePermissionTo($permission);
        $permissionRegistrar->forgetCachedPermissions();

        Passport::actingAs($other, [], 'customer');
        $this->getJson('/api/v1/shop/designs/' . $design->id)->assertForbidden();

        Passport::actingAs($owner, [], 'customer');
        $response = $this->getJson('/api/v1/shop/designs/' . $design->id);
        $response->assertOk();

        $mediaUrl = $response->json('data.media.0.url');
        $this->assertIsString($mediaUrl);
        $this->assertStringContainsString('/api/v1/public/media/', $mediaUrl);
        $this->get($mediaUrl)->assertOk();
    }

    public function test_public_showcase_can_render_private_bucket_media_for_a_public_design(): void
    {
        Storage::fake('private');
        config([
            'filesystems.private_design_media_enabled' => true,
            'filesystems.private_media_disk' => 'private',
        ]);

        $customer = $this->makeCustomer('public-showcase-private-media');
        $publicDesign = app(DesignService::class)->createDesign([
            'name' => ['en' => 'Showcase design'],
            'size_id' => $this->makeSize()->id,
            'is_public' => true,
            'images' => [
                UploadedFile::fake()->image('showcase-design.png', 20, 20),
            ],
        ], $customer->id);
        $hiddenDesign = app(DesignService::class)->createDesign([
            'name' => ['en' => 'Hidden design'],
            'size_id' => $this->makeSize()->id,
            'is_public' => false,
            'images' => [
                UploadedFile::fake()->image('hidden-design.png', 20, 20),
            ],
        ], $customer->id);

        $response = $this->getJson('/api/v1/shop/showcase-designs');
        $response->assertOk();

        $entries = collect($response->json('data'));
        $this->assertTrue($entries->contains('id', $publicDesign->id));
        $this->assertFalse($entries->contains('id', $hiddenDesign->id));

        $publicEntry = $entries->firstWhere('id', $publicDesign->id);
        $mediaUrl = $publicEntry['media'][0]['url'] ?? null;

        $this->assertIsString($mediaUrl);
        $this->assertStringContainsString('/api/v1/public/media/', $mediaUrl);
        $this->get($mediaUrl)->assertOk();
    }

    public function test_production_rejects_a_public_or_shared_s3_disk_for_private_designs(): void
    {
        $customer = $this->makeCustomer('private-design-production-disk-guard');
        $originalEnvironment = $this->app->environment();
        $this->app['env'] = 'production';

        try {
            config([
                'filesystems.private_design_media_enabled' => true,
                'filesystems.private_media_disk' => 's3',
                'filesystems.media_disk' => 's3',
                'filesystems.disks.s3.driver' => 's3',
                'filesystems.disks.s3.visibility' => 'public',
                'filesystems.disks.s3.bucket' => 'kandura-public',
            ]);

            try {
                app(DesignService::class)->createDesign([
                    'name' => ['en' => 'Must not use public storage'],
                    'size_id' => $this->makeSize()->id,
                    'is_public' => false,
                    'images' => [
                        UploadedFile::fake()->image('must-not-be-public.png', 20, 20),
                    ],
                ], $customer->id);

                $this->fail('Private design uploads must reject a public/shared production disk.');
            } catch (\RuntimeException $exception) {
                $this->assertSame(
                    'Private customer design media requires a dedicated S3 disk with private visibility and a separate bucket.',
                    $exception->getMessage()
                );
            }
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $this->assertDatabaseCount('designs', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_private_media_helper_rejects_a_disk_configured_as_public(): void
    {
        $profile = $this->makeCustomer('private-media-public-disk-guard')->profile()->create([
            'name' => ['en' => 'Private media customer'],
            'is_active' => true,
        ]);

        try {
            store_media(
                $profile,
                UploadedFile::fake()->image('must-stay-private.png', 20, 20),
                'uploads/designs',
                'public',
                'private'
            );

            $this->fail('Private media must not be stored on a public disk.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'Private media must be stored on a disk configured with private visibility.',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseCount('media', 0);
    }

    public function test_production_rejects_a_private_disk_that_reuses_the_public_s3_bucket(): void
    {
        $customer = $this->makeCustomer('private-design-shared-bucket-guard');
        $originalEnvironment = $this->app['env'];

        try {
            $this->app['env'] = 'production';

            config([
                'filesystems.private_design_media_enabled' => true,
                'filesystems.private_media_disk' => 's3_private',
                'filesystems.media_disk' => 'public',
                'filesystems.disks.s3.driver' => 's3',
                'filesystems.disks.s3.bucket' => 'kandura-shared',
                'filesystems.disks.s3_private.driver' => 's3',
                'filesystems.disks.s3_private.visibility' => 'private',
                'filesystems.disks.s3_private.bucket' => 'kandura-shared',
            ]);

            try {
                app(DesignService::class)->createDesign([
                    'name' => ['en' => 'Must use a separate private bucket'],
                    'size_id' => $this->makeSize()->id,
                    'is_public' => false,
                    'images' => [
                        UploadedFile::fake()->image('must-use-private-bucket.png', 20, 20),
                    ],
                ], $customer->id);

                $this->fail('Private design uploads must reject a bucket shared with the public S3 disk.');
            } catch (\RuntimeException $exception) {
                $this->assertSame(
                    'Private customer design media requires a dedicated S3 disk with private visibility and a separate bucket.',
                    $exception->getMessage()
                );
            }
        } finally {
            $this->app['env'] = $originalEnvironment;
        }

        $this->assertDatabaseCount('designs', 0);
        $this->assertDatabaseCount('media', 0);
    }

    private function makeSize(): Size
    {
        return Size::create([
            'name' => ['en' => 'Private media test size'],
            'code' => 'PMT-' . Str::upper(Str::random(8)),
        ]);
    }

    private function makeCustomer(string $suffix): Customer
    {
        return Customer::create([
            'phone' => '09' . substr(hash('sha256', $suffix . Str::uuid()->toString()), 0, 20),
            'password' => 'test-password',
        ]);
    }
}
