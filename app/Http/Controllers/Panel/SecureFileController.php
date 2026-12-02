<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SecureFileController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        abort_if(
            $path === ''
            || str_contains($path, '..')
            || str_contains($path, "\0")
            || str_starts_with($path, '/'),
            404
        );

        $blocked = [
            '.env',
            'employeeapp/',
            'backup-temp/',
            'logs/',
            'framework/',
            'livewire-tmp/',
        ];

        foreach ($blocked as $prefix) {
            abort_if(str_starts_with($path, $prefix), 404);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(in_array($extension, [
            'jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf',
            'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
        ], true), 404);

        $candidates = [
            Storage::disk('public')->path($path) => Storage::disk('public')->path(''),
            Storage::disk('local')->path($path) => Storage::disk('local')->path(''),
            storage_path('app/'.$path) => storage_path('app'),
        ];

        foreach ($candidates as $candidate => $root) {
            $realPath = realpath($candidate);
            $realRoot = realpath($root);

            if ($realPath === false || $realRoot === false || ! is_file($realPath)) {
                continue;
            }

            if (! str_starts_with($realPath, $realRoot.DIRECTORY_SEPARATOR)) {
                continue;
            }

            return response()->file($realPath, [
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404);
    }
}
