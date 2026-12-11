<?php

namespace Tests\Feature;

use Tests\TestCase;

class NotFoundPageTest extends TestCase
{
    public function test_non_existent_page_renders_thai_404_page_with_helpful_navigation(): void
    {
        $response = $this->get('/this-page-does-not-exist-404');

        $response->assertStatus(404);
        $response->assertSee('ไม่พบหน้าที่คุณต้องการค้นหา');
        $response->assertSee('ไม่พบหน้าที่คุณต้องการค้นหา (404) | Supernumber');
        $response->assertSee('<meta name="robots" content="noindex, follow" />', false);
        $response->assertSee('กลับหน้าหลัก');
        $response->assertSee('ดูเบอร์มงคลทั้งหมด');
        $response->assertSee('ค้นหาเบอร์มงคลที่ต้องการทันที');
        $response->assertSee('href="' . route('home') . '"', false);
        $response->assertSee('href="' . route('numbers.index') . '"', false);
        $response->assertSee('href="' . route('estimate') . '"', false);
        $response->assertSee('href="/articles"', false);
        $response->assertSee('href="' . route('contact') . '"', false);
        $response->assertSee('/this-page-does-not-exist-404');
    }

    public function test_404_page_escapes_special_characters_in_requested_path(): void
    {
        $response = $this->get('/missing-path-<b>test</b>');

        $response->assertStatus(404);
        $response->assertDontSee('<b>test</b>', false);
        $response->assertSee('ไม่พบหน้าที่คุณต้องการค้นหา');
    }
}
