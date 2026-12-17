<?php

namespace Tests\Feature;

use App\Models\LotteryResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandLogoDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_brand_logo_and_favicon_assets_exist_and_replace_text_s(): void
    {
        $expectedFiles = [
            'images/supernumber-logo.png',
            'images/logo.png',
            'favicon.svg',
            'favicon.png',
            'favicon-16x16.png',
            'favicon-32x32.png',
            'favicon.ico',
            'favicon-v2.ico',
            'apple-touch-icon.png',
            'images/favicon-s.png',
            'images/favicon-s.svg',
        ];

        foreach ($expectedFiles as $relativePath) {
            $fullPath = public_path($relativePath);
            $this->assertFileExists($fullPath, "Missing expected logo asset: {$relativePath}");
            $this->assertGreaterThan(0, filesize($fullPath), "Empty logo asset: {$relativePath}");
        }

        $faviconSvg = file_get_contents(public_path('favicon.svg'));
        $this->assertIsString($faviconSvg);
        $this->assertStringContainsString('data:image/png;base64,', $faviconSvg);
        $this->assertStringNotContainsString('<text', $faviconSvg);
    }

    public function test_public_header_and_footer_render_supernumber_logo_image(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($content, 'images/supernumber-logo.png'),
            'Expected both header and footer to render the Supernumber logo image.'
        );
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($content, '<div class="brand-title">SUPERNUMBER</div>'),
            'Expected both header and footer brand title to be SUPERNUMBER.'
        );
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($content, '<div class="brand-sub">แค่เปลี่ยนเบอร์ชีวิตคุณก็เปลี่ยน</div>'),
            'Expected both header and footer brand subtitle to be แค่เปลี่ยนเบอร์ชีวิตคุณก็เปลี่ยน.'
        );
        $this->assertStringNotContainsString('<div class="brand-mark">S</div>', $content);
        $this->assertStringNotContainsString('<div class="brand-title">NUMBER</div>', $content);
    }

    public function test_admin_layout_renders_supernumber_logo_image_in_topbar_and_sidebar(): void
    {
        $admin = User::factory()->create([
            'username' => 'admin-brand-logo-check',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $response = $this
            ->withSession([
                'admin_authenticated' => true,
                'admin_user_id' => $admin->id,
                'admin_user_name' => $admin->name,
                'admin_user_role' => $admin->role,
            ])
            ->get(route('admin.dashboard'));

        $response->assertOk();
        $content = $response->getContent();

        $this->assertIsString($content);
        $this->assertGreaterThanOrEqual(
            2,
            substr_count($content, 'images/supernumber-logo.png'),
            'Expected both admin topbar and sidebar to render the Supernumber logo image.'
        );
        $this->assertStringNotContainsString('<span class="admin-brand__mark" aria-hidden="true">S</span>', $content);
    }

    public function test_lottery_cover_fallback_renders_supernumber_logo_image(): void
    {
        $lotteryResult = new LotteryResult([
            'draw_date' => now()->toDateString(),
            'is_complete' => true,
        ]);
        $lotteryResult->setRelation('prizes', collect());

        $html = view('articles.partials.lottery-cover-fallback', [
            'lotteryResult' => $lotteryResult,
            'wrapFigure' => false,
        ])->render();

        $this->assertStringContainsString('images/supernumber-logo.png', $html);
        $this->assertStringNotContainsString('<div class="lottery-logo-box">S</div>', $html);
    }
}
