<?php

namespace Tests\Feature;

use App\Http\Requests\Access\Api\RegisterRequest;
use App\Http\Requests\Profile\UpdateCustomerProfileRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CustomerProfileRequestCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_does_not_require_a_profile_image_and_still_requires_password_confirmation(): void
    {
        $payload = [
            'name' => [
                'ar' => 'عميل تجريبي',
                'en' => 'Test Customer',
            ],
            'phone' => '0501234567',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ];

        // Instantiate directly: resolving a FormRequest from the container
        // triggers Laravel's automatic request validation lifecycle.
        $validator = Validator::make($payload, (new RegisterRequest())->rules());

        $this->assertFalse($validator->fails(), json_encode($validator->errors()->all()));
        $this->assertArrayNotHasKey('profile_image', $validator->validated());
    }

    public function test_registration_rejects_a_password_confirmation_mismatch(): void
    {
        $payload = [
            'name' => [
                'ar' => 'عميل تجريبي',
                'en' => 'Test Customer',
            ],
            'phone' => '0501234568',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'DifferentPass123!',
        ];

        $validator = Validator::make($payload, (new RegisterRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('password'));
    }

    public function test_profile_image_can_be_null_when_the_customer_removes_the_avatar(): void
    {
        $validator = Validator::make(
            ['profile_image' => null],
            (new UpdateCustomerProfileRequest())->rules()
        );

        $this->assertFalse($validator->fails(), json_encode($validator->errors()->all()));
    }
}
