<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\DesignOptionResource;
use App\Models\DesignOption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignOptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'type' => ['sometimes', 'nullable', 'string'],
        ]);

        $options = DesignOption::query()
            ->where('is_active', true)
            ->with('media')
            ->filter($filters)
            ->orderBy('type')
            ->orderBy('id')
            ->get();

        return api_success(DesignOptionResource::collection($options));
    }
}
