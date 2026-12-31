<?php
namespace App\Services;

use App\Models\Design;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ShowcaseDesignService
{
    public function __construct(protected ShowcaseCatalogOwner $owner) {}

    public function create(array $data, int $adminId): Design
    {
        return DB::transaction(function () use ($data, $adminId) {
            $design = Design::query()->create([
                'customer_id' => $this->owner->getOrCreate()->id,
                'size_id' => $data['size_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'],
                'total_price' => $data['total_price'],
                'is_active' => (bool) ($data['is_active'] ?? false),
                'is_public' => (bool) ($data['is_public'] ?? false),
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
                [$disk, $visibility] = resolve_showcase_media_storage();
                store_media($design, $data['images'], 'showcase/designs', $disk, $visibility);
            }

            return $design->load(['customer.profile', 'size', 'options.media', 'media']);
        });
    }

    public function update(Design $design, array $data, int $adminId): Design
    {
        return DB::transaction(function () use ($design, $data, $adminId) {
            $attributes = Arr::except($data, ['options', 'images']);
            $attributes['created_by_admin_id'] = $adminId;
            $design->update($attributes);

            if (array_key_exists('options', $data)) {
                $design->options()->sync($data['options'] ?? []);
            }
            if (! empty($data['images'])) {
                [$disk, $visibility] = resolve_showcase_media_storage();
                update_media($design, $data['images'], 'showcase/designs', true, $disk, $visibility);
            }

            return $design->refresh()->load(['customer.profile', 'size', 'options.media', 'media']);
        });
    }
}
