<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Size;
use Illuminate\Http\JsonResponse;

class GeneralController extends Controller
{
    public function cities(): JsonResponse
    {
        $cities = City::query()
            ->with('country')
            ->orderBy('id')
            ->get()
            ->map(fn (City $city) => [
                'id' => $city->id,
                'name' => $city->getTranslations('name'),
                'country_id' => $city->country_id,
                'country' => $city->country?->getTranslations('name'),
            ]);

        return api_success($cities);
    }


    public function checkoutConfig(): JsonResponse
    {
        return api_success([
            'shipping_cost' => (float) config('shop.shipping_cost', 20.00),
            'tax_rate' => (float) config('shop.tax_rate', 0.15),
            'design_base_price' => (float) config('shop.design_base_price', 150.00),
            'currency' => strtoupper((string) config('shop.currency', 'AED')),
        ]);
    }

    public function sizes(): JsonResponse
    {
        $sizes = Size::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Size $size) => [
                'id' => $size->id,
                'code' => $size->code,
                'name' => $size->getTranslations('name'),
            ]);

        return api_success($sizes);
    }
}
