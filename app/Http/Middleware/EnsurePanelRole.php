<?php

namespace App\Http\Middleware;

use App\Support\PanelContext;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelRole
{
    /**
     * Restrict a panel to the same panel permission used by the panel.
     * Superadmin has every panel permission via the seeder.
     */
    public function handle(Request $request, Closure $next, string $panel): Response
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

        app()->setLocale('id');
        Carbon::setLocale('id');

        if (! PanelContext::canAccess($panel, $user)) {
            $fallback = PanelContext::homeKey($user);

            if ($fallback && $fallback !== $panel) {
                return new \Illuminate\Http\RedirectResponse(route("panel.$fallback.dashboard"));
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return (new \Illuminate\Http\RedirectResponse(route('panel.login')))->withErrors([
                'email' => 'Akun Anda tidak memiliki akses ke panel ini.',
            ]);
        }

        $request->session()->put('panel.current', $panel);

        return $next($request);
    }
}
