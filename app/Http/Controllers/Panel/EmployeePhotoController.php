<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Support\EmployeeResolver;
use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeePhotoController extends Controller
{
    public function __invoke(Employee $employee): StreamedResponse
    {
        $user = Auth::user();

        $allowed = PanelContext::allows($user, 'view_any_employee', 'view_employee')
            || EmployeeResolver::for($user)?->id === $employee->id;

        abort_unless($allowed, 404);

        $path = trim((string) $employee->image);
        abort_if($path === '' || str_contains($path, '..') || str_contains($path, "\0"), 404);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, null, [
                    'Cache-Control' => 'private, max-age=300',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }
}
