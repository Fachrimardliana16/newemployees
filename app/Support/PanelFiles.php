<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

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

    /**
     * Store an uploaded file, converting raster images (JPEG/PNG/WebP/GIF)
     * into resized WebP images (with EXIF auto-rotation & metadata stripping).
     * Non-image files (e.g., PDF, DOCX, XLSX) are stored as-is.
     */
    public static function storeOptimized(
        UploadedFile $file,
        string $directory,
        string $disk = 'local',
        int $maxWidth = 1600,
        int $quality = 80,
    ): string {
        $directory = trim(str_replace('\\', '/', $directory), '/');

        if (! function_exists('imagewebp')) {
            return $file->store($directory, $disk);
        }

        $realPath = $file->getRealPath();

        if (! is_string($realPath) || $realPath === '' || ! is_file($realPath)) {
            return $file->store($directory, $disk);
        }

        $imageInfo = @getimagesize($realPath);

        if (! is_array($imageInfo) || empty($imageInfo[2])) {
            return $file->store($directory, $disk);
        }

        $imageType = (int) $imageInfo[2];

        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            return $file->store($directory, $disk);
        }

        $source = match ($imageType) {
            IMAGETYPE_JPEG => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
            IMAGETYPE_PNG => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
            IMAGETYPE_GIF => function_exists('imagecreatefromgif') ? @imagecreatefromgif($realPath) : false,
            default => false,
        };

        if (! $source) {
            return $file->store($directory, $disk);
        }

        try {
            if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $exif = @exif_read_data($realPath);
                $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

                $rotated = match ($orientation) {
                    3 => @imagerotate($source, 180, 0),
                    6 => @imagerotate($source, -90, 0),
                    8 => @imagerotate($source, 90, 0),
                    default => false,
                };

                if ($rotated) {
                    $source = $rotated;
                }
            }

            if (! imageistruecolor($source)) {
                imagepalettetotruecolor($source);
            }

            imagealphablending($source, false);
            imagesavealpha($source, true);

            $width = imagesx($source);
            $height = imagesy($source);
            $target = $source;

            if ($maxWidth > 0 && max($width, $height) > $maxWidth) {
                $scale = $maxWidth / max($width, $height);
                $newWidth = max(1, (int) round($width * $scale));
                $newHeight = max(1, (int) round($height * $scale));

                $resized = imagecreatetruecolor($newWidth, $newHeight);

                if ($resized) {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
                    imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
                    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                    $target = $resized;
                }
            }

            $clampedQuality = max(1, min(100, $quality));

            ob_start();
            $encoded = imagewebp($target, null, $clampedQuality);
            $bytes = ob_get_clean();

            $source = null;
            $target = null;

            if (! $encoded || ! is_string($bytes) || $bytes === '') {
                return $file->store($directory, $disk);
            }

            $path = ($directory !== '' ? $directory.'/' : '').Str::random(40).'.webp';

            if (! Storage::disk($disk)->put($path, $bytes)) {
                return $file->store($directory, $disk);
            }

            return $path;
        } catch (\Throwable) {
            $source = null;
            $target = null;

            return $file->store($directory, $disk);
        }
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
