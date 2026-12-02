<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelAccess
{
    /**
     * Allow any verified, active user who is authorised for at least one panel.
     * Mirrors the access rules used by CheckUserRole, but without a fixed role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->is_active || ! $user->is_verified) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return (new \Illuminate\Http\RedirectResponse(route('panel.login')))->withErrors([
                'email' => 'Akun belum aktif atau belum terverifikasi. Hubungi administrator.',
            ]);
        }

        $allowed = $user->hasRole('superadmin')
            || $user->hasAnyPermission([
                'access_admin_panel',
                'access_employee_panel',
                'access_user_panel',
            ]);

        if (! $allowed) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return (new \Illuminate\Http\RedirectResponse(route('panel.login')))->withErrors([
                'email' => 'Akun Anda tidak memiliki akses ke panel.',
            ]);
        }

        return $next($request);
    }
}
