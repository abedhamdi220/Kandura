<?php

namespace Tests\Feature;

use Tests\TestCase;

class DatabaseMySqlSslOptionsTest extends TestCase
{
    public function test_mysql_and_mariadb_use_the_supported_ssl_ca_option_without_deprecations(): void
    {
        $variable = 'MYSQL_ATTR_SSL_CA';
        $caPath = '/tmp/kandura-test-ca.pem';

        $originalProcessValue = getenv($variable);
        $hadEnvValue = array_key_exists($variable, $_ENV);
        $originalEnvValue = $_ENV[$variable] ?? null;
        $hadServerValue = array_key_exists($variable, $_SERVER);
        $originalServerValue = $_SERVER[$variable] ?? null;

        putenv($variable . '=' . $caPath);
        $_ENV[$variable] = $caPath;
        $_SERVER[$variable] = $caPath;

        $deprecations = [];

        set_error_handler(static function (int $severity, string $message) use (&$deprecations): bool {
            if (in_array($severity, [E_DEPRECATED, E_USER_DEPRECATED], true)) {
                $deprecations[] = $message;

                return true;
            }

            return false;
        });

        try {
            $database = require config_path('database.php');
        } finally {
            restore_error_handler();

            if ($originalProcessValue === false) {
                putenv($variable);
            } else {
                putenv($variable . '=' . $originalProcessValue);
            }

            if ($hadEnvValue) {
                $_ENV[$variable] = $originalEnvValue;
            } else {
                unset($_ENV[$variable]);
            }

            if ($hadServerValue) {
                $_SERVER[$variable] = $originalServerValue;
            } else {
                unset($_SERVER[$variable]);
            }
        }

        $mysqlOptions = $database['connections']['mysql']['options'];
        $mariaDbOptions = $database['connections']['mariadb']['options'];

        if (extension_loaded('pdo_mysql')) {
            $this->assertCount(1, $mysqlOptions);
            $this->assertSame($caPath, reset($mysqlOptions));

            if (class_exists(\Pdo\Mysql::class)) {
                $this->assertArrayHasKey(\Pdo\Mysql::ATTR_SSL_CA, $mysqlOptions);
            }

            $this->assertSame($mysqlOptions, $mariaDbOptions);
        } else {
            $this->assertSame([], $mysqlOptions);
            $this->assertSame([], $mariaDbOptions);
        }

        $this->assertSame([], $deprecations, 'Database configuration must not emit PHP deprecation warnings.');
    }
}
