<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalHeroLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_banner_pages_use_global_hero_and_overlap_classes(): void
    {
        $routes = [
            route('home'),
            route('numbers.index'),
            route('estimate'),
            route('articles.index'),
            route('videos'),
            route('contact'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url);

            $response->assertStatus(200);
            $response->assertSee('class="sn-hero"', false);
            $response->assertSee('class="sn-hero__media"', false);
            $response->assertSee('class="sn-hero__media-image"', false);
            $response->assertSee('class="container sn-hero__content"', false);
            $response->assertSee('class="sn-hero__text"', false);
            $response->assertSee('sn-hero-overlap', false);
        }
    }

    public function test_global_hero_css_rules_are_defined_in_supernumber_stylesheet(): void
    {
        $css = file_get_contents(public_path('css/supernumber.css'));

        $this->assertIsString($css);
        $this->assertStringContainsString('--sn-hero-height:', $css);
        $this->assertStringContainsString('--sn-hero-overlap:', $css);
        $this->assertStringContainsString('--sn-hero-object-position:', $css);
        $this->assertStringContainsString('.sn-hero{', $css);
        $this->assertStringContainsString('.sn-hero-overlap{', $css);
    }
}
