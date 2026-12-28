<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use phpseclib3\Crypt\RSA;

return new class extends Migration
{
    /**
     * Create the persistent Passport key store and generate its key pair once.
     *
     * The private key is encrypted with APP_KEY before it is written to the
     * database. This avoids relying on the ephemeral application filesystem.
     */
    public function up(): void
    {
        if (! Schema::hasTable('passport_signing_keys')) {
            Schema::create('passport_signing_keys', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->longText('private_key');
                $table->longText('public_key');
                $table->timestamps();
            });
        }

        if (DB::table('passport_signing_keys')->where('id', 1)->exists()) {
            return;
        }

        $privateKey = RSA::createKey(4096);
        $publicKey = $privateKey->getPublicKey();

        DB::table('passport_signing_keys')->insert([
            'id' => 1,
            'private_key' => Crypt::encryptString((string) $privateKey),
            'public_key' => Crypt::encryptString((string) $publicKey),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Intentionally retain signing keys during rollback.
     *
     * Removing or replacing these keys after access tokens have been issued
     * would invalidate existing Passport tokens. The up() method is
     * idempotent and safely reuses the existing table and key pair.
     */
    public function down(): void
    {
        //
    }
};
