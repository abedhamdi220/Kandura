<?php

$configuredOrigins = (string) env(
    'CORS_ALLOWED_ORIGINS',
    env('FRONTEND_URL', 'http://localhost:3000')
);

$allowedOrigins = array_values(array_unique(array_filter(array_map(
    static function (string $origin): ?string {
        $origin = trim($origin);

        if ($origin === '') {
            return null;
        }

        $parts = parse_url($origin);

        if (
            !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower(rtrim($parts['host'], '.'));
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $scheme . '://' . $host . $port;
    },
    explode(',', $configuredOrigins)
))));

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Never use '*' here: the browser origin must be explicitly configured.
    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Origin',
        'X-Requested-With',
        'X-CSRF-TOKEN',
        'X-XSRF-TOKEN',
        'Accept-Language',
    ],

    'exposed_headers' => [],

    'max_age' => 86400,

    // Passport Bearer tokens are sent explicitly; cookie credentials are not used.
    'supports_credentials' => false,
];
