<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\LineNotificationLog;
use App\Models\LotteryResult;
use App\Models\User;
use App\Services\EnvironmentEditor;
use App\Services\FacebookPagePoster;
use App\Services\LineLotteryImageService;
use App\Services\LineLotteryNotifier;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class LotterySystemBugFixesTest extends TestCase
{
    use RefreshDatabase;

    private function managerSession(User $user): array
    {
        return [
            'admin_authenticated' => true,
            'admin_user_id' => $user->id,
            'admin_user_name' => $user->name,
            'admin_user_role' => $user->role,
        ];
    }

    private function createManager(): User
    {
        return User::factory()->create([
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);
    }

    private function completePayload(string $thaiDate): array
    {
        return [
            'response' => [
                'date' => $thaiDate,
                'data' => [
                    'first' => ['number' => ['123456']],
                    'last3f' => ['number' => ['111', '222']],
                    'last3b' => ['number' => ['333', '444']],
                    'last2' => ['number' => ['55']],
                ],
            ],
        ];
    }

    public function test_december_30_year_end_draw_fetches_automatically_and_uses_third_slug_without_colliding(): void
    {
        Storage::fake('public');

        $this->mock(LineLotteryNotifier::class, function ($mock) {
            $mock->shouldIgnoreMissing();
        });
        $this->mock(\App\Services\LineNotifier::class, function ($mock) {
            $mock->shouldIgnoreMissing();
        });

        // Seed Dec 16 draw + article first
        LotteryResult::create([
            'draw_date' => '2026-12-16',
            'source_draw_date' => '2026-12-16',
            'is_complete' => true,
            'fetched_at' => Carbon::create(2026, 12, 16, 16, 0, 0, 'Asia/Bangkok'),
        ]);
        Article::create([
            'title' => 'ตรวจหวยรัฐบาล งวดประจำวันที่ 16 ธันวาคม 2569',
            'slug' => 'thai-goverment-lottery-202612second',
            'content' => 'รายงานผลสลากกินแบ่งรัฐบาล งวดวันที่ 16/12/2026<br>',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 12, 16, 16, 0, 0, 'Asia/Bangkok'),
        ]);

        // Now test Dec 30 scheduled run (NO --force!)
        Carbon::setTestNow(Carbon::create(2026, 12, 30, 16, 0, 0, 'Asia/Bangkok'));
        Http::fake([
            'https://www.glo.or.th/api/lottery/getLatestLottery*' => Http::response($this->completePayload('30/12/2569'), 200),
        ]);

        $this->artisan('lottery:fetch-latest')->assertExitCode(0);

        $this->assertDatabaseHas('lottery_results', [
            'draw_date' => '2026-12-30',
            'is_complete' => 1,
        ]);
        $this->assertDatabaseHas('articles', [
            'slug' => 'thai-goverment-lottery-202612third',
            'is_published' => 1,
        ]);
        // Dec 16 article remains untouched
        $this->assertDatabaseHas('articles', [
            'slug' => 'thai-goverment-lottery-202612second',
            'title' => 'ตรวจหวยรัฐบาล งวดประจำวันที่ 16 ธันวาคม 2569',
        ]);
    }

    public function test_auto_messages_admin_page_uses_actual_config_keys_and_persists_them(): void
    {
        $manager = $this->createManager();

        $saved = [];
        $fakeEditor = new class($saved) extends EnvironmentEditor
        {
            public function __construct(public array &$saved) {}

            public function getMany(array $keys): array
            {
                $out = [];
                foreach ($keys as $k) {
                    $out[$k] = $this->saved[$k] ?? '';
                }
                return $out;
            }

            public function setMany(array $values): void
            {
                foreach ($values as $k => $v) {
                    $this->saved[$k] = $v;
                }
            }
        };

        $this->app->instance(EnvironmentEditor::class, $fakeEditor);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.auto-messages'))
            ->assertOk()
            ->assertSee('lottery_msg_fb_lottery', false)
            ->assertSee('lottery_msg_fb_regular', false)
            ->assertSee('lottery_msg_line_lottery_manual', false)
            ->assertSee('lottery_msg_line_regular_manual', false);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.auto-messages.update'), [
                'lottery_msg_line' => 'LINE AUTO {first_prize}',
                'lottery_msg_fb_lottery' => 'FB LOTTERY {thai_draw_date} {article_url}',
                'lottery_msg_fb_regular' => 'FB REG {title} {article_url}',
                'lottery_msg_line_lottery_manual' => 'LINE MAN LOTTERY {thai_draw_date}',
                'lottery_msg_line_regular_manual' => 'LINE MAN REG {title}',
                'lottery_msg_footer' => 'FOOTER {updated_at}',
            ])
            ->assertRedirect(route('admin.auto-messages'));

        $this->assertSame('FB LOTTERY {thai_draw_date} {article_url}', $saved['LOTTERY_MSG_FB_LOTTERY'] ?? null);
        $this->assertSame('FB REG {title} {article_url}', $saved['LOTTERY_MSG_FB_REGULAR'] ?? null);
        $this->assertSame('LINE MAN LOTTERY {thai_draw_date}', $saved['LOTTERY_MSG_LINE_LOTTERY_MANUAL'] ?? null);
        $this->assertSame('FOOTER {updated_at}', $saved['LOTTERY_MSG_FOOTER'] ?? null);
    }

    public function test_report_render_error_sends_line_notification(): void
    {
        config()->set('services.line.channel_access_token', 'test-token');
        config()->set('services.line.group_id', 'C_MAIN_GROUP');

        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);

        $manager = $this->createManager();
        $article = Article::create([
            'title' => 'ตรวจหวย 1 พ.ค. 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => 'test',
            'is_published' => true,
        ]);

        $this->withSession($this->managerSession($manager))
            ->postJson(route('admin.articles.report-render-error', $article), [
                'error' => 'Canvas failed',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('line_notification_logs', [
            'event_type' => 'rendering_error',
            'status' => LineNotificationLog::STATUS_SENT,
        ]);
    }

    public function test_svg_proxy_rejects_non_svg_and_non_article_paths(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('payment-slips/secret.jpg', 'secret');
        Storage::disk('public')->put('articles/2026/test/cover.svg', '<svg></svg>');

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.get-svg-proxy', ['path' => 'payment-slips/secret.jpg']))
            ->assertForbidden();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.get-svg-proxy', ['path' => 'articles/2026/../../.env']))
            ->assertForbidden();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles.get-svg-proxy', ['path' => 'articles/2026/test/cover.svg']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_sharing_first_draw_after_second_draw_uses_first_draw_date_and_lottery_group(): void
    {
        config()->set('services.line.channel_access_token', 'test-token');
        config()->set('services.line.group_id', 'C_DEFAULT_GROUP');
        config()->set('services.line.groups.lottery', 'C_LOTTERY_GROUP');
        config()->set('services.facebook.page_id', '12345');
        config()->set('services.facebook.page_access_token', 'fb-token');

        LotteryResult::create([
            'draw_date' => '2026-05-01',
            'source_draw_date' => '2026-05-01',
            'is_complete' => true,
        ]);
        LotteryResult::create([
            'draw_date' => '2026-05-16',
            'source_draw_date' => '2026-05-16',
            'is_complete' => true,
        ]);

        // Article for May 1 draw, but published_at does not match draw_date exactly
        $article = Article::create([
            'title' => 'ตรวจหวย 1 พฤษภาคม 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => 'รายงานผลสลากกินแบ่งรัฐบาล',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 5, 2, 10, 0, 0, 'Asia/Bangkok'),
        ]);

        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
            'https://graph.facebook.com' => Http::response(['success' => true], 200),
            'https://graph.facebook.com/*/feed' => Http::response(['id' => 'fb_1'], 200),
        ]);

        // 1. Facebook share should resolve "1 พฤษภาคม 2569" (NOT "16 พฤษภาคม 2569")
        $fbRes = app(FacebookPagePoster::class)->postArticle($article);
        $this->assertTrue($fbRes['success']);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '12345/feed')) {
                return false;
            }
            $data = [];
            parse_str($request->body(), $data);
            return str_contains($data['message'] ?? '', '1 พฤษภาคม 2569')
                && ! str_contains($data['message'] ?? '', '16 พฤษภาคม 2569');
        });

        // 2. Manual LINE share should resolve "1 พฤษภาคม 2569" and send to lottery group
        $manager = $this->createManager();
        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-line', $article))
            ->assertRedirect();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.line.me/v2/bot/message/push'
                && ($request['to'] ?? '') === 'C_LOTTERY_GROUP'
                && str_contains($request['messages'][0]['text'] ?? '', '1 พฤษภาคม 2569')
                && ! str_contains($request['messages'][0]['text'] ?? '', '16 พฤษภาคม 2569');
        });
    }

    public function test_line_image_endpoint_never_serves_svg_when_png_format_is_requested(): void
    {
        Storage::fake('public');

        $result = LotteryResult::create([
            'draw_date' => '2026-05-01',
            'source_draw_date' => '2026-05-01',
            'is_complete' => true,
        ]);
        $result->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '123456']);

        $svgPath = 'articles/2026/thai-goverment-lottery-202605first/thai-goverment-lottery-202605first_square.svg';
        Storage::disk('public')->put($svgPath, '<svg></svg>');

        Article::create([
            'title' => 'ตรวจหวย 1 พ.ค. 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => 'test',
            'cover_image_square_path' => $svgPath,
            'cover_image_path' => $svgPath,
            'is_published' => true,
        ]);

        $response = $this->get(URL::signedRoute('line.lottery-result-image', [
            'lotteryResult' => $result,
            'format' => 'png',
        ], absolute: false));

        if ($response->getStatusCode() === 200) {
            $response->assertHeader('Content-Type', 'image/png');
        } else {
            $response->assertStatus(404);
        }
    }

    public function test_broadcast_line_does_not_mark_broadcasted_on_failure(): void
    {
        Storage::fake('public');
        config()->set('services.line.channel_access_token', 'test-token');
        config()->set('services.line.retry_times', 1);
        config()->set('services.line.retry_sleep_ms', 0);

        $svgPath = 'articles/2026/thai-goverment-lottery-202605first/cover.svg';
        Storage::disk('public')->put($svgPath, '<svg></svg>');

        $article = Article::create([
            'title' => 'ตรวจหวย 1 พ.ค. 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => 'test',
            'cover_image_square_path' => $svgPath,
            'is_published' => true,
            'is_line_broadcasted' => false,
        ]);

        $manager = $this->createManager();

        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response(['message' => 'error'], 500),
        ]);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.broadcast-line', $article), [
                'manual_image_url' => Storage::disk('public')->url($svgPath),
                'confirmation' => 'confirm',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('broadcast');

        $this->assertFalse($article->fresh()->is_line_broadcasted);
    }

    public function test_broadcast_line_requires_typing_confirm(): void
    {
        Http::fake();

        $article = Article::create([
            'title' => 'ทดสอบ Broadcast ต้องพิมพ์ confirm',
            'slug' => 'broadcast-confirm-required',
            'content' => 'test',
            'is_published' => true,
            'is_line_broadcasted' => false,
        ]);

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.broadcast-line', $article), [
                'confirmation' => 'yes',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('broadcast');

        $this->assertFalse($article->fresh()->is_line_broadcasted);
        Http::assertNothingSent();
    }

    public function test_broadcast_line_omits_svg_image_on_success(): void
    {
        Storage::fake('public');
        config()->set('services.line.channel_access_token', 'test-token');
        config()->set('services.line.retry_times', 1);
        config()->set('services.line.retry_sleep_ms', 0);

        $svgPath = 'articles/2026/thai-goverment-lottery-202605first/cover.svg';
        Storage::disk('public')->put($svgPath, '<svg></svg>');

        $article = Article::create([
            'title' => 'ตรวจหวย 1 พ.ค. 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => 'test',
            'cover_image_square_path' => $svgPath,
            'is_published' => true,
            'is_line_broadcasted' => false,
        ]);

        $manager = $this->createManager();

        Http::fake([
            'https://api.line.me/v2/bot/message/broadcast' => Http::response([], 200),
        ]);

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.broadcast-line', $article), [
                'manual_image_url' => Storage::disk('public')->url($svgPath),
                'confirmation' => 'confirm',
            ])
            ->assertRedirect()
            ->assertSessionHas('status_message');

        $this->assertTrue($article->fresh()->is_line_broadcasted);

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.line.me/v2/bot/message/broadcast') {
                return false;
            }
            $messages = $request['messages'] ?? [];
            return count($messages) === 1 && ($messages[0]['type'] ?? '') === 'text';
        });
    }

    public function test_custom_lottery_article_renders_prize_table_checker_footer_near_first_and_og_type(): void
    {
        config()->set('services.lottery.article_footer', 'อัปเดตล่าสุด {updated_at} น. งวด {thai_draw_date}');

        $result = LotteryResult::create([
            'draw_date' => '2026-05-01',
            'source_draw_date' => '2026-05-01',
            'is_complete' => true,
            'fetched_at' => Carbon::create(2026, 5, 1, 16, 15, 0, 'Asia/Bangkok'),
        ]);
        $result->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '000000']);
        $result->prizes()->create(['position' => 1, 'prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '111']);
        $result->prizes()->create(['position' => 2, 'prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '222']);
        $result->prizes()->create(['position' => 3, 'prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '333']);
        $result->prizes()->create(['position' => 4, 'prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '444']);
        $result->prizes()->create(['position' => 5, 'prize_name' => 'เลขท้าย 2 ตัว', 'prize_number' => '55']);

        $article = Article::create([
            'title' => 'ตรวจหวย 1 พ.ค. 2569',
            'slug' => 'thai-goverment-lottery-202605first',
            'content' => '<p>คำแนะนำเพิ่มเติมจากแอดมิน</p>',
            'cover_image_landscape_path' => 'articles/2026/thai-goverment-lottery-202605first/landscape.png',
            'is_published' => true,
            'published_at' => Carbon::create(2026, 5, 1, 16, 0, 0, 'Asia/Bangkok'),
        ]);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertSee('คำแนะนำเพิ่มเติมจากแอดมิน')
            ->assertDontSee('class="article-lottery"', false)
            ->assertSee('lottery-checker-form', false)
            ->assertSee('คุณไม่ถูกรางวัลในงวดนี้ พยายามใหม่อีกครั้งในงวดหน้านะคะ')
            ->assertDontSee('คู่กับเบอร์มงคล')
            ->assertDontSee('💸')
            ->assertSee('อัปเดตล่าสุด 01/05/2026 16:15 น. งวด 1 พฤษภาคม 2569')
            ->assertSee('999999 000001')
            ->assertSee('property="og:image:type" content="image/png"', false);
    }

    public function test_lottery_checker_wraps_around_near_first_prize_for_000000_and_999999(): void
    {
        $resultZero = LotteryResult::create(['draw_date' => '2026-07-01', 'is_complete' => true]);
        $resultZero->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '000000']);

        $this->postJson(route('lottery.check'), [
            'number' => '999999',
            'lottery_result_id' => $resultZero->id,
        ])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลข้างเคียงรางวัลที่ 1']);

        $resultNine = LotteryResult::create(['draw_date' => '2026-07-16', 'is_complete' => true]);
        $resultNine->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '999999']);

        $this->postJson(route('lottery.check'), [
            'number' => '000000',
            'lottery_result_id' => $resultNine->id,
        ])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลข้างเคียงรางวัลที่ 1']);
    }

    public function test_auto_gen_lottery_creates_svg_covers_and_renders_prize_table(): void
    {
        Storage::fake('public');
        Carbon::setTestNow(Carbon::create(2026, 5, 1, 16, 0, 0, 'Asia/Bangkok'));

        $this->mock(LineLotteryNotifier::class, function ($mock) {
            $mock->shouldIgnoreMissing();
        });
        $this->mock(\App\Services\LineNotifier::class, function ($mock) {
            $mock->shouldIgnoreMissing();
        });

        Http::fake([
            'https://www.glo.or.th/api/lottery/getLatestLottery*' => Http::response($this->completePayload('01/05/2569'), 200),
        ]);

        $result = LotteryResult::create([
            'draw_date' => '2026-05-01',
            'source_draw_date' => '2026-05-01',
            'is_complete' => true,
            'fetched_at' => now(),
        ]);
        $result->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '123456']);

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.auto-gen-lottery'))
            ->assertRedirect(route('admin.articles'));

        $article = Article::where('slug', 'thai-goverment-lottery-202605first')->firstOrFail();
        $this->assertStringEndsWith('.svg', (string) $article->cover_image_landscape_path);
        Storage::disk('public')->assertExists((string) $article->cover_image_landscape_path);

        $this->get(route('articles.show', $article->slug))
            ->assertOk()
            ->assertDontSee('class="article-lottery"', false)
            ->assertSee('lottery-checker-form', false);
    }

    public function test_line_group_popup_and_status_reflect_test_mode_state(): void
    {
        config()->set('services.line.channel_access_token', 'test-token');
        config()->set('services.line.group_id', 'C-real-group');
        config()->set('services.line.admin_user_id', 'U-admin-only');
        config()->set('services.line.retry_sleep_ms', 0);

        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);

        $article = Article::create([
            'title' => 'บทความทดสอบโหมด LINE',
            'slug' => 'line-mode-popup-test',
            'excerpt' => 'รายละเอียดสั้นๆ',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
        ]);

        $manager = $this->createManager();

        // 1. Test mode ON
        config()->set('services.line.test_mode', true);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles'))
            ->assertOk()
            ->assertSee('ขณะนี้เปิดโหมดทดสอบอยู่')
            ->assertSee('เห็นคนเดียว ไม่ใช่ Broadcast');

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-line', $article))
            ->assertRedirect()
            ->assertSessionHas(
                'status_message',
                'ส่งทดสอบผ่าน LINE OA เข้าแชทส่วนตัวเรียบร้อยแล้ว ✅ (เห็นคนเดียว ไม่ใช่ Broadcast และยังไม่ส่งเข้ากลุ่ม)'
            );

        // 2. Test mode OFF
        config()->set('services.line.test_mode', false);

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles'))
            ->assertOk()
            ->assertSee('ยืนยันส่งบทความนี้เข้ากลุ่ม LINE?')
            ->assertDontSee('ขณะนี้เปิดโหมดทดสอบอยู่');

        $this->withSession($this->managerSession($manager))
            ->post(route('admin.articles.share-line', $article))
            ->assertRedirect()
            ->assertSessionHas('status_message', 'ส่งบทความเข้ากลุ่ม LINE เรียบร้อยแล้ว ✅');
    }

    public function test_admin_articles_broadcast_button_is_enabled_with_confirmation(): void
    {
        $article = Article::create([
            'title' => 'บทความทดสอบเปิดปุ่ม Broadcast',
            'slug' => 'enabled-broadcast-button-test',
            'excerpt' => 'รายละเอียดสั้นๆ',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'is_line_broadcasted' => false,
        ]);

        $broadcastedArticle = Article::create([
            'title' => 'บทความที่ Broadcast ไปแล้ว',
            'slug' => 'already-broadcasted-button-test',
            'excerpt' => 'รายละเอียดสั้นๆ',
            'content' => '<p>เนื้อหา</p>',
            'is_published' => true,
            'is_line_broadcasted' => true,
        ]);

        $manager = $this->createManager();

        $this->withSession($this->managerSession($manager))
            ->get(route('admin.articles'))
            ->assertOk()
            ->assertSee('Broadcast LINE OA (ผู้ติดตามทั้งหมด)')
            ->assertSee(route('admin.articles.broadcast-line', $article), false)
            ->assertSee('onsubmit="return handleShareConfirmSubmit(event, this)"', false)
            ->assertSee('data-confirm-channel="LINE Official (Broadcast ผู้ติดตามทั้งหมด)"', false)
            ->assertSee('Broadcast แล้ว')
            ->assertDontSee('title="ปิดใช้งานชั่วคราว"', false)
            ->assertDontSee(route('admin.articles.broadcast-line', $broadcastedArticle), false);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
