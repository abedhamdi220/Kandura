<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiCorsAndLocaleTest extends TestCase
{
    public function test_api_preflight_allows_the_configured_frontend_origin_and_headers(): void
    {
        config([
            'cors.paths' => ['api/*'],
            'cors.allowed_origins' => ['https://store.kandura.test'],
            'cors.allowed_methods' => ['*'],
            'cors.allowed_headers' => [
                'Accept',
                'Authorization',
                'Content-Type',
                'Origin',
                'X-Requested-With',
                'Accept-Language',
            ],
            'cors.supports_credentials' => false,
        ]);

        $response = $this->call(
            'OPTIONS',
            '/api/v1/general/checkout-config',
            [],
            [],
            [],
            [
                'HTTP_ORIGIN' => 'https://store.kandura.test',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type,accept-language,x-requested-with',
            ]
        );

        $response->assertStatus(204);
        $response->assertHeader('Access-Control-Allow-Origin', 'https://store.kandura.test');

        $allowedHeaders = strtolower((string) $response->headers->get('Access-Control-Allow-Headers'));
        $this->assertStringContainsString('authorization', $allowedHeaders);
        $this->assertStringContainsString('accept-language', $allowedHeaders);
        $this->assertStringContainsString('content-type', $allowedHeaders);
    }

    public function test_api_preflight_does_not_allow_an_unconfigured_origin(): void
    {
        config([
            'cors.paths' => ['api/*'],
            'cors.allowed_origins' => ['https://store.kandura.test'],
            'cors.allowed_methods' => ['*'],
            'cors.allowed_headers' => ['*'],
            'cors.supports_credentials' => false,
        ]);

        $response = $this->call(
            'OPTIONS',
            '/api/v1/general/checkout-config',
            [],
            [],
            [],
            [
                'HTTP_ORIGIN' => 'https://attacker.example',
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
            ]
        );

        // Fruitcake emits the sole configured origin as a fixed value.
        // The browser will reject this response for attacker.example because
        // the returned origin does not match the requesting origin.
        $this->assertSame('https://store.kandura.test', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://attacker.example', $response->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_api_routes_include_the_locale_middleware(): void
    {
        $route = Route::getRoutes()->match(
            Request::create('/api/v1/general/checkout-config', 'GET')
        );

        $this->assertContains(SetLocale::class, $route->gatherMiddleware());
    }

    public function test_api_locale_is_negotiated_from_the_accept_language_header(): void
    {
        $originalLocale = App::getLocale();

        try {
            config([
                'app.locale' => 'ar',
                'app.supported_locales' => ['ar', 'en'],
            ]);

            $request = Request::create(
                '/api/v1/example',
                'GET',
                [],
                [],
                [],
                ['HTTP_ACCEPT_LANGUAGE' => 'en-US,en;q=0.9,ar;q=0.5']
            );

            $response = (new SetLocale())->handle(
                $request,
                static fn () => response(app('translator')->getLocale())
            );

            $this->assertSame('en', $response->getContent());
        } finally {
            App::setLocale($originalLocale);
        }
    }

    public function test_api_locale_falls_back_to_the_application_locale_for_unsupported_languages(): void
    {
        $originalLocale = App::getLocale();

        try {
            config([
                'app.locale' => 'en',
                'app.supported_locales' => ['ar', 'en'],
            ]);

            $request = Request::create(
                '/api/v1/example',
                'GET',
                [],
                [],
                [],
                ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR,fr;q=0.9']
            );

            $response = (new SetLocale())->handle(
                $request,
                static fn () => response(app('translator')->getLocale())
            );

            $this->assertSame('en', $response->getContent());
        } finally {
            App::setLocale($originalLocale);
        }
    }
    public function test_web_request_resets_the_locale_to_the_application_default_when_no_session_locale_exists(): void
    {
        $originalLocale = App::getLocale();

        try {
            config([
                'app.locale' => 'ar',
                'app.supported_locales' => ['ar', 'en'],
            ]);
            app('translator')->setLocale('en');

            $request = Request::create('/dashboard', 'GET');

            $response = (new SetLocale())->handle(
                $request,
                static fn () => response(app('translator')->getLocale())
            );

            $this->assertSame('ar', $response->getContent());
        } finally {
            App::setLocale($originalLocale);
        }
    }

}
