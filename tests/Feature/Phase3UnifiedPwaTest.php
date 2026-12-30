<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class Phase3UnifiedPwaTest extends TestCase
{
    public function test_manifest_is_valid_root_scoped_blue_white_with_separate_icons_and_screenshots(): void
    {
        $path = public_path('manifest.json');
        $this->assertFileExists($path);

        $manifest = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($manifest);

        $this->assertSame('/panel', $manifest['start_url'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('#1D4ED8', $manifest['theme_color'] ?? null);

        $icons = collect($manifest['icons'] ?? []);
        $this->assertTrue($icons->contains(fn (array $icon) => ($icon['purpose'] ?? '') === 'any' && ($icon['sizes'] ?? '') === '192x192'));
        $this->assertTrue($icons->contains(fn (array $icon) => ($icon['purpose'] ?? '') === 'any' && ($icon['sizes'] ?? '') === '512x512'));
        $this->assertTrue($icons->contains(fn (array $icon) => ($icon['purpose'] ?? '') === 'maskable' && ($icon['sizes'] ?? '') === '192x192'));
        $this->assertTrue($icons->contains(fn (array $icon) => ($icon['purpose'] ?? '') === 'maskable' && ($icon['sizes'] ?? '') === '512x512'));

        // Never merge "any maskable" into a single icon declaration.
        $this->assertFalse($icons->contains(fn (array $icon) => str_contains((string) ($icon['purpose'] ?? ''), 'any maskable')));

        foreach ($icons as $icon) {
            $iconFile = public_path(ltrim((string) $icon['src'], '/'));
            $this->assertFileExists($iconFile);
            [$w, $h] = getimagesize($iconFile) ?: [0, 0];
            $this->assertSame($icon['sizes'], "{$w}x{$h}");
        }

        $screenshots = collect($manifest['screenshots'] ?? []);
        $this->assertTrue($screenshots->contains(fn (array $s) => ($s['form_factor'] ?? '') === 'narrow'));
        $this->assertTrue($screenshots->contains(fn (array $s) => ($s['form_factor'] ?? '') === 'wide'));

        foreach ($screenshots as $screenshot) {
            $file = public_path(ltrim((string) $screenshot['src'], '/'));
            $this->assertFileExists($file);
            [$w, $h] = getimagesize($file) ?: [0, 0];
            $this->assertSame($screenshot['sizes'], "{$w}x{$h}");
        }

        foreach ($manifest['shortcuts'] ?? [] as $shortcut) {
            $this->assertStringStartsWith('/panel/user/', (string) ($shortcut['url'] ?? ''));
        }
    }

    public function test_service_worker_excludes_livewire_auth_and_pii_routes(): void
    {
        $path = public_path('sw.js');
        $this->assertFileExists($path);

        $contents = (string) file_get_contents($path);

        $this->assertStringContainsString('simpeg-tp-shell', $contents);
        $this->assertStringContainsString('CLEAR_RUNTIME_CACHE', $contents);
        $this->assertStringContainsString('/livewire/', $contents);
        $this->assertStringContainsString('/api/', $contents);
        $this->assertStringContainsString('/iclock/', $contents);
        $this->assertStringContainsString('/image-view/', $contents);
        $this->assertStringContainsString('/storage/', $contents);
        $this->assertStringContainsString('/panel/logout', $contents);
        $this->assertStringContainsString('dokumen', $contents);
        $this->assertStringContainsString('pegawai', $contents);
        $this->assertStringContainsString('backup', $contents);

        // Legacy references must be gone.
        $this->assertStringNotContainsString('mobile-app.css', $contents);
        $this->assertStringNotContainsString('mobile-app.js', $contents);
        $this->assertStringNotContainsString('portal-pegawai-v6', $contents);
    }

    public function test_offline_page_is_self_contained_and_points_to_panel(): void
    {
        $path = public_path('offline.html');
        $this->assertFileExists($path);

        $contents = (string) file_get_contents($path);

        $this->assertStringContainsString('#1D4ED8', $contents);
        $this->assertStringContainsString('href="/panel"', $contents);
        $this->assertStringNotContainsString('fonts.googleapis.com', $contents);
        $this->assertStringNotContainsString("'/mobile'", $contents);
        $this->assertStringNotContainsString('"/mobile"', $contents);
    }

    public function test_panel_and_login_pages_include_pwa_meta_tags(): void
    {
        $this->get('/panel/login')
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee('apple-mobile-web-app-capable', false)
            ->assertSee('theme-color', false);

        $user = User::query()->where('email', 'andjar@pdampurbalingga.co.id')->first();
        if ($user) {
            $this->actingAs($user)
                ->get('/panel/user')
                ->assertOk()
                ->assertSee('<link rel="manifest" href="/manifest.json">', false)
                ->assertSee('apple-mobile-web-app-capable', false);
        }
    }

    public function test_legacy_mobile_routes_redirect_to_unified_panel(): void
    {
        $redirects = [
            '/mobile' => '/panel/user',
            '/mobile/login' => '/panel/login',
            '/mobile/attendance' => '/panel/user/kehadiran',
            '/mobile/permissions' => '/panel/user/izin',
            '/mobile/permissions/create' => '/panel/user/izin/ajukan',
            '/mobile/permissions/123' => '/panel/user/izin',
            '/mobile/daily-reports' => '/panel/user/pribadi/laporan-harian',
            '/mobile/profile' => '/panel/user/profil',
            '/mobile/documents' => '/panel/user/dokumen',
            '/mobile/training' => '/panel/user/pribadi/pelatihan',
            '/mobile/family' => '/panel/user/pribadi/keluarga',
            '/mobile/retirement' => '/panel/user/pribadi/pensiun',
            '/mobile/unknown-legacy-page' => '/panel/user',
        ];

        foreach ($redirects as $legacy => $target) {
            $response = $this->get($legacy);
            $response->assertRedirect($target);
        }
    }
}
