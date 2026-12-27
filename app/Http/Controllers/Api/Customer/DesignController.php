<?php

namespace App\Http\Controllers\Api\Customer;

use App\Events\DesignCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Design\FilterDesignRequest;
use App\Http\Requests\Design\ClonePublicDesignRequest;
use App\Http\Requests\Design\StoreDesignRequest;
use App\Http\Requests\Design\UpdateDesignRequest;
use App\Http\Resources\DesignResource;
use App\Services\DesignService;
use App\Models\Design;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class DesignController extends Controller
{
    use AuthorizesRequests;
    public function __construct(protected DesignService $service) {}

    public function index(FilterDesignRequest $request)
    {
        $filters = $request->validated();
        try {
            $user = Auth::guard('customer')->user();
            $designs = $this->service->getDesigns($filters, $user);
            return api_paginate(DesignResource::collection($designs));
        } catch (\Throwable $e) {
            return api_exception_response($e);
        }
    }

    public function store(StoreDesignRequest $request)
    {
        $val = $request->validated();
        if ($request->hasFile('images')) {
            $val['images'] = $request->file('images');
        }

        $customerId = Auth::guard('customer')->id();
        try {
            $design = $this->service->createDesign($val, $customerId);

            event(new DesignCreated($design));

            return api_success(data: new DesignResource($design), code: 201);
        } catch (\Throwable $e) {
            return api_exception_response($e);
        }
    }

    public function show(Design $design)
    {
        $this->authorize('view', $design);

        $design->load([
            'size',
            'options' => fn ($query) => $query->where('design_options.is_active', true)->with('media'),
            'customer.profile',
            'media',
            'reviews',
        ]);
        return api_success(new DesignResource($design));
    }

    public function update(UpdateDesignRequest $request, Design $design)
    {
        $this->authorize('update', $design);
        $val = $request->validated();

        if ($request->hasFile('images')) {
            $val['images'] = $request->file('images');
        } elseif (isset($val['images']) && is_null($val['images'])) {
            $val['images'] = null;
        } else {
            if (!array_key_exists('images', $val)) {
                unset($val['images']);
            }
        }

        try {
            $updateDesign = $this->service->updateDesign($val, $design);
            return api_success(new DesignResource($updateDesign));
        } catch (\Throwable $e) {
            return api_exception_response($e);
        }
    }


    public function showcase(FilterDesignRequest $request)
    {
        $designs = $this->service->getShowcaseDesigns($request->validated());

        return api_paginate(DesignResource::collection($designs));
    }

    public function clonePublic(ClonePublicDesignRequest $request, Design $design)
    {
        abort_unless($design->is_active && $design->is_public, 404);
        $this->authorize('view', $design);

        $validated = $request->validated();
        $locales = config('app.supported_locales', ['ar', 'en']);
        $options = $design->options()
            ->where('design_options.is_active', true)
            ->pluck('design_options.id')
            ->all();

        $clone = $this->service->createDesign([
            'name' => array_fill_keys($locales, $validated['name']),
            'description' => $design->getTranslations('description') ?: null,
            'size_id' => $validated['size_id'],
            'measurements' => null,
            'total_price' => (float) $design->total_price,
            'is_public' => false,
            'options' => $options,
        ], Auth::guard('customer')->id());

        event(new DesignCreated($clone));

        return api_success(
            new DesignResource($clone),
            __('messages.design_created'),
            201
        );
    }

    public function destroy(Design $design)
    {
        $this->authorize('delete', $design);
        try {
            $this->service->deleteDesign($design);
            return api_success(null, __('messages.design_deleted'));
        } catch (\Throwable $e) {
            return api_exception_response($e);
        }
    }
}
