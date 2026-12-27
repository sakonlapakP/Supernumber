<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\EnvironmentEditor;
use App\Services\InstagramPoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InstagramPostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.instagram.business_account_id', '17841400001234567');
        config()->set('services.instagram.access_token', 'ig-fake-token');
        config()->set('services.facebook.page_id', 'fb-page-123');
        config()->set('services.facebook.page_access_token', 'fb-fallback-token');
        config()->set('services.lottery.ig_template_regular', "{title}\n\n{excerpt}\n\n#Supernumber");
        config()->set('services.lottery.ig_template_lottery', "ตรวจหวย {thai_draw_date}\n\n#ตรวจหวย");
    }

    public function test_it_posts_single_image_and_transcodes_local_png_to_jpeg(): void
    {
        Storage::fake('public');

        $pngBinary = $this->makeTinyPngBinary();
        Storage::disk('public')->put('articles/2026/ig-single/ig-single.png', $pngBinary);

        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => Http::response(['id' => 'ig_container_1'], 200),
            'https://graph.facebook.com/v19.0/ig_container_1*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_media_999'], 200),
        ]);

        $article = Article::create([
            'title' => 'IG Single Test',
            'slug' => 'ig-single',
            'excerpt' => 'สรุปบทความสั้นๆ',
            'content' => '<p>เนื้อหา</p>',
            'cover_image_square_path' => 'articles/2026/ig-single/ig-single.png',
            'is_published' => true,
        ]);

        $result = (new InstagramPoster())->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertSame('ig_media_999', $result['id']);
        $this->assertSame('image', $result['post_type']);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/17841400001234567/media') || str_contains($request->url(), 'media_publish')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);

            return str_ends_with($data['image_url'] ?? '', '.jpg')
                && str_contains($data['image_url'] ?? '', 'articles/ig-cache/')
                && str_contains($data['caption'] ?? '', 'IG Single Test')
                && ($data['access_token'] ?? '') === 'ig-fake-token';
        });

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/17841400001234567/media_publish')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);

            return ($data['creation_id'] ?? '') === 'ig_container_1';
        });
    }

    public function test_it_falls_back_to_facebook_access_token_when_ig_access_token_is_empty(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-fallback/cover.jpg', 'fake-jpg-bytes');

        config()->set('services.instagram.access_token', '');
        config()->set('services.facebook.page_access_token', 'fb-shared-token');

        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => Http::response(['id' => 'ig_c_fb'], 200),
            'https://graph.facebook.com/v19.0/ig_c_fb*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_m_fb'], 200),
        ]);

        $article = Article::create([
            'title' => 'IG Fallback Token',
            'slug' => 'ig-fallback',
            'content' => '<p>Content</p>',
            'cover_image_square_path' => 'articles/2026/ig-fallback/cover.jpg',
            'is_published' => true,
        ]);

        $result = (new InstagramPoster())->postArticle($article);

        $this->assertTrue($result['success']);
        Http::assertSent(function ($request) {
            $data = [];
            parse_str($request->body(), $data);

            return str_contains($request->url(), '/media_publish')
                && ($data['access_token'] ?? '') === 'fb-shared-token';
        });
    }

    public function test_it_posts_multi_card_article_as_instagram_carousel(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-multi/cover.jpg', 'jpg-1');
        Storage::disk('public')->put('articles/2026/ig-multi/card-1.jpg', 'jpg-2');
        Storage::disk('public')->put('articles/2026/ig-multi/card-2.jpg', 'jpg-3');

        $mediaCalls = 0;
        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => function () use (&$mediaCalls) {
                $mediaCalls++;
                if ($mediaCalls <= 3) {
                    return Http::response(['id' => 'child_' . $mediaCalls], 200);
                }

                return Http::response(['id' => 'carousel_parent_1'], 200);
            },
            'https://graph.facebook.com/v19.0/carousel_parent_1*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_carousel_777'], 200),
        ]);

        $article = Article::create([
            'title' => 'รวมคู่เลขเสริมการเงิน',
            'slug' => 'ig-multi',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => 'คัดเน้นๆ 2 คู่เลขยอดนิยม',
            'content' => '<p>Fallback</p>',
            'cover_image_square_path' => 'articles/2026/ig-multi/cover.jpg',
            'card_sections' => [
                ['title' => 'คู่เลข 42 / 24', 'image_path' => 'articles/2026/ig-multi/card-1.jpg'],
                ['title' => 'คู่เลข 65 / 56', 'image_path' => 'articles/2026/ig-multi/card-2.jpg'],
            ],
            'is_published' => true,
        ]);

        $result = (new InstagramPoster())->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertSame('ig_carousel_777', $result['id']);
        $this->assertSame('carousel', $result['post_type']);
        $this->assertSame(3, $result['photo_count']);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/17841400001234567/media') || str_contains($request->url(), 'media_publish')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);

            return ($data['media_type'] ?? '') === 'CAROUSEL'
                && ($data['children'] ?? '') === 'child_1,child_2,child_3'
                && str_contains($data['caption'] ?? '', 'คู่เลข 42 / 24');
        });
    }

    public function test_it_returns_error_when_article_has_no_image_or_lock_is_held(): void
    {
        $article = Article::create([
            'title' => 'IG No Image',
            'slug' => 'ig-no-image',
            'content' => '<p>No image</p>',
            'is_published' => true,
        ]);

        $result = (new InstagramPoster())->postArticle($article);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('ไม่พบรูปภาพ', $result['error']);

        $lock = Cache::lock('ig_post_article_' . $article->id, 60);
        $this->assertTrue($lock->get());
        try {
            $lockedResult = (new InstagramPoster())->postArticle($article);
            $this->assertFalse($lockedResult['success']);
            $this->assertStringContainsString('กำลังถูกแชร์ไป Instagram อยู่แล้ว', $lockedResult['error']);
        } finally {
            $lock->release();
        }
    }

    public function test_it_uses_custom_caption_and_truncates_over_2200_characters(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-caption/cover.jpg', 'jpg');

        $sentCaption = '';
        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => function ($request) use (&$sentCaption) {
                $data = [];
                parse_str($request->body(), $data);
                $sentCaption = (string) ($data['caption'] ?? '');

                return Http::response(['id' => 'ig_cap_1'], 200);
            },
            'https://graph.facebook.com/v19.0/ig_cap_1*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_cap_pub'], 200),
        ]);

        $article = Article::create([
            'title' => 'หัวข้อทดสอบ',
            'slug' => 'ig-caption',
            'content' => '<p>Content</p>',
            'cover_image_square_path' => 'articles/2026/ig-caption/cover.jpg',
            'ig_post_message' => '{title} ' . str_repeat('ก', 2300),
            'is_published' => true,
        ]);

        $result = (new InstagramPoster())->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertStringStartsWith('หัวข้อทดสอบ ', $sentCaption);
        $this->assertLessThanOrEqual(Article::IG_CAPTION_MAX_LENGTH, mb_strlen($sentCaption, 'UTF-8'));
    }

    public function test_admin_share_ig_route_requires_confirm_and_sets_ig_posted_at(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-route/cover.jpg', 'jpg');

        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => Http::response(['id' => 'ig_r_1'], 200),
            'https://graph.facebook.com/v19.0/ig_r_1*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_r_pub'], 200),
        ]);

        $manager = User::factory()->create([
            'username' => 'manager-ig-share',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'IG Manual Share Route',
            'slug' => 'ig-route',
            'content' => '<p>Content</p>',
            'cover_image_square_path' => 'articles/2026/ig-route/cover.jpg',
            'is_published' => true,
        ]);

        // Reject missing confirmation
        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-ig', $article), ['confirmation' => 'wrong'])
            ->assertRedirect()
            ->assertSessionHasErrors('share_ig');

        $this->assertNull($article->fresh()->ig_posted_at);

        // Succeed with confirm
        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-ig', $article), ['confirmation' => 'confirm'])
            ->assertRedirect()
            ->assertSessionHas('status_message', 'แชร์ไปที่ Instagram สำเร็จ');

        $this->assertNotNull($article->fresh()->ig_posted_at);
    }

    public function test_scheduled_publish_posts_to_instagram_independently_and_prevents_duplicates(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-auto/cover.jpg', 'jpg');

        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => Http::response(['id' => 'ig_auto_c'], 200),
            'https://graph.facebook.com/v19.0/ig_auto_c*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_auto_pub'], 200),
        ]);

        $article = Article::create([
            'title' => 'IG Only Auto Post',
            'slug' => 'ig-auto',
            'content' => '<p>Content</p>',
            'cover_image_square_path' => 'articles/2026/ig-auto/cover.jpg',
            'is_published' => false,
            'is_auto_post' => false,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => true,
            'published_at' => now('Asia/Bangkok')->subMinutes(5),
        ]);

        Artisan::call('articles:publish-scheduled');

        $article->refresh();
        $this->assertTrue($article->is_published);
        $this->assertNull($article->notified_at);
        $this->assertFalse($article->is_line_broadcasted);
        $this->assertNotNull($article->ig_posted_at);

        // Second run must NOT re-post to Instagram
        Artisan::call('articles:publish-scheduled');
        Http::assertSentCount(3);
    }

    public function test_admin_can_save_instagram_fields_on_article_create_and_update(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-ig-fields',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'title' => 'บทความทดสอบ IG Fields',
                'slug' => 'ig-fields-test',
                'content' => '<p>เนื้อหา</p>',
                'is_auto_post' => '0',
                'is_auto_ig_post' => '1',
                'ig_post_message' => 'แคปชัน IG เฉพาะบทความ #Supernumber',
            ])
            ->assertRedirect();

        $article = Article::where('slug', 'ig-fields-test')->firstOrFail();
        $this->assertTrue($article->is_auto_ig_post);
        $this->assertSame('แคปชัน IG เฉพาะบทความ #Supernumber', $article->ig_post_message);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.update', $article), [
                'title' => 'บทความทดสอบ IG Fields อัปเดต',
                'slug' => 'ig-fields-test',
                'content' => '<p>เนื้อหาอัปเดต</p>',
                'is_auto_post' => '0',
                'is_auto_ig_post' => '0',
                'ig_post_message' => 'แคปชันใหม่',
            ])
            ->assertRedirect();

        $article->refresh();
        $this->assertFalse($article->is_auto_ig_post);
        $this->assertSame('แคปชันใหม่', $article->ig_post_message);
    }

    public function test_manager_can_save_instagram_settings_and_templates(): void
    {
        $envPath = storage_path('framework/testing/ig-settings-test.env');
        file_put_contents($envPath, "FB_PAGE_ID=123\n");
        $this->app->instance(EnvironmentEditor::class, new EnvironmentEditor($envPath));

        $manager = User::factory()->create([
            'username' => 'manager-ig-settings',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.line-settings.update'), [
                'ig_business_account_id' => '17841499999999999',
                'ig_access_token' => 'ig-secret-token',
            ])
            ->assertRedirect(route('admin.line-settings'));

        $envContents = (string) file_get_contents($envPath);
        $this->assertStringContainsString('IG_BUSINESS_ACCOUNT_ID=17841499999999999', $envContents);
        $this->assertStringContainsString('IG_ACCESS_TOKEN=ig-secret-token', $envContents);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.auto-messages.update'), [
                'lottery_msg_ig_regular' => '{title} #IGTest',
                'lottery_msg_ig_lottery' => 'ตรวจหวย {thai_draw_date} #IGLottery',
            ])
            ->assertRedirect(route('admin.auto-messages'));

        $envContents = (string) file_get_contents($envPath);
        $this->assertStringContainsString('LOTTERY_MSG_IG_REGULAR="{title} #IGTest"', $envContents);
        $this->assertStringContainsString('LOTTERY_MSG_IG_LOTTERY="ตรวจหวย {thai_draw_date} #IGLottery"', $envContents);
    }

    public function test_api_share_endpoint_supports_instagram_platform(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/ig-api/cover.jpg', 'jpg');

        Http::fake([
            'https://graph.facebook.com/v19.0/17841400001234567/media' => Http::response(['id' => 'ig_api_c'], 200),
            'https://graph.facebook.com/v19.0/ig_api_c*' => Http::response(['status_code' => 'FINISHED'], 200),
            'https://graph.facebook.com/v19.0/17841400001234567/media_publish' => Http::response(['id' => 'ig_api_pub'], 200),
        ]);

        $admin = User::factory()->create([
            'username' => 'api-admin-ig',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'password' => Hash::make('secret-pass'),
        ]);

        $token = $this->postJson('/api/login', [
            'login' => 'api-admin-ig',
            'password' => 'secret-pass',
            'device_name' => 'FeatureTest',
        ])->json('token');

        $article = Article::create([
            'title' => 'IG API Share',
            'slug' => 'ig-api',
            'content' => '<p>Content</p>',
            'cover_image_square_path' => 'articles/2026/ig-api/cover.jpg',
            'is_published' => true,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/articles/{$article->id}/share", [
                'platform' => 'instagram',
            ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'แชร์ไปที่ Instagram สำเร็จ',
                'id' => 'ig_api_pub',
                'post_type' => 'image',
            ]);

        $this->assertNotNull($article->fresh()->ig_posted_at);
    }

    public function test_admin_article_views_render_instagram_controls_cleanly(): void
    {
        $manager = User::factory()->create([
            'username' => 'manager-ig-ui',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'บทความทดสอบ UI Instagram',
            'slug' => 'ig-ui-render',
            'content' => '<p>Content</p>',
            'is_published' => true,
            'is_auto_ig_post' => true,
            'ig_post_message' => 'แคปชัน IG ทดสอบ',
        ]);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.create'))
            ->assertOk()
            ->assertSee('Instagram')
            ->assertSee('social_is_auto_ig_post');

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('แคปชัน IG ทดสอบ')
            ->assertSee('social_is_auto_ig_post');

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles'))
            ->assertOk()
            ->assertSee('แชร์ Instagram');
    }

    private function managerSession(User $user): array
    {
        return [
            'admin_authenticated' => true,
            'admin_user_id' => $user->id,
            'admin_user_role' => $user->role,
        ];
    }

    private function makeTinyPngBinary(): string
    {
        $image = imagecreatetruecolor(10, 10);
        $color = imagecolorallocate($image, 216, 163, 74);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();
        imagedestroy($image);

        return $bytes;
    }
}
