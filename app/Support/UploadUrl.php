<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class UploadUrl
{
    /** Public file link; the local disk follows the address the site is opened on, other disks use their own URL. */
    public static function publicFile(string $path): string
    {
        $disk = config('filesystems.uploads_public');

        return config("filesystems.disks.$disk.driver") === 'local'
            ? asset('storage/'.ltrim($path, '/'))
            : Storage::disk($disk)->url($path);
    }
}
