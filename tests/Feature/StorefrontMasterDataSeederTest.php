<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\DesignOption;
use App\Models\Size;
use Database\Seeders\StorefrontMasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontMasterDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_master_data_seeder_is_safe_to_run_more_than_once(): void
    {
        $this->seed(StorefrontMasterDataSeeder::class);

        $firstCounts = [
            'countries' => Country::query()->count(),
            'cities' => City::query()->count(),
            'sizes' => Size::query()->count(),
            'design_options' => DesignOption::query()->count(),
        ];

        $this->seed(StorefrontMasterDataSeeder::class);

        $secondCounts = [
            'countries' => Country::query()->count(),
            'cities' => City::query()->count(),
            'sizes' => Size::query()->count(),
            'design_options' => DesignOption::query()->count(),
        ];

        $this->assertSame($firstCounts, $secondCounts);
        $this->assertSame(9, $firstCounts['cities']);
        $this->assertSame(6, $firstCounts['sizes']);
        $this->assertGreaterThan(0, $firstCounts['design_options']);
        $this->assertDatabaseHas('countries', ['code' => 'AE']);
        $this->assertDatabaseHas('sizes', ['code' => 'XL']);
    }
}
