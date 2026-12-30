<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateMediaController extends Controller
{
    /**
     * Stream a private object only when the request carries a valid,
     * short-lived Laravel signed URL generated for this media record.
     */
    public function download(Request $request, Media $media): StreamedResponse
    {
        abort_unless($media->visibility === 'private', 404);

        $disk = Storage::disk($media->storageDisk());
        $path = $media->file_path;

        if ($request->query('conversion') === 'thumb') {
            $thumbnailPath = $media->thumbnailPath();

            if ($thumbnailPath && $disk->exists($thumbnailPath)) {
                $path = $thumbnailPath;
            }
        }

        abort_unless(is_string($path) && $path !== '' && $disk->exists($path), 404);

        $headers = [
            'Content-Type' => $disk->mimeType($path) ?: $media->mime_type ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ];

        return $disk->response(
            $path,
            basename($media->file_name ?: $path),
            $headers,
            'inline'
        );
    }
}
