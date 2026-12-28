<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class PassportSigningKeyLoader
{
    /**
     * Load a stable, matching Passport RSA key pair.
     *
     * A complete and valid environment pair takes precedence. If either
     * configured key is missing, malformed, or does not match its partner,
     * the complete pair is loaded from encrypted persistent storage.
     */
    public function load(): void
    {
        $configuredPrivateKey = $this->normalizeKey(config('passport.private_key'));
        $configuredPublicKey = $this->normalizeKey(config('passport.public_key'));

        if ($this->isMatchingRsaKeyPair($configuredPrivateKey, $configuredPublicKey)) {
            config([
                'passport.private_key' => $configuredPrivateKey,
                'passport.public_key' => $configuredPublicKey,
            ]);

            return;
        }

        if (filled($configuredPrivateKey) || filled($configuredPublicKey)) {
            Log::warning('Configured Passport environment keys are incomplete or invalid; attempting persistent keys.', [
                'private_key_configured' => filled($configuredPrivateKey),
                'public_key_configured' => filled($configuredPublicKey),
            ]);
        }

        try {
            if (! Schema::hasTable('passport_signing_keys')) {
                throw new RuntimeException('Persistent Passport signing-key table is missing.');
            }

            $storedKeys = DB::table('passport_signing_keys')
                ->where('id', 1)
                ->first(['private_key', 'public_key']);

            if (! $storedKeys) {
                throw new RuntimeException('Persistent Passport signing-key record is missing.');
            }

            $privateKey = $this->normalizeKey(Crypt::decryptString($storedKeys->private_key));
            $publicKey = $this->normalizeKey(Crypt::decryptString($storedKeys->public_key));

            if (! $this->isMatchingRsaKeyPair($privateKey, $publicKey)) {
                throw new RuntimeException('The stored Passport RSA key pair is invalid or does not match.');
            }

            // Keep decrypted PEM values in memory only. Never write them to logs.
            config([
                'passport.private_key' => $privateKey,
                'passport.public_key' => $publicKey,
            ]);
        } catch (Throwable $exception) {
            // Do not silently keep malformed environment values or fall back
            // to an ephemeral filesystem key that may not exist in production.
            config([
                'passport.private_key' => null,
                'passport.public_key' => null,
            ]);

            Log::critical('Unable to load persistent Passport signing keys.', [
                'exception_class' => get_class($exception),
                'failure_reason' => $this->safeFailureReason($exception),
            ]);
        }
    }

    private function normalizeKey(?string $key): ?string
    {
        if ($key === null) {
            return null;
        }

        return str_replace('\\n', "\n", $key);
    }

    private function isMatchingRsaKeyPair(?string $privateKey, ?string $publicKey): bool
    {
        if (! filled($privateKey) || ! filled($publicKey)) {
            return false;
        }

        $privateKeyResource = @openssl_pkey_get_private($privateKey);
        $publicKeyResource = @openssl_pkey_get_public($publicKey);

        if ($privateKeyResource === false || $publicKeyResource === false) {
            return false;
        }

        $privateDetails = openssl_pkey_get_details($privateKeyResource);
        $publicDetails = openssl_pkey_get_details($publicKeyResource);

        if (
            ! is_array($privateDetails)
            || ! is_array($publicDetails)
            || ($privateDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($publicDetails['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || ($privateDetails['bits'] ?? 0) < 2048
            || ! isset($privateDetails['key'], $publicDetails['key'])
        ) {
            return false;
        }

        return hash_equals(trim($privateDetails['key']), trim($publicDetails['key']));
    }

    private function safeFailureReason(Throwable $exception): string
    {
        return match (true) {
            $exception instanceof DecryptException => 'stored_keys_decryption_failed_check_APP_KEY',
            $exception instanceof RuntimeException => 'persistent_keys_missing_or_invalid',
            default => 'persistent_key_storage_or_crypto_failure',
        };
    }
}
