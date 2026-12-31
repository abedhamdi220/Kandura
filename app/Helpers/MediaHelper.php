<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

if (! function_exists('resolve_media_disk')) {
    function resolve_media_disk(?string $disk = null): string
    {
        $resolvedDisk = trim((string) ($disk ?? config('filesystems.media_disk', 'public')));

        return $resolvedDisk !== '' ? $resolvedDisk : 'public';
    }
}

if (! function_exists('resolve_media_visibility')) {
    function resolve_media_visibility(?string $visibility = null): string
    {
        $visibility = strtolower(trim((string) ($visibility ?? 'public')));

        if (! in_array($visibility, ['public', 'private'], true)) {
            throw new \InvalidArgumentException('Media visibility must be either public or private.');
        }

        return $visibility;
    }
}

if (! function_exists('assert_private_media_disk')) {
    function assert_private_media_disk(string $disk): void
    {
        $diskVisibility = config("filesystems.disks.{$disk}.visibility");

        if ($diskVisibility !== 'private') {
            throw new \InvalidArgumentException(
                'Private media must be stored on a disk configured with private visibility.'
            );
        }
    }
}

if (! function_exists('resolve_showcase_media_storage')) {
    /**
     * Resolve the disk and visibility used for Super Admin showcase designs
     * and design-option artwork. Private mode must never fall back to a
     * public/local disk in production.
     *
     * @return array{0: string, 1: string}
     */
    function resolve_showcase_media_storage(): array
    {
        $disk = resolve_media_disk((string) config(
            'filesystems.showcase_media_disk',
            config('filesystems.media_disk', 'public')
        ));
        $visibility = resolve_media_visibility(
            (string) config('filesystems.showcase_media_visibility', 'public')
        );

        if ($visibility !== 'private') {
            return [$disk, $visibility];
        }

        assert_private_media_disk($disk);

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
                throw new RuntimeException(
                    'Private showcase media requires a dedicated S3 disk with private visibility and a separate bucket.'
                );
            }
        }

        return [$disk, $visibility];
    }
}

if (! function_exists('remove_media_object')) {
    /**
     * Best-effort object cleanup that must not mask a database exception.
     */
    function remove_media_object(string $disk, string $path): void
    {
        try {
            if (! Storage::disk($disk)->delete($path)) {
                Log::warning('Unable to delete a media object.', [
                    'disk' => $disk,
                    'path' => $path,
                ]);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}

if (! function_exists('store_media')) {
    /**
     * Store uploaded objects before writing their metadata. If the caller's
     * transaction later rolls back, remove the objects through its rollback
     * callback. Do not start a nested transaction here: Laravel associates
     * rollback callbacks with the current transaction level.
     */
    function store_media(Model $model, $files, string $folder = 'uploads', ?string $disk = null, ?string $visibility = null)
    {
        if (empty($files) || ! method_exists($model, 'media')) {
            return null;
        }

        $isMultiple = is_array($files);
        $uploads = $isMultiple ? array_values($files) : [$files];
        $uploads = array_values(array_filter(
            $uploads,
            fn ($file): bool => $file instanceof UploadedFile && $file->isValid()
        ));

        if ($uploads === []) {
            return $isMultiple ? [] : null;
        }

        $disk = resolve_media_disk($disk);
        $visibility = resolve_media_visibility($visibility);

        if ($visibility === 'private') {
            assert_private_media_disk($disk);
        }

        $savedMedia = [];
        $storedObjects = [];

        try {
            foreach ($uploads as $file) {
                $path = $file->store($folder, $disk);

                if (! is_string($path) || $path === '') {
                    throw new \RuntimeException("Unable to store uploaded media on disk [{$disk}].");
                }

                $storedObjects[] = [
                    'disk' => $disk,
                    'path' => $path,
                ];

                DB::afterRollBack(static function () use ($disk, $path): void {
                    remove_media_object($disk, $path);
                });

                $mimeType = $file->getMimeType();

                $savedMedia[] = $model->media()->create([
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $mimeType,
                    'file_type' => is_string($mimeType) && str_contains($mimeType, '/')
                        ? explode('/', $mimeType, 2)[0]
                        : null,
                    'file_size' => $file->getSize() ?: null,
                    'disk' => $disk,
                    'visibility' => $visibility,
                ]);
            }
        } catch (\Throwable $exception) {
            foreach ($savedMedia as $media) {
                try {
                    $media->delete();
                } catch (\Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            foreach ($storedObjects as $object) {
                remove_media_object($object['disk'], $object['path']);
            }

            throw $exception;
        }

        return $isMultiple ? $savedMedia : $savedMedia[0];
    }
}

if (! function_exists('delete_media_records')) {
    /**
     * Delete metadata transactionally and remove the backing objects only
     * after the outermost database transaction has committed.
     */
    function delete_media_records($mediaItems): void
    {
        $mediaItems = collect($mediaItems)->filter()->values();

        if ($mediaItems->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($mediaItems): void {
            $objects = $mediaItems
                ->filter(fn ($media): bool => is_string($media->file_path) && $media->file_path !== '')
                ->map(fn ($media): array => [
                    'disk' => $media->storageDisk(),
                    'path' => $media->file_path,
                ])
                ->values()
                ->all();

            foreach ($mediaItems as $media) {
                $media->delete();
            }

            if ($objects !== []) {
                DB::afterCommit(static function () use ($objects): void {
                    foreach ($objects as $object) {
                        remove_media_object($object['disk'], $object['path']);
                    }
                });
            }
        });
    }
}

if (! function_exists('delete_media')) {
    /**
     * Delete media metadata now and the corresponding objects after commit.
     * Legacy rows without a disk value continue to use the public disk.
     */
    function delete_media(Model $model, ?string $legacyDisk = 'public'): void
    {
        if (! method_exists($model, 'media')) {
            return;
        }

        $mediaItems = $model->media()->get();

        if ($legacyDisk !== 'public') {
            // Preserve the legacy argument for callers that explicitly pass
            // a disk, while recorded disk values remain authoritative.
            $mediaItems->each(function ($media) use ($legacyDisk): void {
                if (! is_string($media->disk) || $media->disk === '') {
                    $media->setAttribute('disk', $legacyDisk);
                }
            });
        }

        delete_media_records($mediaItems);
    }
}

if (! function_exists('update_media')) {
    function update_media(
        Model $model,
        $files,
        string $folder = 'uploads',
        bool $replace = true,
        ?string $disk = null,
        ?string $visibility = null
    ) {
        if (! $replace) {
            return store_media($model, $files, $folder, $disk, $visibility);
        }

        if (empty($files)) {
            delete_media($model);

            return null;
        }

        // Keep this method in the caller's transaction so new-file rollback
        // cleanup and old-file after-commit cleanup share the same boundary.
        $previousMedia = $model->media()->get();
        $newMedia = store_media($model, $files, $folder, $disk, $visibility);

        if (! $newMedia) {
            return null;
        }

        delete_media_records($previousMedia);
        $model->unsetRelation('media');

        return $newMedia;
    }
}
