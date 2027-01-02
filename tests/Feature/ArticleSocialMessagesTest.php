<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\EnvironmentEditor;
use App\Services\FacebookPagePoster;
use App\Services\LineNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleSocialMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.facebook.page_id', '12345');
        config()->set('services.facebook.page_access_token', 'fake-fb-token');
        config()->set('services.line.channel_access_token', 'fake-line-token');
        config()->set('services.line.group_id', 'group-default');
        config()->set('services.line.retry_sleep_ms', 0);
    }

    public function test_admin_can_create_and_update_article_with_separate_fb_and_line_messages(): void
    {
        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.create'))
            ->assertOk()
            ->assertSee('data-article-tab-btn="content"', false)
            ->assertSee('data-article-tab-btn="social"', false)
            ->assertSee('เนื้อหาบทความ (สำหรับแสดงเว็บ)')
            ->assertSee('สำหรับ Social')
            ->assertSee('data-article-tab-panel="content"', false)
            ->assertSee('data-article-tab-panel="social"', false)
            ->assertSee('name="fb_post_message"', false)
            ->assertSee('name="line_broadcast_message"', false)
            ->assertSee('id="line_broadcast_message_counter"', false);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บทความทดสอบข้อความโซเชียล',
                'slug' => 'social-message-test',
                'excerpt' => 'คำเกริ่นบนเว็บ',
                'fb_post_message' => "แคปชันยาวสำหรับ Facebook\nเล่าเรื่องละเอียด\n#เบอร์มงคล #Supernumber",
                'line_broadcast_message' => 'สรุปสั้น 2 บรรทัดสำหรับแชท LINE OA',
                'content' => '<p>เนื้อหาบทความหลัก</p>',
                'is_published' => '1',
                'is_auto_post' => '1',
                'is_auto_line_broadcast' => '1',
            ])
            ->assertRedirect(route('admin.articles'));

        $article = Article::query()->where('slug', 'social-message-test')->firstOrFail();

        $this->assertSame("แคปชันยาวสำหรับ Facebook\nเล่าเรื่องละเอียด\n#เบอร์มงคล #Supernumber", $article->fb_post_message);
        $this->assertSame('สรุปสั้น 2 บรรทัดสำหรับแชท LINE OA', $article->line_broadcast_message);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('data-article-tab-btn="content"', false)
            ->assertSee('data-article-tab-btn="social"', false)
            ->assertSee('data-article-tab-panel="social"', false)
            ->assertSee('data-fb-initial-mode="custom"', false)
            ->assertSee('data-line-initial-mode="custom"', false)
            ->assertSee('data-line-mode-btn="same_as_fb"', false)
            ->assertSee('แคปชันยาวสำหรับ Facebook')
            ->assertSee('สรุปสั้น 2 บรรทัดสำหรับแชท LINE OA');

        // When FB and LINE messages are identical, LINE initializes in same_as_fb mode
        $article->update([
            'fb_post_message' => 'ข้อความเดียวกันทั้ง FB และ LINE',
            'line_broadcast_message' => 'ข้อความเดียวกันทั้ง FB และ LINE',
        ]);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('data-line-initial-mode="same_as_fb"', false);

        // Direct link ?tab=social opens the Social tab immediately
        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', ['article' => $article, 'tab' => 'social']))
            ->assertOk()
            ->assertSee('data-article-tab-btn="social"
            aria-selected="true"', false);

        // Clearing both fields reverts them to null (central template fallback)
        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.update', $article), [
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'fb_post_message' => '   ',
                'line_broadcast_message' => '',
                'content' => $article->content,
                'is_published' => '1',
                'is_auto_post' => '1',
                'is_auto_line_broadcast' => '0',
            ])
            ->assertRedirect(route('admin.articles'));

        $article->refresh();
        $this->assertNull($article->fb_post_message);
        $this->assertNull($article->line_broadcast_message);
    }

    public function test_line_broadcast_message_validation_rejects_text_over_max_length(): void
    {
        $manager = $this->createManager();
        $tooLong = str_repeat('ก', Article::LINE_BROADCAST_MAX_LENGTH + 1);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บทความทดสอบข้อความ LINE ยาวเกิน',
                'slug' => 'line-too-long-test',
                'line_broadcast_message' => $tooLong,
                'content' => '<p>เนื้อหา</p>',
                'is_published' => '1',
            ])
            ->assertSessionHasErrors('line_broadcast_message');
    }

    public function test_facebook_poster_uses_custom_fb_post_message_for_standard_article(): void
    {
        Http::fake([
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_custom_1'], 200),
        ]);

        $article = Article::create([
            'title' => 'หัวข้อบทความ',
            'slug' => 'custom-fb-standard',
            'excerpt' => 'คำโปรยปกติ',
            'fb_post_message' => "แคปชันพิเศษสำหรับ FB: {title}\n\nรายละเอียดเพิ่มเติมสำหรับฟีด Facebook #เบอร์มงคล",
            'line_broadcast_message' => 'ข้อความนี้ต้องไม่หลุดไป Facebook',
            'content' => '<p>เนื้อหา</p>',
        ]);

        $result = app(FacebookPagePoster::class)->postArticle($article);

        $this->assertTrue($result['success']);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '12345/feed')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);
            $msg = (string) ($data['message'] ?? '');

            return str_contains($msg, 'แคปชันพิเศษสำหรับ FB: หัวข้อบทความ')
                && str_contains($msg, '#เบอร์มงคล')
                && ! str_contains($msg, 'ข้อความนี้ต้องไม่หลุดไป Facebook');
        });
    }

    public function test_facebook_poster_uses_custom_fb_post_message_for_multi_card_and_appends_url(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/mc-custom/hero.jpg', 'hero');
        Storage::disk('public')->put('articles/2026/mc-custom/c1.jpg', 'c1');

        Http::fake([
            'https://graph.facebook.com/*/photos' => Http::sequence()
                ->push(['id' => 'p_hero'], 200)
                ->push(['id' => 'p_c1'], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_mc_custom'], 200),
        ]);

        $article = Article::create([
            'title' => 'รวมคู่เลขเด่น',
            'slug' => 'custom-fb-multicard',
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'fb_post_message' => "แคปชัน Multi-Card เขียนเองสำหรับ Facebook\nกดเลื่อนดูทีละคู่ได้เลย!",
            'content' => '<p>Summary</p>',
            'cover_image_landscape_path' => 'articles/2026/mc-custom/hero.jpg',
            'card_sections' => [
                [
                    'id' => 'card-1',
                    'title' => '42 + 65',
                    'image_path' => 'articles/2026/mc-custom/c1.jpg',
                ],
            ],
        ]);

        $result = app(FacebookPagePoster::class)->postArticle($article);
        $this->assertTrue($result['success']);

        $articleUrl = route('articles.show', ['slug' => $article->slug]);

        Http::assertSent(function ($request) use ($articleUrl) {
            if (! str_contains($request->url(), '12345/feed')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);
            $msg = (string) ($data['message'] ?? '');

            return str_contains($msg, 'แคปชัน Multi-Card เขียนเองสำหรับ Facebook')
                && str_contains($msg, $articleUrl);
        });
    }

    public function test_line_broadcast_uses_custom_message_and_auto_appends_url_when_missing(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);

        $article = Article::create([
            'title' => 'คู่เลขเสริมการเงิน',
            'slug' => 'custom-line-broadcast',
            'excerpt' => 'คำเกริ่นยาวๆ บนเว็บ',
            'fb_post_message' => 'ข้อความยาวสำหรับ FB ต้องไม่หลุดไป LINE',
            'line_broadcast_message' => 'เช็กคู่เลขเรียกทรัพย์แบบสั้นๆ กดอ่านเลย!',
            'content' => '<p>เนื้อหา</p>',
        ]);

        $result = app(LineNotifier::class)->broadcastArticle($article);
        $this->assertTrue($result['success']);

        $articleUrl = route('articles.show', $article->slug);

        Http::assertSent(function ($request) use ($articleUrl) {
            if ($request->url() !== 'https://api.line.me/v2/bot/message/broadcast') {
                return false;
            }
            $messages = $request->data()['messages'] ?? [];
            $textMsg = collect($messages)->firstWhere('type', 'text');
            $text = (string) ($textMsg['text'] ?? '');

            return str_contains($text, 'เช็กคู่เลขเรียกทรัพย์แบบสั้นๆ กดอ่านเลย!')
                && str_contains($text, 'อ่านเพิ่มเติม: ' . $articleUrl)
                && ! str_contains($text, 'ข้อความยาวสำหรับ FB');
        });
    }

    public function test_line_broadcast_sends_only_square_image_and_ignores_landscape(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);

        // Case 1: Only landscape/cover_image_path exist -> should send text only, no image
        $landscapeOnly = Article::create([
            'title' => 'บทความมีแค่รูปแนวนอน',
            'slug' => 'landscape-only-broadcast',
            'cover_image_path' => 'https://example.com/cover.jpg',
            'cover_image_landscape_path' => 'https://example.com/landscape.jpg',
            'line_broadcast_message' => 'ข้อความทดสอบแนวนอน',
            'content' => '<p>เนื้อหา</p>',
        ]);

        $res1 = app(LineNotifier::class)->broadcastArticle($landscapeOnly);
        $this->assertTrue($res1['success']);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.line.me/v2/bot/message/broadcast') {
                return false;
            }
            $messages = $request->data()['messages'] ?? [];

            return count($messages) === 1 && ($messages[0]['type'] ?? '') === 'text';
        });

        // Case 2: Square 1:1 image exists -> should send 1:1 image + text
        $withSquare = Article::create([
            'title' => 'บทความมีรูป 1:1',
            'slug' => 'square-image-broadcast',
            'cover_image_square_path' => 'https://example.com/square-1x1.jpg',
            'cover_image_landscape_path' => 'https://example.com/landscape.jpg',
            'line_broadcast_message' => 'ข้อความทดสอบ 1:1',
            'content' => '<p>เนื้อหา</p>',
        ]);

        $res2 = app(LineNotifier::class)->broadcastArticle($withSquare);
        $this->assertTrue($res2['success']);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.line.me/v2/bot/message/broadcast') {
                return false;
            }
            $messages = $request->data()['messages'] ?? [];

            return count($messages) === 2
                && ($messages[0]['type'] ?? '') === 'image'
                && ($messages[0]['originalContentUrl'] ?? '') === 'https://example.com/square-1x1.jpg'
                && ($messages[1]['type'] ?? '') === 'text';
        });
    }

    public function test_line_broadcast_falls_back_to_central_template_with_truncated_excerpt(): void
    {
        config()->set('services.lottery.line_template_broadcast', "อัปเดตบทความ\n{title}\n{excerpt}\n{article_url}");

        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);

        $longExcerpt = str_repeat('เนื้อหาสรุปยาวมาก ', 20);
        $article = Article::create([
            'title' => 'บทความใช้ Template กลาง',
            'slug' => 'fallback-line-broadcast',
            'excerpt' => $longExcerpt,
            'line_broadcast_message' => null,
            'content' => '<p>เนื้อหา</p>',
        ]);

        $text = app(LineNotifier::class)->buildArticleBroadcastText($article);
        $articleUrl = route('articles.show', $article->slug);

        $this->assertStringContainsString('อัปเดตบทความ', $text);
        $this->assertStringContainsString('บทความใช้ Template กลาง', $text);
        $this->assertStringContainsString('...', $text);
        $this->assertStringContainsString($articleUrl, $text);
        $this->assertLessThan(mb_strlen($longExcerpt), mb_strlen($text));
    }

    public function test_admin_auto_messages_page_loads_and_saves_line_broadcast_template(): void
    {
        $manager = $this->createManager();

        $fakeEditor = new class extends EnvironmentEditor
        {
            public array $written = [];

            public function getMany(array $keys): array
            {
                return array_fill_keys($keys, '');
            }

            public function setMany(array $values): void
            {
                $this->written = $values;
            }
        };

        $this->app->instance(EnvironmentEditor::class, $fakeEditor);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.auto-messages'))
            ->assertOk()
            ->assertSee('name="lottery_msg_line_broadcast"', false);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.auto-messages.update'), [
                'lottery_msg_footer' => 'footer',
                'lottery_msg_line' => 'line',
                'lottery_msg_fb_lottery' => 'fb_lottery',
                'lottery_msg_fb_regular' => 'fb_regular',
                'lottery_msg_line_lottery_manual' => 'line_lottery_manual',
                'lottery_msg_line_regular_manual' => 'line_regular_manual',
                'lottery_msg_line_broadcast' => "บทความใหม่จาก Supernumber\n{title}\n{article_url}",
            ])
            ->assertRedirect(route('admin.auto-messages'));

        $this->assertSame(
            "บทความใหม่จาก Supernumber\n{title}\n{article_url}",
            $fakeEditor->written['LOTTERY_MSG_LINE_BROADCAST'] ?? null
        );
    }

    public function test_article_edit_page_displays_central_template_messages_for_facebook_and_line(): void
    {
        config()->set('services.lottery.fb_template_regular', "FB กลาง: {title}\n{excerpt}\n{article_url}");
        config()->set('services.lottery.line_template_broadcast', "LINE กลาง: {title}\nอ่านต่อ: {article_url}");

        $manager = $this->createManager();
        $article = Article::create([
            'title' => 'บทความตรวจตัวอย่าง Template กลาง',
            'slug' => 'central-template-preview-test',
            'excerpt' => 'คำเกริ่นสำหรับแสดงในตัวอย่าง',
            'content' => '<p>เนื้อหา</p>',
            'cover_image_square_path' => 'articles/2026/central-template-preview-test/cover.png',
            'fb_post_message' => null,
            'line_broadcast_message' => null,
        ]);

        $articleUrl = route('articles.show', $article->slug);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('id="fb_media_preview_strip"', false)
            ->assertSee('id="line_default_media_preview"', false)
            ->assertSee('articles/2026/central-template-preview-test/cover.png', false)
            ->assertSee('id="fb_default_template_body"', false)
            ->assertSee('id="line_default_template_body"', false)
            ->assertSee('FB กลาง: บทความตรวจตัวอย่าง Template กลาง')
            ->assertSee('คำเกริ่นสำหรับแสดงในตัวอย่าง')
            ->assertSee('LINE กลาง: บทความตรวจตัวอย่าง Template กลาง')
            ->assertSee($articleUrl);
    }

    public function test_admin_can_save_multi_bubble_line_broadcast_and_send_exact_bubbles(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/tmp/bubble_custom.jpg', 'img-binary');
        Storage::disk('public')->put('articles/2026/multi-bubble-line/cover_sq.png', 'sq-binary');

        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บทความทดสอบหลายบอลลูน LINE',
                'slug' => 'multi-bubble-line',
                'content' => '<p>เนื้อหา</p>',
                'is_published' => '1',
                'is_auto_line_broadcast' => '1',
                'line_broadcast_bubbles' => [
                    ['type' => 'image', 'source' => 'cover_square'],
                    ['type' => 'text', 'text' => 'บอลลูนที่ 1: {title}'],
                    ['type' => 'image', 'source' => 'custom', 'image_path' => 'articles/tmp/bubble_custom.jpg'],
                    ['type' => 'text', 'text' => 'บอลลูนที่ 2: อ่านต่อ {article_url}'],
                ],
            ])
            ->assertRedirect(route('admin.articles'));

        $article = Article::query()->where('slug', 'multi-bubble-line')->firstOrFail();
        $article->update(['cover_image_square_path' => 'articles/2026/multi-bubble-line/cover_sq.png']);

        $this->assertIsArray($article->line_broadcast_bubbles);
        $this->assertCount(4, $article->line_broadcast_bubbles);
        $this->assertStringNotContainsString('articles/tmp/', (string) ($article->line_broadcast_bubbles[2]['image_path'] ?? ''));

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('data-line-initial-mode="custom"', false)
            ->assertSee('id="line_bubbles_container"', false)
            ->assertSee('id="line_add_bubble_btn"', false);

        $result = app(LineNotifier::class)->broadcastArticle($article->fresh());
        $this->assertTrue($result['success']);

        $articleUrl = route('articles.show', $article->slug);

        Http::assertSent(function ($request) use ($articleUrl) {
            if ($request->url() !== 'https://api.line.me/v2/bot/message/broadcast') {
                return false;
            }
            $messages = $request->data()['messages'] ?? [];

            return count($messages) === 4
                && ($messages[0]['type'] ?? '') === 'image'
                && str_contains((string) ($messages[0]['originalContentUrl'] ?? ''), 'cover_sq.png')
                && ($messages[1]['type'] ?? '') === 'text'
                && ($messages[1]['text'] ?? '') === 'บอลลูนที่ 1: บทความทดสอบหลายบอลลูน LINE'
                && ($messages[2]['type'] ?? '') === 'image'
                && str_contains((string) ($messages[2]['originalContentUrl'] ?? ''), 'line_bubble_3_bubble_custom.jpg')
                && ($messages[3]['type'] ?? '') === 'text'
                && ($messages[3]['text'] ?? '') === 'บอลลูนที่ 2: อ่านต่อ ' . $articleUrl;
        });
    }

    public function test_line_broadcast_bubbles_validation_rejects_more_than_five_or_over_500_chars(): void
    {
        $manager = $this->createManager();

        $sixBubbles = array_fill(0, 6, ['type' => 'text', 'text' => 'ข้อความสั้น']);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'เกิน 5 บอลลูน',
                'slug' => 'too-many-line-bubbles',
                'content' => '<p>เนื้อหา</p>',
                'line_broadcast_bubbles' => $sixBubbles,
            ])
            ->assertSessionHasErrors('line_broadcast_bubbles');

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บอลลูนยาวเกิน 500',
                'slug' => 'too-long-line-bubble-text',
                'content' => '<p>เนื้อหา</p>',
                'line_broadcast_bubbles' => [
                    ['type' => 'text', 'text' => str_repeat('ก', Article::LINE_BROADCAST_MAX_LENGTH + 1)],
                ],
            ])
            ->assertSessionHasErrors('line_broadcast_bubbles.0.text');
    }

    public function test_admin_can_choose_facebook_photo_post_and_poster_uploads_to_photos_endpoint(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('articles/2026/fb-photo-mode/cover.png', 'png-binary');

        Http::fake([
            'https://graph.facebook.com/*/photos' => Http::response(['id' => 'photo_1', 'post_id' => 'page_photo_999'], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'should_not_use_feed'], 200),
        ]);

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.store'), [
                'layout_type' => Article::LAYOUT_STANDARD,
                'title' => 'บทความโพสต์รูปเต็มใบ',
                'slug' => 'fb-photo-mode',
                'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
                'fb_post_message' => 'ข้อความถวายความอาลัยพร้อมรูป 1:1 เต็มใบ',
                'content' => '<p>เนื้อหา</p>',
                'is_published' => '1',
                'is_auto_post' => '1',
            ])
            ->assertRedirect(route('admin.articles'));

        $article = Article::query()->where('slug', 'fb-photo-mode')->firstOrFail();
        $article->update(['cover_image_square_path' => 'articles/2026/fb-photo-mode/cover.png']);

        $this->assertSame(Article::FB_POST_TYPE_PHOTO, $article->fb_post_type);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.edit', $article))
            ->assertOk()
            ->assertSee('name="fb_post_type" value="photo"', false)
            ->assertSee('data-fb-post-type-btn="photo"', false);

        $result = app(FacebookPagePoster::class)->postArticle($article->fresh());

        $this->assertTrue($result['success']);
        $this->assertSame('photo', $result['post_type'] ?? null);
        $this->assertSame('page_photo_999', $result['id'] ?? null);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '12345/photos')
                && $request->isMultipart()
                && str_contains($request->body(), 'ข้อความถวายความอาลัยพร้อมรูป 1:1 เต็มใบ');
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), '12345/feed'));
    }

    public function test_default_line_broadcast_template_omits_new_article_prefix(): void
    {
        $article = Article::create([
            'title' => 'สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก',
            'slug' => 'christmas-stop-overthinking-test',
            'excerpt' => 'คำเกริ่นบทความ',
            'line_broadcast_message' => null,
            'content' => '<p>เนื้อหา</p>',
        ]);

        $articleUrl = route('articles.show', $article->slug);
        $expected = "สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก\n\nอ่านเพิ่มเติม: {$articleUrl}";

        // Default config template
        $fromConfig = app(LineNotifier::class)->buildArticleBroadcastText($article);
        $this->assertSame($expected, $fromConfig);
        $this->assertStringNotContainsString('บทความใหม่', $fromConfig);

        // Fallback when config is empty
        config()->set('services.lottery.line_template_broadcast', '');
        $fromFallback = app(LineNotifier::class)->buildDefaultArticleBroadcastText($article);
        $this->assertSame($expected, $fromFallback);
        $this->assertStringNotContainsString('บทความใหม่', $fromFallback);
    }

    private function createManager(): User
    {
        return User::factory()->create([
            'username' => 'manager-social-' . uniqid(),
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);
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
