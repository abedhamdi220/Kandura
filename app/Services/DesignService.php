<?php

namespace App\\Services;

use App\\Models\\Customer;
use App\\Models\\Design;
use Illuminate\\Support\\Facades\\DB;

class DesignService
{
    public function __construct(protected DesignOptionService $service) {}

    /**
     * Return only the authenticated customer's designs. Public community designs use a separate endpoint.
     * Private designs belonging to other customers are never included.
     */
    public function getDesigns(array $filters, ?Customer $customer = null, bool $includeInactive = false)
    {
        $query = Design::query()
            ->with(['size', 'media', 'customer.profile', 'reviews'])
            ->withAvg('reviews', 'rating');

        if ($customer) {
            // Customer-facing resources expose only options that can still be
            // selected at checkout. Admin queries retain all attached options.
            $query->with([
                'options' => fn ($optionsQuery) => $optionsQuery
                    ->where('design_options.is_active', true)
                    ->with('media'),
            ]);
        } else {
            $query->with('options.media');
        }

        if ($customer) {
            $query->where('customer_id', $customer->id);
        } elseif (!$includeInactive) {
            $query->publiclyVisible();
        }

        return $query->filter($filters)
            ->latest()
            ->paginate($filters['per_page'] ?? 10);
    }

    public function getShowcaseDesigns(array $filters = [])
    {
        return Design::query()
            ->publiclyVisible()
            ->with([
                'size',
                'options' => fn ($query) => $query->where('design_options.is_active', true)->with('media'),
                'media',
                'customer.profile',
                'reviews',
            ])
            ->withAvg('reviews', 'rating')
            ->filter($filters)
            ->latest()
            ->paginate($filters['per_page'] ?? 12);
    }

    public function createDesign(array $data, $customerId, ?float $trustedBasePrice = null)
    {
        // Never accept a customer-controlled base price. Cloning may pass a price read from an existing server-side design.
        $basePrice = $trustedBasePrice ?? (float) config('shop.design_base_price', 150.00);

        return DB::transaction(function () use ($data, $customerId, $basePrice) {
            $design = Design::create([
                'customer_id' => $customerId,
                'size_id' => $data['size_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'total_price' => $basePrice,
                'is_active' => true,
                'is_public' => (bool) ($data['is_public'] ?? false),
                'measurements' => $data['measurements'] ?? null,
            ]);

            if (!empty($data['options'])) {
                $this->service->syncForDesign($design, $data['options']);
            }

            if (!empty($data['images'])) {
                store_media($design, $data['images'], 'uploads/designs');
            }

            return $design->load([
                'options.media',
                'media',
                'size',
                'customer.profile',
                'reviews',
            ]);
        });
    }

    public function updateDesign(array $data, Design $design)
    {
        return DB::transaction(function () use ($data, $design) {
            $attributes = [
                'name' => $data['name'] ?? $design->name,
                'description' => $data['description'] ?? $design->description,
                'is_active' => $data['is_active'] ?? $design->is_active,
                'is_public' => $data['is_public'] ?? $design->is_public,
            ];

            if (array_key_exists('size_id', $data)) {
                $attributes['size_id'] = $data['size_id'];
            }

            if (array_key_exists('measurements', $data)) {
                $attributes['measurements'] = $data['measurements'];
            }

            $design->update($attributes);

            if (array_key_exists('options', $data)) {
                $this->service->syncForDesign($design, $data['options'] ?? []);
            }

            if (array_key_exists('images', $data)) {
                if ($data['images'] === null) {
                    delete_media($design);
                } else {
                    update_media($design, $data['images'], 'uploads/designs', true);
                }
            }

            return $design->refresh()->load([
                'options.media',
                'media',
                'size',
                'customer.profile',
                'reviews',
            ]);
        });
    }

    public function deleteDesign(Design $design)
    {
        return DB::transaction(function () use ($design) {
            delete_media($design);

            return $design->delete();
        });
    }
}
