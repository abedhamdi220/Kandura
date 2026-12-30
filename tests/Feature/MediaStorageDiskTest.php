<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageDiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_media_uses_the_configured_media_disk_and_records_its_size(): void
    {
        Storage::fake('s3');
        config([
            'filesystems.default' => 'local',
            'filesystems.media_disk' => 's3',
        ]);

        $profile = $this->createCustomerProfile();
        $media = store_media(
            $profile,
            UploadedFile::fake()->image('avatar.png', 16, 16),
            'profile-images'
        );

        $this->assertNotNull($media);
        $this->assertSame('s3', $media->disk);
        $this->assertGreaterThan(0, (int) $media->file_size);
        Storage::disk('s3')->assertExists($media->file_path);
        $this->assertSame(
            Storage::disk('s3')->url($media->file_path),
            $media->file_url
        );
    }

    public function test_media_urls_use_the_disk_saved_on_the_media_record(): void
    {
        Storage::fake('s3');
        Storage::fake('public');
        config(['filesystems.default' => 'public']);

        $profile = $this->createCustomerProfile();
        $media = $profile->media()->create([
            'file_name' => 'design.jpg',
            'file_path' => 'uploads/designs/design.jpg',
            'mime_type' => 'image/jpeg',
            'file_type' => 'image',
            'file_size' => 100,
            'disk' => 's3',
        ]);

        $this->assertSame(
            Storage::disk('s3')->url($media->file_path),
            $media->file_url
        );
    }

    public function test_thumbnail_lookup_uses_the_media_records_disk(): void
    {
        Storage::fake('s3');
        Storage::fake('public');
        config(['filesystems.default' => 'public']);

        $profile = $this->createCustomerProfile();
        $thumbPath = 'uploads/profile-images/avatar_thumb.jpg';
        Storage::disk('s3')->put($thumbPath, 'thumbnail');

        $media = $profile->media()->create([
            'file_name' => 'avatar.jpg',
            'file_path' => 'uploads/profile-images/avatar.jpg',
            'mime_type' => 'image/jpeg',
            'file_type' => 'image',
            'file_size' => 100,
            'disk' => 's3',
        ]);

        $this->assertSame(
            Storage::disk('s3')->url($thumbPath),
            $media->getUrl('thumb')
        );
    }

    public function test_delete_media_uses_each_records_disk_instead_of_the_default_disk(): void
    {
        Storage::fake('s3');
        Storage::fake('public');
        config(['filesystems.default' => 'public']);

        $profile = $this->createCustomerProfile();
        $path = 'profile-images/customer-avatar.png';
        Storage::disk('s3')->put($path, 'avatar');

        $media = $profile->media()->create([
            'file_name' => 'avatar.png',
            'file_path' => $path,
            'mime_type' => 'image/png',
            'file_type' => 'image',
            'file_size' => 6,
            'disk' => 's3',
        ]);

        delete_media($profile);

        Storage::disk('s3')->assertMissing($path);
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_legacy_media_without_a_disk_remains_on_public_for_urls_and_deletion(): void
    {
        Storage::fake('public');
        Storage::fake('s3');
        config(['filesystems.default' => 's3']);

        $profile = $this->createCustomerProfile();
        $path = 'profile-images/legacy-avatar.png';
        Storage::disk('public')->put($path, 'legacy');

        $media = $profile->media()->create([
            'file_name' => 'legacy-avatar.png',
            'file_path' => $path,
            'mime_type' => 'image/png',
            'file_type' => 'image',
            'file_size' => 6,
            'disk' => null,
        ]);

        $this->assertSame(
            Storage::disk('public')->url($path),
            $media->file_url
        );

        delete_media($profile);

        Storage::disk('public')->assertMissing($path);
        Storage::disk('s3')->assertMissing($path);
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_replacing_media_stores_the_new_file_before_removing_the_old_file(): void
    {
        Storage::fake('public');
        Storage::fake('s3');
        config(['filesystems.media_disk' => 's3']);

        $profile = $this->createCustomerProfile();
        $oldPath = 'profile-images/old-avatar.png';
        Storage::disk('public')->put($oldPath, 'old');
        $profile->media()->create([
            'file_name' => 'old-avatar.png',
            'file_path' => $oldPath,
            'mime_type' => 'image/png',
            'file_type' => 'image',
            'file_size' => 3,
            'disk' => null,
        ]);

        $newMedia = update_media(
            $profile,
            UploadedFile::fake()->image('new-avatar.png', 16, 16),
            'profile-images'
        );

        $this->assertNotNull($newMedia);
        $this->assertSame('s3', $newMedia->disk);
        Storage::disk('s3')->assertExists($newMedia->file_path);
        Storage::disk('public')->assertMissing($oldPath);
        $this->assertDatabaseCount('media', 1);
    }

    private function createCustomerProfile()
    {
        $customer = Customer::create([
            'phone' => (string) random_int(1000000000, 9999999999),
            'password' => 'TestPassword123!',
        ]);

        return $customer->profile()->create([
            'name' => ['en' => 'Test Customer'],
            'is_active' => true,
        ]);
    }
}
