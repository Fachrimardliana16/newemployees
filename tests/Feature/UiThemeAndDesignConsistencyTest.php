<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class UiThemeAndDesignConsistencyTest extends TestCase
{
    public function test_login_and_panel_layouts_include_dual_theme_meta_and_controls(): void
    {
        $login = $this->get('/panel/login');
        $login->assertOk();
        $login->assertSee('<meta name="color-scheme" content="light dark">', false);
        $login->assertSee("localStorage.getItem('color-scheme')", false);
        $login->assertSee('$store.theme.toggle()', false);

        $superadmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();
        if (! $superadmin) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $this->actingAs($superadmin);

        foreach (['/panel/user', '/panel/admin'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('<meta name="color-scheme" content="light dark">', false);
            $response->assertSee("localStorage.getItem('color-scheme')", false);
            $response->assertSee('Tema Tampilan');
            $response->assertSee('Sistem');
            $response->assertSee('Terang');
            $response->assertSee('Gelap');
        }
    }

    public function test_offline_page_supports_light_and_dark_themes(): void
    {
        $path = public_path('offline.html');
        $this->assertFileExists($path);

        $html = File::get($path);
        $this->assertStringContainsString('<meta name="color-scheme" content="light dark">', $html);
        $this->assertStringContainsString('light-dark(', $html);
    }

    public function test_no_adhoc_button_color_overrides_remain_in_blade_views(): void
    {
        $files = File::allFiles(resource_path('views'));
        $violations = [];

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $content = File::get($file->getPathname());
            if (preg_match('/panel-btn-(primary|secondary)\s+bg-/', $content) === 1) {
                $violations[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $violations, 'Found ad-hoc button color overrides in: '.implode(', ', $violations));
    }

    public function test_compiled_css_contains_dual_theme_and_button_system_rules(): void
    {
        $cssFiles = glob(public_path('build/assets/*.css')) ?: [];
        $this->assertNotEmpty($cssFiles, 'Expected compiled Vite CSS file in public/build/assets.');

        $css = implode("\n", array_map(fn (string $path): string => File::get($path), $cssFiles));

        $this->assertStringContainsString('color-scheme:light dark', $css);
        $this->assertStringContainsString('light-dark(', $css);
        $this->assertStringContainsString('scrollbar-width:thin', $css);
        $this->assertStringContainsString('.panel-btn-danger-soft', $css);
        $this->assertStringContainsString('.panel-action-primary', $css);
        $this->assertStringContainsString('.panel-btn-icon', $css);
        $this->assertStringContainsString('.panel-btn-on-dark', $css);
        $this->assertStringContainsString('.panel-dropdown-item', $css);
        $this->assertStringContainsString('.panel-dropdown-item-selected', $css);
        $this->assertStringContainsString('.panel-dropdown-header', $css);
        $this->assertMatchesRegularExpression('/@media\s*\(\s*hover\s*:\s*hover\s*\)/', $css);
        $this->assertStringContainsString('dropdown-hover-bg-dark', $css);
    }

    public function test_search_select_uses_body_teleport_and_dropdown_item_classes(): void
    {
        $blade = File::get(resource_path('views/components/panel/search-select.blade.php'));

        $this->assertStringContainsString('x-teleport="body"', $blade);
        $this->assertStringContainsString('positionPanel()', $blade);
        $this->assertStringContainsString('panel-dropdown-item-selected', $blade);
        $this->assertStringContainsString('panel-dropdown-item-active', $blade);
    }

    public function test_sidebar_renders_immediately_without_x_cloak_and_uses_css_collapsed_rules(): void
    {
        $superadmin = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'superadmin'))->first();
        if (! $superadmin) {
            $this->markTestSkipped('Seeded superadmin is not available.');
        }

        $html = $this->actingAs($superadmin)
            ->get('/panel/employee')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<aside[^>]*id="panel-sidebar"[^>]*>/s', $html);
        preg_match('/<aside[^>]*id="panel-sidebar"[^>]*>/s', $html, $matches);
        $asideTag = $matches[0] ?? '';

        $this->assertStringNotContainsString('x-cloak', $asideTag);
        $this->assertStringContainsString('-translate-x-full', $asideTag);
        $this->assertStringContainsString('lg:translate-x-0', $asideTag);

        $cssFiles = glob(public_path('build/assets/*.css')) ?: [];
        $css = implode("\n", array_map(fn (string $path): string => File::get($path), $cssFiles));
        $this->assertStringContainsString('.panel-sidebar-label', $css);
        $this->assertStringContainsString('.panel-sidebar-collapsed-only', $css);
    }
}
