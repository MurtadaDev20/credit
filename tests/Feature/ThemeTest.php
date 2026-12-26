<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_apply_the_saved_theme_before_drawing_and_offer_the_switch(): void
    {
        foreach (['market.login', 'portal.global.login'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();

            $this->assertStringContainsString('onclick="toggleTheme()"', $html);
            $this->assertLessThan(strpos($html, '<body'), strpos($html, "getItem('theme')"));
        }
    }

    public function test_every_layout_loads_the_theme_and_every_grey_is_defined(): void
    {
        foreach (['tenant', 'portal', 'guest', 'tenant-guest'] as $layout) {
            $source = file_get_contents(resource_path("views/layouts/{$layout}.blade.php"));

            $this->assertStringContainsString("@include('partials.theme')", $source);
            $this->assertStringContainsString('<x-theme-toggle', $source);
        }

        $css = file_get_contents(resource_path('css/app.css'));
        foreach ([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as $shade) {
            $this->assertStringContainsString("--gray-{$shade}:", $css);
        }
    }
}
