<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\FacebookPagePoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FacebookPostTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // เซ็ตค่า Config จำลองสำหรับ Facebook
        config()->set('services.facebook.page_id', '12345');
        config()->set('services.facebook.page_access_token', 'fake-token');
        config()->set('services.lottery.fb_template', "{title}\n\n{excerpt}\n\n{article_url}");
    }

    public function test_it_successfully_posts_to_facebook_with_image(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_post_123'], 200),
        ]);

        $article = Article::create([
            'title' => 'FB Success Test',
            'slug' => 'fb-success-test',
            'excerpt' => 'Short excerpt',
            'content' => 'Content',
        ]);

        $poster = new FacebookPagePoster();
        $result = $poster->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertEquals('fb_post_123', $result['id']);

        $articleUrl = config('app.url') . '/articles/' . $article->slug;

        Http::assertSent(function ($request) use ($articleUrl) {
            $data = [];
            parse_str($request->body(), $data);
            return $request->url() === 'https://graph.facebook.com'
                && ($data['scrape'] ?? '') === 'true'
                && ($data['id'] ?? '') === $articleUrl;
        });

        Http::assertSent(function ($request) use ($articleUrl) {
            $data = [];
            parse_str($request->body(), $data);
            return str_contains($request->url(), '12345/feed')
                && ! $request->isMultipart()
                && str_contains($data['message'] ?? '', 'FB Success Test')
                && ($data['link'] ?? '') === $articleUrl;
        });
    }

    public function test_it_posts_without_requiring_a_local_image_file(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_post_no_image'], 200),
        ]);

        $article = Article::create([
            'title' => 'FB No Image Test',
            'slug' => 'fb-no-image-test',
            'content' => 'Some content',
        ]);

        $poster = new FacebookPagePoster();
        $result = $poster->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertEquals('fb_post_no_image', $result['id']);
    }

    public function test_admin_share_social_route_posts_only_to_facebook_page(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_post_456'], 200),
        ]);

        $manager = User::factory()->create([
            'username' => 'manager-facebook-only-share',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'FB Only Route Test',
            'slug' => 'fb-only-route-test',
            'excerpt' => 'Short excerpt',
            'content' => 'Content',
            'is_published' => true,
            'is_line_broadcasted' => false,
        ]);

        $response = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-social', $article), [
                'manual_image_url' => 'articles/2026/fb-only-route-test.png',
                'confirmation' => 'confirm',
            ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('status_message', 'แชร์ไปที่ Facebook Page สำเร็จ ✅');

        $article->refresh();

        $this->assertFalse($article->is_line_broadcasted);

        $articleUrl = config('app.url') . '/articles/' . $article->slug;

        Http::assertSentCount(2);
        Http::assertSent(function ($request) use ($articleUrl) {
            $data = [];
            parse_str($request->body(), $data);
            return $request->url() === 'https://graph.facebook.com'
                && ($data['scrape'] ?? '') === 'true'
                && ($data['id'] ?? '') === $articleUrl;
        });

        Http::assertSent(function ($request) use ($articleUrl) {
            $data = [];
            parse_str($request->body(), $data);
            return str_contains($request->url(), '12345/feed')
                && ! $request->isMultipart()
                && str_contains($data['message'] ?? '', 'FB Only Route Test')
                && ($data['link'] ?? '') === $articleUrl;
        });
    }

    public function test_share_social_route_requires_typing_confirm(): void
    {
        Http::fake();

        $manager = User::factory()->create([
            'username' => 'manager-fb-confirm-required',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'FB Confirm Required Test',
            'slug' => 'fb-confirm-required-test',
            'excerpt' => 'Short excerpt',
            'content' => 'Content',
            'is_published' => true,
        ]);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-social', $article), [
                'manual_image_url' => 'articles/2026/fb-confirm.png',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('share_social');

        Http::assertNothingSent();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles'))
            ->assertOk()
            ->assertSee('id="share-confirmation-modal"', false)
            ->assertSee('id="share-confirm-input"', false);
    }

    public function test_it_posts_multi_card_article_as_multi_photo_with_per_photo_captions(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/love-multi/hero.jpg', 'hero-binary');
        Storage::disk('public')->put('articles/2026/love-multi/card-1.jpg', 'card-1-binary');
        // card-2 intentionally not on fake disk to verify URL fallback path too

        Http::fake([
            'https://graph.facebook.com/*/photos' => Http::sequence()
                ->push(['id' => 'photo_hero_1'], 200)
                ->push(['id' => 'photo_card_2'], 200)
                ->push(['id' => 'photo_card_3'], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_multi_789'], 200),
        ]);

        $article = Article::create([
            'title' => 'จับคู่เลขความรักให้สมหวัง',
            'slug' => 'love-multi-fb',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => 'รวมคู่เลขความรักยอดนิยมพร้อมเบอร์ว่าง',
            'content' => '<p>Summary</p>',
            'cover_image_path' => 'articles/2026/love-multi/hero.jpg',
            'cover_image_landscape_path' => 'articles/2026/love-multi/hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'pair_badge' => '36 + 24',
                    'title' => '36 + 24 สมหวังดั่งใจ',
                    'tagline' => 'คู่เลขสายโรแมนติก',
                    'summary' => 'เสริมเสน่ห์และความอ่อนโยน',
                    'highlights' => ['เพิ่มแรงดึงดูด'],
                    'suitable_for' => 'คนโสดและคนมีคู่',
                    'image_path' => 'articles/2026/love-multi/card-1.jpg',
                    'numbers' => ['36', '24'],
                    'excluded_numbers' => [],
                ],
                [
                    'id' => 'card-2',
                    'pair_badge' => '42 + 65',
                    'title' => '42 + 65 ปังแบบตัวแม่',
                    'tagline' => 'รักดีการเงินเด่น',
                    'summary' => 'สมดุลความรักและการเงิน',
                    'highlights' => [],
                    'suitable_for' => 'สายธุรกิจ',
                    'image_path' => 'articles/2026/love-multi/card-2.jpg',
                    'numbers' => ['42', '65'],
                    'excluded_numbers' => [],
                ],
            ],
            'is_published' => true,
        ]);

        $poster = new FacebookPagePoster();
        $result = $poster->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertSame('fb_multi_789', $result['id']);
        $this->assertSame('multi_photo', $result['post_type']);
        $this->assertSame(3, $result['photo_count']);

        $articleUrl = config('app.url') . '/articles/' . $article->slug;
        $recorded = Http::recorded();
        $this->assertCount(4, $recorded);

        // Photo 1 (Hero): multipart upload from local disk with published=false
        [$photoReq1] = $recorded[0];
        $this->assertStringContainsString('12345/photos', $photoReq1->url());
        $this->assertTrue($photoReq1->isMultipart());
        $this->assertStringContainsString('name="published"', $photoReq1->body());
        $this->assertStringContainsString('false', $photoReq1->body());
        $this->assertStringContainsString('จับคู่เลขความรักให้สมหวัง', $photoReq1->body());

        // Photo 2 (Card 1): multipart upload with card 1 caption
        [$photoReq2] = $recorded[1];
        $this->assertStringContainsString('12345/photos', $photoReq2->url());
        $this->assertTrue($photoReq2->isMultipart());
        $this->assertStringContainsString('36 + 24 สมหวังดั่งใจ', $photoReq2->body());

        // Photo 3 (Card 2): URL fallback upload with card 2 caption
        [$photoReq3] = $recorded[2];
        $this->assertStringContainsString('12345/photos', $photoReq3->url());
        $this->assertFalse($photoReq3->isMultipart());
        $photo3Data = [];
        parse_str($photoReq3->body(), $photo3Data);
        $this->assertSame('false', $photo3Data['published'] ?? null);
        $this->assertStringContainsString('articles/2026/love-multi/card-2.jpg', $photo3Data['url'] ?? '');
        $this->assertStringContainsString('42 + 65 ปังแบบตัวแม่', $photo3Data['caption'] ?? '');

        // Final feed publish: attached_media[0..2], no link parameter, message includes article URL
        [$feedReq] = $recorded[3];
        $this->assertStringContainsString('12345/feed', $feedReq->url());
        $feedData = [];
        parse_str($feedReq->body(), $feedData);
        $this->assertArrayNotHasKey('link', $feedData);
        $this->assertStringContainsString($articleUrl, $feedData['message'] ?? '');
        $this->assertStringContainsString('36 + 24 สมหวังดั่งใจ', $feedData['message'] ?? '');
        $this->assertStringContainsString('42 + 65 ปังแบบตัวแม่', $feedData['message'] ?? '');
        $this->assertSame('{"media_fbid":"photo_hero_1"}', $feedData['attached_media'][0] ?? null);
        $this->assertSame('{"media_fbid":"photo_card_2"}', $feedData['attached_media'][1] ?? null);
        $this->assertSame('{"media_fbid":"photo_card_3"}', $feedData['attached_media'][2] ?? null);
    }

    public function test_multi_card_article_with_fewer_than_two_images_falls_back_to_link_post(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_link_fallback'], 200),
        ]);

        $article = Article::create([
            'title' => 'Multi Card With Single Image',
            'slug' => 'multi-card-single-image',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => 'Excerpt',
            'content' => '<p>Summary</p>',
            'cover_image_landscape_path' => 'articles/2026/only-hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'title' => 'การ์ดไม่มีรูป',
                    'image_path' => '',
                ],
            ],
        ]);

        $poster = new FacebookPagePoster();
        $result = $poster->postArticle($article);

        $this->assertTrue($result['success']);
        $this->assertSame('fb_link_fallback', $result['id']);
        $this->assertArrayNotHasKey('post_type', $result);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/photos'));
    }

    public function test_multi_card_article_returns_error_when_photo_upload_fails(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/fail/hero.jpg', 'hero');
        Storage::disk('public')->put('articles/2026/fail/card1.jpg', 'card1');

        Http::fake([
            'https://graph.facebook.com/*/photos' => Http::sequence()
                ->push(['id' => 'photo_1'], 200)
                ->push(['error' => ['message' => 'Invalid image data']], 400),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'should_not_run'], 200),
        ]);

        $article = Article::create([
            'title' => 'Multi Card Upload Fail',
            'slug' => 'multi-card-upload-fail',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'content' => '<p>Summary</p>',
            'cover_image_landscape_path' => 'articles/2026/fail/hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'title' => 'การ์ดที่ 1',
                    'image_path' => 'articles/2026/fail/card1.jpg',
                ],
            ],
        ]);

        $poster = new FacebookPagePoster();
        $result = $poster->postArticle($article);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Invalid image data', $result['error'] ?? '');
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/feed'));
    }

    public function test_admin_share_social_route_posts_multi_card_article_as_multi_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/admin-multi/hero.jpg', 'hero');
        Storage::disk('public')->put('articles/2026/admin-multi/c1.jpg', 'c1');

        Http::fake([
            'https://graph.facebook.com/*/photos' => Http::sequence()
                ->push(['id' => 'p_hero'], 200)
                ->push(['id' => 'p_c1'], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_admin_multi'], 200),
        ]);

        $manager = User::factory()->create([
            'username' => 'manager-fb-multi-share',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'Admin Multi Share Test',
            'slug' => 'admin-multi-share',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => 'Excerpt',
            'content' => '<p>Summary</p>',
            'cover_image_landscape_path' => 'articles/2026/admin-multi/hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'title' => 'การ์ดแชร์',
                    'image_path' => 'articles/2026/admin-multi/c1.jpg',
                ],
            ],
            'is_published' => true,
        ]);

        $response = $this
            ->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-social', $article), [
                'confirmation' => 'confirm',
            ]);

        $response
            ->assertRedirect()
            ->assertSessionHas('status_message', 'แชร์ไปที่ Facebook Page สำเร็จ ✅');

        Http::assertSentCount(3);
    }

    public function test_manual_share_sets_notified_at_so_scheduled_auto_post_does_not_post_duplicate(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_manual_once'], 200),
        ]);

        $manager = User::factory()->create([
            'username' => 'manager-fb-no-dup',
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $article = Article::create([
            'title' => 'No Duplicate Auto Post Test',
            'slug' => 'no-duplicate-auto-post-test',
            'excerpt' => 'Excerpt',
            'content' => '<p>Content</p>',
            'is_published' => true,
            'is_auto_post' => true,
            'published_at' => now()->subMinute(),
            'notified_at' => null,
        ]);

        // 1. Admin shares manually first
        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-social', $article), [
                'confirmation' => 'confirm',
            ])
            ->assertRedirect()
            ->assertSessionHas('status_message', 'แชร์ไปที่ Facebook Page สำเร็จ ✅');

        $article->refresh();
        $this->assertNotNull($article->notified_at);

        // 2. Scheduled auto-post command runs right after -> must NOT post a second time
        $this->artisan('articles:publish-scheduled')->assertSuccessful();

        $feedRequests = collect(Http::recorded())
            ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), '12345/feed'));

        $this->assertCount(1, $feedRequests);
    }

    public function test_concurrent_facebook_post_for_same_article_is_blocked_by_cache_lock(): void
    {
        Http::fake();

        $article = Article::create([
            'title' => 'Locked Article Test',
            'slug' => 'locked-article-test',
            'content' => '<p>Content</p>',
            'is_published' => true,
        ]);

        $lock = Cache::lock('fb_post_article_' . $article->id, 60);
        $this->assertTrue($lock->get());

        try {
            $poster = new FacebookPagePoster();
            $result = $poster->postArticle($article);

            $this->assertFalse($result['success']);
            $this->assertStringContainsString('กำลังถูกแชร์ไป Facebook อยู่แล้ว', $result['error'] ?? '');
            Http::assertNothingSent();
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function managerSession(User $user): array
    {
        return [
            'admin_authenticated' => true,
            'admin_user_id' => $user->id,
            'admin_user_name' => $user->name,
            'admin_user_role' => $user->role,
        ];
    }
}
