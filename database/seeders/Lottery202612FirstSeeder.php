<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\LotteryResult;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class Lottery202612FirstSeeder extends Seeder
{
    public const SLUG = 'thai-goverment-lottery-202612first';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/thai-goverment-lottery-202612first/thai-goverment-lottery-202612first_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/thai-goverment-lottery-202612first/thai-goverment-lottery-202612first.png';

    public const NEXT_COVER_LANDSCAPE_PATH = 'articles/2026/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_cover.png';

    public const NEXT_RESULT_BLANK_PATH = 'articles/2026/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_result_blank.png';

    public function run(): void
    {
        $this->syncImagesToPublicDisk();

        if (! Schema::hasTable('lottery_results') || ! Schema::hasTable('lottery_result_prizes')) {
            return;
        }

        $drawDate = '2026-12-01';
        $result = LotteryResult::query()
            ->whereDate('draw_date', $drawDate)
            ->first() ?? new LotteryResult(['draw_date' => $drawDate]);

        $result->source_draw_date = $drawDate;
        $result->source_draw_date_text = $drawDate;
        $result->is_complete = true;
        $result->fetched_at = Carbon::create(2026, 12, 1, 16, 0, 0, 'Asia/Bangkok');
        $result->save();

        $prizes = self::prizes();
        DB::transaction(function () use ($result, $prizes): void {
            $result->prizes()->delete();
            foreach ($prizes as $index => $row) {
                $result->prizes()->create([
                    'position' => $index,
                    'prize_name' => $row['prize_name'],
                    'prize_number' => $row['prize_number'],
                ]);
            }
        });

        if (! Schema::hasTable('articles')) {
            return;
        }

        $payload = self::articlePayload();
        foreach (['cover_image_landscape_path', 'cover_image_square_path'] as $column) {
            if (! Schema::hasColumn('articles', $column)) {
                unset($payload[$column]);
            }
        }

        $article = Article::query()->where('slug', self::SLUG)->first();
        if ($article) {
            $article->update($payload);
        } else {
            $article = Article::query()->create($payload);
        }

        if (Schema::hasTable('article_plans')) {
            ArticlePlan::query()
                ->whereDate('publish_date', $drawDate)
                ->where('is_lottery', true)
                ->update([
                    'article_id' => $article->id,
                    'status' => ArticlePlan::STATUS_DONE,
                ]);
        }
    }

    public function syncImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/articles/thai-goverment-lottery-202612first/thai-goverment-lottery-202612first_cover.png'),
            self::COVER_SQUARE_PATH => public_path('images/articles/thai-goverment-lottery-202612first/thai-goverment-lottery-202612first.png'),
            self::NEXT_COVER_LANDSCAPE_PATH => public_path('images/articles/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_cover.png'),
            self::NEXT_RESULT_BLANK_PATH => public_path('images/articles/thai-goverment-lottery-202612second/thai-goverment-lottery-202612second_result_blank.png'),
        ];

        $disk = Storage::disk('public');

        foreach ($files as $target => $source) {
            if (! is_file($source)) {
                continue;
            }

            $contents = file_get_contents($source);
            if ($contents === false) {
                continue;
            }

            $disk->put($target, $contents);
        }
    }

    /**
     * @return array<int, array{prize_name: string, prize_number: string}>
     */
    public static function prizes(): array
    {
        return [
            ['prize_name' => 'รางวัลที่ 1', 'prize_number' => '272375'],
            ['prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '276'],
            ['prize_name' => 'เลขหน้า 3 ตัว', 'prize_number' => '866'],
            ['prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '417'],
            ['prize_name' => 'เลขท้าย 3 ตัว', 'prize_number' => '792'],
            ['prize_name' => 'เลขท้าย 2 ตัว', 'prize_number' => '83'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(): array
    {
        $content = "รายงานผลสลากกินแบ่งรัฐบาล งวดวันที่ 01/12/2026<br>";
        foreach (self::prizes() as $prize) {
            $content .= "{$prize['prize_name']}: <strong>{$prize['prize_number']}</strong><br>";
        }

        return [
            'title' => 'ตรวจหวยรัฐบาล งวดประจำวันที่ 1 ธันวาคม 2569 ผลสลากกินแบ่งรัฐบาล',
            'slug' => self::SLUG,
            'content' => $content,
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'is_published' => true,
            'is_auto_post' => false,
            'published_at' => Carbon::create(2026, 12, 1, 16, 0, 0, 'Asia/Bangkok'),
        ];
    }
}
