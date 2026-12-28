<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class StorefrontMasterDataSeeder extends Seeder
{
    /**
     * Seed the reference data required by the customer storefront.
     *
     * Each called seeder uses firstOrCreate so this class can be run more
     * than once without duplicating countries, cities, sizes, or options.
     */
    public function run(): void
    {
        $this->call([
            CountrySeeder::class,
            CitySeeders::class,
            SizeSeeder::class,
            DesignOptionSeeder::class,
        ]);
    }
}
