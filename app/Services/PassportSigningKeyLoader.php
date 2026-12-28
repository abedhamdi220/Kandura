<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class PassportSigningKeyLoader
{
    /**
     * Load the stable Passport signing keys from encrypted persistent storage.
     *
     * Explicitly configured environment keys take precedence. When either key
     * is missing, the complete matching pair is loaded from the database.
     */
    public function load(): void
    {
        $configuredPrivateKey = config('passport.private_key');
        $configuredPublicKey = config('passport.public_key');

        if (filled($configuredPrivateKey) && filled($configuredPublicKey)) {
            return;
        }

        try {
            if (! Schema::hasTable('passport_signing_keys')) {
                return;
            }

            $storedKeys = DB::table('passport_signing_keys')
                ->where('id', 1)
                ->first(['private_key', 'public_key']);

            if (! $storedKeys) {
                return;
            }

            $privateKey = Crypt::decryptString($storedKeys->private_key);
            $publicKey = Crypt::decryptString($storedKeys->public_key);

            $privateKeyResource = @openssl_pkey_get_private($privateKey);
            $publicKeyResource = @openssl_pkey_get_public($publicKey);

            if ($privateKeyResource === false || $publicKeyResource === false) {
                throw new RuntimeException('The stored Passport signing key pair is not valid PEM.');
            }

            $privateDetails = openssl_pkey_get_details($privateKeyResource);
            $publicDetails = openssl_pkey_get_details($publicKeyResource);

            if (
                ! is_array($privateDetails)
                || ! is_array($publicDetails)
                || ! isset($privateDetails['key'], $publicDetails['key'])
                || ! hash_equals(trim($privateDetails['key']), trim($publicDetails['key']))
            ) {
                throw new RuntimeException('The stored Passport public and private keys do not match.');
            }

            // PassportServiceProvider handles escaped newlines itself. These
            // values are PEM strings decrypted only in application memory.
            config([
                'passport.private_key' => $privateKey,
                'passport.public_key' => $publicKey,
            ]);
        } catch (Throwable $exception) {
            // Never log key material or encrypted database values.
            Log::critical('Unable to load persistent Passport signing keys.', [
                'exception_class' => get_class($exception),
            ]);
        }
    }
}
