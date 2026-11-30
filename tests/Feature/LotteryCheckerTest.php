<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\LotteryResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LotteryCheckerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lottery_checker_validations(): void
    {
        $response = $this->postJson(route('lottery.check'), []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['number', 'lottery_result_id']);

        $response = $this->postJson(route('lottery.check'), [
            'number' => '12345',
            'lottery_result_id' => 9999
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['number', 'lottery_result_id']);

        $response = $this->postJson(route('lottery.check'), [
            'number' => '12345a',
            'lottery_result_id' => 9999
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['number', 'lottery_result_id']);
    }

    public function test_lottery_checker_winning_scenarios(): void
    {
        $result = LotteryResult::create([
            'draw_date' => '2026-06-01',
            'is_complete' => true,
        ]);

        $result->prizes()->create([
            'position' => 0,
            'prize_name' => 'รางวัลที่ 1',
            'prize_number' => '173770',
        ]);

        $result->prizes()->create([
            'position' => 1,
            'prize_name' => 'เลขหน้า 3 ตัว',
            'prize_number' => '415',
        ]);

        $result->prizes()->create([
            'position' => 2,
            'prize_name' => 'เลขหน้า 3 ตัว',
            'prize_number' => '848',
        ]);

        $result->prizes()->create([
            'position' => 3,
            'prize_name' => 'เลขท้าย 3 ตัว',
            'prize_number' => '410',
        ]);

        $result->prizes()->create([
            'position' => 4,
            'prize_name' => 'เลขท้าย 3 ตัว',
            'prize_number' => '938',
        ]);

        $result->prizes()->create([
            'position' => 5,
            'prize_name' => 'เลขท้าย 2 ตัว',
            'prize_number' => '95',
        ]);

        // 1. Test 1st prize win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '173770',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $response->assertJsonFragment(['name' => 'รางวัลที่ 1']);

        // 2. Test near 1st prize win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '173769',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $response->assertJsonFragment(['name' => 'รางวัลข้างเคียงรางวัลที่ 1']);

        // 3. Test front 3-digit win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '415999',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $response->assertJsonFragment(['name' => 'รางวัลเลขหน้า 3 ตัว']);

        // 4. Test back 3-digit win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '111410',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $response->assertJsonFragment(['name' => 'รางวัลเลขท้าย 3 ตัว']);

        // 5. Test back 2-digit win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '111195',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $response->assertJsonFragment(['name' => 'รางวัลเลขท้าย 2 ตัว']);

        // 6. Test multiple wins (e.g. front 3-digit AND back 2-digit)
        $response = $this->postJson(route('lottery.check'), [
            'number' => '415195',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', true);
        $this->assertCount(2, $response->json('results'));

        // 7. Test no win
        $response = $this->postJson(route('lottery.check'), [
            'number' => '123456',
            'lottery_result_id' => $result->id
        ]);
        $response->assertStatus(200);
        $response->assertJsonPath('won', false);
        $this->assertCount(0, $response->json('results'));
    }

    public function test_lottery_checker_matches_second_third_fourth_and_fifth_prizes_from_source_payload(): void
    {
        $result = LotteryResult::create([
            'draw_date' => '2026-11-16',
            'is_complete' => true,
            'source_payload' => [
                'status' => true,
                'response' => [
                    'date' => '2026-11-16',
                    'data' => [
                        'first' => ['price' => '6000000.00', 'number' => [['round' => 1, 'value' => '645654']]],
                        'second' => ['price' => '200000.00', 'number' => [
                            ['round' => 1, 'value' => '552438'],
                            ['round' => 2, 'value' => '071470'],
                        ]],
                        'third' => ['price' => '80000.00', 'number' => [
                            ['round' => 1, 'value' => '372354'],
                            ['round' => 3, 'value' => '697152'],
                        ]],
                        'fourth' => ['price' => '40000.00', 'number' => [
                            ['round' => 1, 'value' => '044722'],
                        ]],
                        'fifth' => ['price' => '20000.00', 'number' => [
                            ['round' => 1, 'value' => '000698'],
                            ['round' => 2, 'value' => '938106'],
                        ]],
                        'last3f' => ['price' => '4000.00', 'number' => [['round' => 1, 'value' => '938'], ['round' => 2, 'value' => '101']]],
                        'last3b' => ['price' => '4000.00', 'number' => [['round' => 1, 'value' => '106'], ['round' => 2, 'value' => '782']]],
                        'last2' => ['price' => '2000.00', 'number' => [['round' => 1, 'value' => '06']]],
                    ],
                ],
            ],
        ]);

        $result->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '645654']);
        $result->prizes()->create(['position' => 1, 'prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '938']);
        $result->prizes()->create(['position' => 2, 'prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '101']);
        $result->prizes()->create(['position' => 3, 'prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '106']);
        $result->prizes()->create(['position' => 4, 'prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '782']);
        $result->prizes()->create(['position' => 5, 'prize_name' => 'เลขท้าย 2 ตัว', 'prize_number' => '06']);

        // 2nd prize (including leading zero)
        $this->postJson(route('lottery.check'), ['number' => '071470', 'lottery_result_id' => $result->id])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 2', 'reward' => '200,000 บาท']);

        // 3rd prize (exact repro from user screenshot: 697152)
        $this->postJson(route('lottery.check'), ['number' => '697152', 'lottery_result_id' => $result->id])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 3', 'reward' => '80,000 บาท']);

        // 4th prize
        $this->postJson(route('lottery.check'), ['number' => '044722', 'lottery_result_id' => $result->id])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 4', 'reward' => '40,000 บาท']);

        // 5th prize
        $this->postJson(route('lottery.check'), ['number' => '000698', 'lottery_result_id' => $result->id])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 5', 'reward' => '20,000 บาท']);

        // Combined win: 5th prize + front 3 + back 3 + last 2
        $combined = $this->postJson(route('lottery.check'), ['number' => '938106', 'lottery_result_id' => $result->id]);
        $combined->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 5'])
            ->assertJsonFragment(['name' => 'รางวัลเลขหน้า 3 ตัว'])
            ->assertJsonFragment(['name' => 'รางวัลเลขท้าย 3 ตัว'])
            ->assertJsonFragment(['name' => 'รางวัลเลขท้าย 2 ตัว']);
        $this->assertCount(4, $combined->json('results'));
    }

    public function test_lottery_checker_displays_draw_date_and_allows_switching_draws(): void
    {
        $olderDraw = LotteryResult::create([
            'draw_date' => '2026-11-01',
            'source_draw_date' => '2026-11-01',
            'is_complete' => true,
            'source_payload' => [
                'response' => [
                    'data' => [
                        'third' => ['number' => [['round' => 1, 'value' => '111222']]],
                    ],
                ],
            ],
        ]);
        $olderDraw->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '100000']);

        $currentDraw = LotteryResult::create([
            'draw_date' => '2026-11-16',
            'source_draw_date' => '2026-11-16',
            'is_complete' => true,
            'source_payload' => [
                'response' => [
                    'data' => [
                        'third' => ['number' => [['round' => 1, 'value' => '697152']]],
                    ],
                ],
            ],
        ]);
        $currentDraw->prizes()->create(['position' => 0, 'prize_name' => 'รางวัลที่ 1', 'prize_number' => '645654']);

        $article = Article::create([
            'title' => 'ตรวจหวยรัฐบาล งวดประจำวันที่ 16 พฤศจิกายน 2569',
            'slug' => 'thai-goverment-lottery-202611second',
            'content' => '<p>รายงานผลสลากกินแบ่งรัฐบาล</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('articles.show', $article->slug));
        $response->assertOk()
            ->assertSee('id="lottery-draw-select"', false)
            ->assertSee('งวดประจำวันที่')
            ->assertSeeInOrder(['16 พฤศจิกายน 2569', '1 พฤศจิกายน 2569'])
            ->assertSee('value="' . $currentDraw->id . '" selected', false);

        // Switching to the older draw checks against the older draw's prizes
        $this->postJson(route('lottery.check'), ['number' => '111222', 'lottery_result_id' => $olderDraw->id])
            ->assertOk()
            ->assertJsonPath('won', true)
            ->assertJsonFragment(['name' => 'รางวัลที่ 3']);

        $this->postJson(route('lottery.check'), ['number' => '111222', 'lottery_result_id' => $currentDraw->id])
            ->assertOk()
            ->assertJsonPath('won', false);
    }
}
