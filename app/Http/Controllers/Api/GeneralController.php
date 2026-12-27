<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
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
}
