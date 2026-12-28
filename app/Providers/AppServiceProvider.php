<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Invoice;
use App\Models\Customer;
use App\Observers\OrderObserver;
use App\Observers\InvoiceObserver;
use App\Observers\CustomerObserver;
use App\Services\PassportSigningKeyLoader;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\ResourceServer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Order::observe(OrderObserver::class);
        Invoice::observe(InvoiceObserver::class);
        Customer::observe(CustomerObserver::class);

        // EthioDeploy rebuilds the application container and does not persist
        // /app/storage. Load the stable, encrypted Passport key pair from the
        // database immediately before Passport constructs either OAuth server.
        $loadPassportKeys = function (): void {
            $this->app->make(PassportSigningKeyLoader::class)->load();
        };

        $this->app->beforeResolving(AuthorizationServer::class, $loadPassportKeys);
        $this->app->beforeResolving(ResourceServer::class, $loadPassportKeys);

        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
                return true;
            }
        });
    }
}
