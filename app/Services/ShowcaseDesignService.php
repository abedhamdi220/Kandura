<?php

namespace App\\Services;

use App\\Models\\Design;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Arr;

class ShowcaseDesignService
{
    public function __construct(protected ShowcaseCatalogOwner $owner)
    {
    }

    public function create(array $data, int $adminId): Design
    {
        return DB::transaction(function () use ($data, $adminId): Design {
            $design = Design::query()->create([
                'customer_id' => $this->owner->getOrCreate()->id,
                'size_id' => $data['size_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'total_price' => $data['total_price'],
                'is_active' => (bool) ($data['is_active'] ?? false),
                'is_public' => (bool) ($data['is_public'] ?? false),
                'measurements' => $data['measurements'] ?? null,
                'slug' => $data['slug'],
                'sku' => $data['sku'],
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'eyebrow' => $data['eyebrow'] ?? null,
                'collection' => $data['collection'] ?? null,
                'badge' => $data['badge'] ?? null,
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'created_by_admin_id' => $adminId,
            ]);

            $design->options()->sync($data['options'] ?? []);

            if (! empty($data['images'])) {
                store_media($design, $data['images'], 'showcase/designs');
            }

            return $design->load(['customer.profile', 'size', 'options.media', 'media']);
        });
    }

    public function update(Design $design, array $data, int $adminId): Design
    {
        return DB::transaction(function () use ($design, $data, $adminId): Design {
            $attributes = Arr::except($data, ['options', 'images']);
            $attributes['created_by_admin_id'] = $adminId;
            $design->update($attributes);

            if (array_key_exists('options', $data)) {
                $design->options()->sync($data['options'] ?? []);
            }

            if (! empty($data['images'])) {
                update_media($design, $data['images'], 'showcase/designs', true);
            }

            return $design->refresh()->load(['customer.profile', 'size', 'options.media', 'media']);
        });
    }
}
