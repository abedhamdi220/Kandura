<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Media extends Model
{
    public const VISIBILITY_PUBLIC = 'public';

    public const VISIBILITY_PRIVATE = 'private';

    protected $fillable = [
        'file_name',
        'file_path',
        'mime_type',
        'file_type',
        'file_size',
        'disk',
        'visibility',
    ];

    protected $appends = ['file_url'];

    public function mediable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Older media rows do not have a disk value and were stored on public.
     * Keep that fallback stable even after MEDIA_DISK is changed to S3.
     */
    public function storageDisk(): string
    {
        return is_string($this->disk) && $this->disk !== ''
            ? $this->disk
            : 'public';
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    protected function fileUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getUrl()
        );
    }

    /**
     * Private media URLs are short-lived application URLs. The object-store
     * URL itself is never serialized for private records.
     */
    public function getUrl(string $conversion = ''): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        $disk = Storage::disk($this->storageDisk());
        $path = $this->file_path;
        $useThumbnail = false;

        if ($conversion === 'thumb') {
            $thumbnailPath = $this->thumbnailPath();

            if ($thumbnailPath && $disk->exists($thumbnailPath)) {
                $path = $thumbnailPath;
                $useThumbnail = true;
            }
        }

        if ($this->isPrivate()) {
            $parameters = ['media' => $this->getKey()];

            if ($useThumbnail) {
                $parameters['conversion'] = 'thumb';
            }

            $ttlMinutes = max(1, (int) config('filesystems.private_media_url_ttl', 10));

            return URL::temporarySignedRoute(
                'media.download',
                now()->addMinutes($ttlMinutes),
                $parameters
            );
        }

        return $disk->url($path);
    }

    public function thumbnailPath(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        $pathInfo = pathinfo($this->file_path);
        $filename = $pathInfo['filename'] ?? null;
        $extension = $pathInfo['extension'] ?? '';
        $dirname = $pathInfo['dirname'] ?? '';

        if (! $filename) {
            return null;
        }

        return ($dirname !== '.' ? $dirname . '/' : '')
            . $filename
            . '_thumb'
            . ($extension ? '.' . $extension : '');
    }
}
