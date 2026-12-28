<?php

use Illuminate\Database\Migrations\Migration;
use Laravel\Passport\ClientRepository;
use RuntimeException;

return new class extends Migration
{
    /**
     * Ensure Passport has a personal access grant client for customer tokens.
     *
     * Passport 13 stores personal-access clients in oauth_clients using the
     * personal_access grant type. It does not use the legacy
     * oauth_personal_access_clients table.
     */
    public function up(): void
    {
        $clients = app(ClientRepository::class);

        try {
            $clients->personalAccessClient('customers');

            return;
        } catch (RuntimeException) {
            $clients->createPersonalAccessGrantClient(
                'Kandura Customer Personal Access Client',
                'customers'
            );
        }
    }

    /**
     * Keep the client in place: issued tokens depend on its identity.
     */
    public function down(): void
    {
        //
    }
};
