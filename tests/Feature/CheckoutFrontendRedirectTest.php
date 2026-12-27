<?php

namespace Tests\Feature;

use Tests\TestCase;

class CheckoutFrontendRedirectTest extends TestCase
{
    public function test_cancelled_stripe_checkout_returns_to_the_configured_frontend_cart(): void
    {
        config([
            'services.frontend.url' => 'https://store.kandura.test',
        ]);

        $this->get('/checkout/cancel')
            ->assertRedirect('https://store.kandura.test/cart?checkout=cancelled');
    }

    public function test_checkout_cancel_keeps_the_laravel_fallback_when_frontend_url_is_missing(): void
    {
        config([
            'services.frontend.url' => null,
        ]);

        $this->get('/checkout/cancel')
            ->assertOk()
            ->assertViewIs('checkout.cancel');
    }

    public function test_checkout_cancel_rejects_non_http_frontend_redirect_targets(): void
    {
        config([
            'services.frontend.url' => 'javascript:alert(1)',
        ]);

        $this->get('/checkout/cancel')
            ->assertOk()
            ->assertViewIs('checkout.cancel');
    }
}
