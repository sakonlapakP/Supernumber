<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeYoutubeVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_embeds_supernumber_ep13_youtube_video(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('https://www.youtube.com/embed/YPh8qEOwSLA?rel=0&modestbranding=1', false);
        $response->assertSee('https://img.youtube.com/vi/YPh8qEOwSLA/maxresdefault.jpg', false);
        $response->assertSee('https://www.youtube.com/embed/YPh8qEOwSLA', false);
        $response->assertDontSee('kiJy2x8AdUA', false);
    }
}
