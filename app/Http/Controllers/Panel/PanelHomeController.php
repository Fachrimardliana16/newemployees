<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Support\PanelContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PanelHomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $key = PanelContext::homeKey($request->user());

        if (! $key) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('panel.login')->withErrors([
                'email' => 'Akun Anda tidak memiliki akses ke panel.',
            ]);
        }

        return redirect()->route("panel.$key.dashboard");
    }
}
