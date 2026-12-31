<?php

namespace Tests\Feature;

use App\Enums\DesignOptionType;
use App\Models\Admin;
use App\Models\Customer;
use App\Models\Design;
use App\Models\DesignOption;
use App\Models\Media;
use App\Services\AuthService;
use App\Services\ShowcaseCatalogOwner;
use Database\Seeders\ShowcaseCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShowcaseCatalogAuthoringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['filesystems.media_disk' => 'public']);
        Storage::fake('public');
    }

    public function test_showcase_seeder_is_idempotent_and_creates_a_locked_system_owner(): void
    {
        $this->seed(ShowcaseCatalogSeeder::class);

        $designCount = Design::query()->count();
        $optionCount = DesignOption::query()->count();
        $mediaCount = Media::query()->count();

        $this->seed(ShowcaseCatalogSeeder::class);

        $this->assertSame(40, $designCount);
        $this->assertSame(33, $optionCount);
        $this->assertSame($designCount, Design::query()->count());
        $this->assertSame($optionCount, DesignOption::query()->count());
        $this->assertSame($mediaCount, Media::query()->count());
        $this->assertSame(100, $mediaCount);

        $owner = Customer::query()->where('phone', ShowcaseCatalogOwner::PHONE)->firstOrFail();
        $this->assertSame(40, Design::query()->where('customer_id', $owner->id)->where('is_active', false)->where('is_public', false)->whereNull('size_id')->count());
        $this->assertSame(80, (int) Design::query()->withCount('media')->get()->sum('media_count'));
        $this->assertSame(200, (int) Design::query()->withCount('options')->get()->sum('options_count'));
        $this->assertSame(0, (int) Design::query()->with('reviews')->get()->sum(fn (Design $design) => $design->reviews->count()));
        $noor = Design::query()->where('sku', 'NOOR-011')->firstOrFail();
        $this->assertSame(2, $noor->media()->count());

        $primaryMedia = $noor->media()->where('file_path', 'showcase/designs/noor-classic-primary.webp')->firstOrFail();
        $detailMedia = $noor->media()->where('file_path', 'showcase/designs/noor-classic-detail.webp')->firstOrFail();
        $this->assertSame('image/webp', $primaryMedia->mime_type);
        $this->assertSame('image/webp', $detailMedia->mime_type);

        foreach ([$primaryMedia, $detailMedia] as $media) {
            $bytes = Storage::disk($media->storageDisk())->get($media->file_path);
            $this->assertSame('RIFF', substr($bytes, 0, 4));
            $this->assertSame('WEBP', substr($bytes, 8, 4));
        }
        $this->assertTrue($owner->is_system);
        $this->assertSame('Kandura Studio', $owner->profile->getTranslation('name', 'en'));
        $this->assertCount(0, $owner->roles);

        $this->expectException(ValidationException::class);
        app(AuthService::class)->login([
            'phone' => ShowcaseCatalogOwner::PHONE,
            'password' => 'not-a-real-password',
        ]);
    }

    public function test_showcase_seeder_rejects_invalid_private_storage_before_database_writes(): void
    {
        config([
            'filesystems.showcase_media_disk' => 's3_private',
            'filesystems.showcase_media_visibility' => 'private',
            'filesystems.disks.s3_private.visibility' => 'public',
        ]);

        try {
            $this->seed(ShowcaseCatalogSeeder::class);
            $this->fail('The seeder must reject a disk without private visibility.');
        } catch (\\InvalidArgumentException $exception) {
            $this->assertStringContainsString('private visibility', $exception->getMessage());
        }

        $this->assertDatabaseCount('designs', 0);
        $this->assertDatabaseCount('design_options', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_only_super_admin_can_open_design_and_option_authoring_pages(): void
    {
        $regularAdmin = Admin::query()->create([
            'email' => 'catalog-manager@example.test',
            'password' => 'Strong-Admin-Password-123!',
            'is_super_admin' => false,
        ]);

        $this->actingAs($regularAdmin, 'admin');
        $this->get(route('admin.designs.create'))->assertForbidden();
        $this->get(route('admin.design-options.create'))->assertForbidden();

        auth('admin')->logout();

        $superAdmin = Admin::query()->create([
            'email' => 'catalog-super-admin@example.test',
            'password' => 'Strong-Super-Admin-Password-123!',
            'is_super_admin' => true,
        ]);

        $this->actingAs($superAdmin, 'admin');
        $this->get(route('admin.designs.create'))->assertOk();
        $this->get(route('admin.design-options.create'))->assertOk();
    }

    public function test_super_admin_can_create_a_draft_design_owned_by_the_system_customer(): void
    {
        $superAdmin = Admin::query()->create([
            'email' => 'authoring-super-admin@example.test',
            'password' => 'Strong-Super-Admin-Password-123!',
            'is_super_admin' => true,
        ]);

        $this->actingAs($superAdmin, 'admin');

        $response = $this->post(route('admin.designs.store'), [
            'slug' => 'test-showcase-design',
            'sku' => 'TEST-SHOW-001',
            'name' => ['ar' => 'تصميم اختبار', 'en' => 'Test Showcase Design'],
            'title' => ['ar' => 'عنوان تصميم الاختبار', 'en' => 'Test Showcase Title'],
            'subtitle' => ['ar' => 'عنوان فرعي', 'en' => 'A clear subtitle'],
            'description' => ['ar' => 'وصف عربي لاختبار إنشاء التصميم.', 'en' => 'An English description for the showcase design.'],
            'total_price' => 350,
            'collection' => 'testing',
            'sort_order' => 1,
            'options' => [],
            'images' => [UploadedFile::fake()->image('test-showcase.jpg', 240, 320)],
        ]);

        $design = Design::query()->where('sku', 'TEST-SHOW-001')->firstOrFail();
        $owner = Customer::query()->findOrFail($design->customer_id);

        $response->assertRedirect(route('admin.designs.show', $design));
        $this->assertSame($superAdmin->id, $design->created_by_admin_id);
        $this->assertTrue($owner->is_system);
        $this->assertFalse($design->is_active);
        $this->assertFalse($design->is_public);
        $this->assertCount(1, $design->media);
    }

    public function test_super_admin_can_create_fully_described_design_options(): void
    {
        $superAdmin = Admin::query()->create([
            'email' => 'option-author@example.test',
            'password' => 'Strong-Super-Admin-Password-123!',
            'is_super_admin' => true,
        ]);

        $this->actingAs($superAdmin, 'admin');

        $response = $this->post(route('admin.design-options.store'), [
            'slug' => 'test-custom-color',
            'type' => DesignOptionType::COLOR->value,
            'name' => ['ar' => 'لون تجريبي', 'en' => 'Test Color'],
            'title' => ['ar' => 'لون الاختبار', 'en' => 'Test Color Title'],
            'subtitle' => ['ar' => 'درجة للاختبار', 'en' => 'A test colorway'],
            'description' => ['ar' => 'وصف لون تجريبي.', 'en' => 'A test color description.'],
            'value_json' => json_encode(['hex' => '#123456']),
            'price_adjustment' => 0,
            'sort_order' => 90,
            'is_active' => '1',
            'is_featured' => '1',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.design-options.index'));
        $option = DesignOption::query()->where('slug', 'test-custom-color')->firstOrFail();
        $this->assertSame('#123456', $option->value['hex']);
        $this->assertTrue($option->is_active);
        $this->assertTrue($option->is_featured);
        $this->assertSame('Test Color Title', $option->getTranslation('title', 'en'));
    }

    public function test_showcase_catalog_seeder_can_store_all_catalog_assets_on_a_private_s3_disk(): void
    {
        Storage::fake('s3_private');
        config([
            'filesystems.media_disk' => 'public',
            'filesystems.showcase_media_disk' => 's3_private',
            'filesystems.showcase_media_visibility' => 'private',
            'filesystems.disks.s3_private.visibility' => 'private',
        ]);

        $this->seed(ShowcaseCatalogSeeder::class);

        $this->assertSame(100, Media::query()->count());
        $this->assertSame(
            100,
            Media::query()->where('disk', 's3_private')->where('visibility', 'private')->count()
        );

        foreach (Media::query()->get() as $media) {
            Storage::disk('s3_private')->assertExists($media->file_path);
            $this->assertStringContainsString('/api/v1/public/media/', $media->file_url);
        }

        $this->assertSame(
            40,
            Design::query()->where('is_active', false)->where('is_public', false)->whereNull('size_id')->count()
        );
    }

}
