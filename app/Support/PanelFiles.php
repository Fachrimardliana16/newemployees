<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PanelFiles
{
    public static function url(?string $path): string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return '#';
        }

        return URL::temporarySignedRoute(
            'image-view',
            now()->addMinutes(120),
            ['path' => ltrim(str_replace('\\', '/', $path), '/')],
        );
    }

    public static function delete(?string $path): void
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return;
        }

        foreach (['public', 'local'] as $disk) {
            Storage::disk($disk)->delete($path);
        }
    }
}
