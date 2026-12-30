<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

if (! function_exists('resolve_media_disk')) {
    function resolve_media_disk(?string $disk = null): string
    {
        $resolvedDisk = trim((string) ($disk ?? config('filesystems.media_disk', 'public')));

        return $resolvedDisk !== '' ? $resolvedDisk : 'public';
    }
}

if (! function_exists('store_media')) {
    function store_media(Model $model, $files, string $folder = 'uploads', ?string $disk = null)
    {
        if (empty($files) || ! method_exists($model, 'media')) {
            return null;
        }

        $disk = resolve_media_disk($disk);

        if (is_array($files)) {
            $savedMedia = [];

            try {
                foreach ($files as $file) {
                    $media = store_media($model, $file, $folder, $disk);

                    if ($media) {
                        $savedMedia[] = $media;
                    }
                }
            } catch (\Throwable $exception) {
                foreach ($savedMedia as $media) {
                    Storage::disk($media->storageDisk())->delete($media->file_path);
                    $media->delete();
                }

                throw $exception;
            }

            return $savedMedia;
        }

        if (!$files instanceof UploadedFile || !$files->isValid()) {
            return null;
        }

        $path = $files->store($folder, $disk);

        if (!is_string($path) || $path === '') {
            throw new \RuntimeException("Unable to store uploaded media on disk [{$disk}].");
        }

        $mimeType = $files->getMimeType();

        try {
            return $model->media()->create([
                'file_name' => $files->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $mimeType,
                'file_type' => is_string($mimeType) && str_contains($mimeType, '/')
                    ? explode('/', $mimeType, 2)[0]
                    : null,
                'file_size' => $files->getSize() ?: null,
                'disk' => $disk,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }
    }
}

if (! function_exists('delete_media')) {
    /**
     * Delete media using the disk recorded on each row.
     * Legacy rows without a disk value are kept on public for compatibility.
     */
    function delete_media(Model $model, ?string $legacyDisk = 'public'): void
    {
        if (! method_exists($model, 'media')) {
            return;
        }

        foreach ($model->media()->get() as $media) {
            $disk = resolve_media_disk($media->disk ?: $legacyDisk ?: 'public');

            Storage::disk($disk)->delete($media->file_path);
            $media->delete();
        }
    }
}

if (! function_exists('update_media')) {
    function update_media(
        Model $model,
        $files,
        string $folder = 'uploads',
        bool $replace = true,
        ?string $disk = null
    ) {
        $disk = resolve_media_disk($disk);

        if (!$replace) {
            return store_media($model, $files, $folder, $disk);
        }

        if (empty($files)) {
            delete_media($model);

            return null;
        }

        // Save new objects first; keep the previous image if storage fails.
        $previousMedia = $model->media()->get();
        $newMedia = store_media($model, $files, $folder, $disk);

        if (!$newMedia) {
            return null;
        }

        foreach ($previousMedia as $media) {
            Storage::disk($media->storageDisk())->delete($media->file_path);
            $media->delete();
        }

        $model->unsetRelation('media');

        return $newMedia;
    }
}
