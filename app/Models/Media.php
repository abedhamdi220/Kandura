<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    protected $fillable = [
        'file_name',
        'file_path',
        'mime_type',
        'file_type',
        'file_size',
        'disk',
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

    protected function fileUrl(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->file_path
                ? Storage::disk($this->storageDisk())->url($this->file_path)
                : null
        );
    }

    public function getUrl(string $conversion = ''): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        $disk = Storage::disk($this->storageDisk());

        if ($conversion !== 'thumb') {
            return $disk->url($this->file_path);
        }

        $pathInfo = pathinfo($this->file_path);
        $filename = $pathInfo['filename'] ?? null;
        $extension = $pathInfo['extension'] ?? '';
        $dirname = $pathInfo['dirname'] ?? '';

        if (!$filename) {
            return $this->file_url;
        }

        $thumbPath = ($dirname !== '.' ? $dirname . '/' : '')
            . $filename
            . '_thumb'
            . ($extension ? '.' . $extension : '');

        return $disk->exists($thumbPath)
            ? $disk->url($thumbPath)
            : $this->file_url;
    }
}
