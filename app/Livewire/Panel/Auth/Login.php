<?php

namespace App\Livewire\Panel\Auth;

use App\Support\PanelContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.panel-auth')]
#[Title('Masuk')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $route = PanelContext::homeRoute(Auth::user());

            if ($route) {
                $this->redirectRoute($route, navigate: false);
            }
        }
    }

    public function authenticate(): void
    {
        $this->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = 'panel-login:'.mb_strtolower(trim($this->email)).'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $field = filter_var($this->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! Auth::attempt([$field => $this->email, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Email/username atau password salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($key);

        $user = Auth::user();

        if (! $user->is_verified) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun belum terverifikasi. Hubungi administrator.',
            ]);
        }

        $route = PanelContext::homeRoute($user);

        if (! $route) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak memiliki akses ke panel.',
            ]);
        }

        session()->regenerate();
        $this->redirectRoute($route, navigate: false);
    }

    public function render()
    {
        return view('livewire.panel.auth.login');
    }
}
