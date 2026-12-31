<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Design;
use Illuminate\Support\Facades\DB;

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
            ->orderBy('sort_order')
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
            ->orderBy('sort_order')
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
                [$mediaDisk, $visibility] = $this->customerDesignMediaStorage();
                store_media($design, $data['images'], 'uploads/designs', $mediaDisk, $visibility);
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
                    [$mediaDisk, $visibility] = $this->customerDesignMediaStorage();

                    // Once a design has private media, keep replacements on
                    // that same disk even if the rollout flag is later disabled.
                    if ($visibility === 'public') {
                        $existingPrivateMedia = $design->media()
                            ->where('visibility', 'private')
                            ->first();

                        if ($existingPrivateMedia) {
                            $mediaDisk = $existingPrivateMedia->storageDisk();
                            $visibility = 'private';
                        }
                    }

                    update_media(
                        $design,
                        $data['images'],
                        'uploads/designs',
                        true,
                        $mediaDisk,
                        $visibility
                    );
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

    /**
     * Private design media is opt-in until a separate persistent private
     * object store is configured. In production, reject ephemeral/local disks
     * rather than silently placing private uploads on redeployable storage.
     *
     * @return array{0: ?string, 1: string}
     */
    private function customerDesignMediaStorage(): array
    {
        if (! config('filesystems.private_design_media_enabled', false)) {
            return [null, 'public'];
        }

        $disk = (string) config('filesystems.private_media_disk', 'private');

        if (app()->environment('production')) {
            $diskConfig = config("filesystems.disks.{$disk}", []);
            $publicMediaDisk = (string) config('filesystems.media_disk', 'public');
            $publicDiskConfig = config("filesystems.disks.{$publicMediaDisk}", []);
            $privateBucket = $diskConfig['bucket'] ?? null;
            $publicBuckets = array_values(array_unique(array_filter([
                $publicDiskConfig['bucket'] ?? null,
                config('filesystems.disks.s3.bucket'),
            ], fn ($bucket): bool => is_string($bucket) && trim($bucket) !== '')));

            $isDedicatedPrivateS3Disk = ($diskConfig['driver'] ?? null) === 's3'
                && ($diskConfig['visibility'] ?? null) === 'private'
                && is_string($privateBucket)
                && trim($privateBucket) !== ''
                && $disk !== $publicMediaDisk
                && ! in_array($privateBucket, $publicBuckets, true);

            if (! $isDedicatedPrivateS3Disk) {
                throw new \RuntimeException(
                    'Private customer design media requires a dedicated S3 disk with private visibility and a separate bucket.'
                );
            }
        }

        return [$disk, 'private'];
    }

    public function deleteDesign(Design $design)
    {
        return DB::transaction(function () use ($design) {
            delete_media($design);

            return $design->delete();
        });
    }
}
