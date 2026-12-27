<?php

namespace Tests\Feature;

use App\Http\Requests\Access\Web\RegisterRequest as AdminRegisterRequest;
use App\Http\Requests\Design\StoreDesignOptionRequest;
use App\Http\Requests\Design\UpdateDesignOptionRequest;
use App\Http\Requests\Profile\UpdateAdminProfileRequest;
use Tests\TestCase;

class UploadedImageValidationSecurityTest extends TestCase
{
    public function test_admin_registration_avatar_accepts_raster_images_only(): void
    {
        $this->assertRasterOnly(
            (new AdminRegisterRequest())->rules(),
            'profile_image',
            'mimes:jpeg,png,jpg,gif,webp'
        );
    }

    public function test_admin_profile_avatar_accepts_raster_images_only(): void
    {
        $this->assertRasterOnly(
            (new UpdateAdminProfileRequest())->rules(),
            'profile_image',
            'mimes:jpeg,png,jpg,gif,webp'
        );
    }

    public function test_design_option_creation_image_accepts_raster_images_only(): void
    {
        $this->assertRasterOnly(
            (new StoreDesignOptionRequest())->rules(),
            'image',
            'mimes:jpeg,png,jpg,gif'
        );
    }

    public function test_design_option_update_image_accepts_raster_images_only(): void
    {
        $this->assertRasterOnly(
            (new UpdateDesignOptionRequest())->rules(),
            'image',
            'mimes:jpeg,png,jpg,gif'
        );
    }

    private function assertRasterOnly(array $rules, string $field, string $expectedMimeRule): void
    {
        $this->assertArrayHasKey($field, $rules);

        $mimeRule = collect($rules[$field])->first(
            fn ($rule) => is_string($rule) && str_starts_with($rule, 'mimes:')
        );

        $this->assertSame($expectedMimeRule, $mimeRule);
        $this->assertStringNotContainsString('svg', strtolower((string) $mimeRule));
    }
}
