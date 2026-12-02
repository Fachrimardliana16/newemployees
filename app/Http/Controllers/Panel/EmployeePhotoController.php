<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Support\EmployeeResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeePhotoController extends Controller
{
    public function __invoke(Employee $employee): StreamedResponse
    {
        $user = Auth::user();

        $allowed = $user->hasRole('superadmin')
            || $user->hasPermissionTo('view_any_employee')
            || $user->hasPermissionTo('view_employee')
            || EmployeeResolver::for($user)?->id === $employee->id;

        abort_unless($allowed, 404);
        abort_unless($employee->image && Storage::disk('public')->exists($employee->image), 404);

        return Storage::disk('public')->response($employee->image);
    }
}
