<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\FacebookPagePoster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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
