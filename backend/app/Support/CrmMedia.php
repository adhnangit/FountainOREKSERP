<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Quotation/template images. The web root is the repo root rather than
 * backend/public, so the storage symlink is never reachable over HTTP —
 * images are streamed through the /crm-media/{file} route instead (same
 * approach as branch logos). Stored names are random, so they're unguessable.
 */
class CrmMedia
{
    public const DIR = 'crm/images';

    public const FILE_PATTERN = '[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp|gif)';

    public const MIMES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif',
    ];

    public static function store(UploadedFile $file): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        return $file->storeAs(self::DIR, Str::random(40) . '.' . $ext, 'public');
    }

    /** Only paths inside our own image directory are ever accepted from the client. */
    public static function isValidPath(?string $path): bool
    {
        return $path !== null
            && preg_match('#^' . preg_quote(self::DIR, '#') . '/' . self::FILE_PATTERN . '$#', $path) === 1;
    }

    public static function url(?string $path): ?string
    {
        return self::isValidPath($path) ? url('/crm-media/' . basename($path)) : null;
    }

    public static function absolutePath(?string $path): ?string
    {
        if (!self::isValidPath($path) || !Storage::disk('public')->exists($path)) {
            return null;
        }
        return Storage::disk('public')->path($path);
    }

    /** Inline base64 for dompdf, which can't fetch the authenticated/streamed URL itself. */
    public static function dataUri(?string $path): ?string
    {
        $abs = self::absolutePath($path);
        if (!$abs) {
            return null;
        }
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        // dompdf has no webp decoder without extra extensions — skip rather than crash.
        if ($ext === 'webp' && !function_exists('imagecreatefromwebp')) {
            return null;
        }
        return 'data:' . (self::MIMES[$ext] ?? 'image/jpeg') . ';base64,' . base64_encode(file_get_contents($abs));
    }
}
