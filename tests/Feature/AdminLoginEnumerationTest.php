<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminLoginEnumerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_and_existing_admin_emails_return_the_same_generic_login_error(): void
    {
        Admin::create([
            'email' => 'known-admin@example.test',
            'password' => Hash::make('CorrectPassword123!'),
            'is_super_admin' => false,
        ]);

        $unknownResponse = $this->from('/authentication/boxed/sign-in')
            ->post('/authentication/boxed/sign-in', [
                'email' => 'unknown-admin@example.test',
                'password' => 'WrongPassword123!',
            ]);

        $unknownResponse
            ->assertRedirect('/authentication/boxed/sign-in')
            ->assertSessionHasErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);

        $knownResponse = $this->from('/authentication/boxed/sign-in')
            ->post('/authentication/boxed/sign-in', [
                'email' => 'known-admin@example.test',
                'password' => 'WrongPassword123!',
            ]);

        $knownResponse
            ->assertRedirect('/authentication/boxed/sign-in')
            ->assertSessionHasErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);
    }

    public function test_admin_login_rejects_malformed_email_without_querying_account_existence(): void
    {
        $response = $this->from('/authentication/boxed/sign-in')
            ->post('/authentication/boxed/sign-in', [
                'email' => 'not-an-email',
                'password' => 'SomePassword123!',
            ]);

        $response->assertRedirect('/authentication/boxed/sign-in');
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('admins', 0);
    }
}
