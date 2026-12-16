<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class QueenMotherRemembranceArticleSeeder extends Seeder
{
    public const SLUG = 'queen-mother-remembrance';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/queen-mother-remembrance/queen-mother-remembrance_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/queen-mother-remembrance/queen-mother-remembrance.png';

    public function run(): void
    {
        $this->syncImagesToPublicDisk();

        if (! Schema::hasTable('articles')) {
            return;
        }

        $author = User::query()->whereIn('role', [User::ROLE_MANAGER, User::ROLE_ADMIN])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);

        foreach ([
            'author_user_id',
            'layout_type',
            'is_auto_line_broadcast',
            'fb_post_message',
            'line_broadcast_message',
            'line_broadcast_bubbles',
            'cover_image_landscape_path',
            'cover_image_square_path',
            'meta_description',
            'keywords',
        ] as $column) {
            if (! Schema::hasColumn('articles', $column)) {
                unset($payload[$column]);
            }
        }

        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            unset($payload['layout_type'], $payload['is_published'], $payload['is_pinned'], $payload['is_line_broadcasted']);
            $existing->update($payload);
        } else {
            Article::query()->create($payload);
        }
    }

    public function syncImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/articles/queen-mother-remembrance/queen-mother-remembrance_cover.png'),
            self::COVER_SQUARE_PATH => public_path('images/articles/queen-mother-remembrance/queen-mother-remembrance.png'),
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
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorUserId = null): array
    {
        $publishedAt = Carbon::create(2026, 12, 16, 9, 49, 0, 'Asia/Bangkok')->setTimezone(config('app.timezone'));
        $alreadyPastSchedule = Carbon::now('Asia/Bangkok')->greaterThanOrEqualTo(
            Carbon::create(2026, 12, 16, 9, 49, 0, 'Asia/Bangkok')
        );

        return [
            'title' => 'สถิตในดวงใจตราบนิจนิรันดร์ น้อมรำลึกในพระมหากรุณาธิคุณ สมเด็จพระบรมราชชนนีพันปีหลวง',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ สมเด็จพระนางเจ้าสิริกิติ์ พระบรมราชินีนาถ พระบรมราชชนนีพันปีหลวง สถิตในดวงใจพสกนิกรชาวไทยตราบนิจนิรันดร์',
            'fb_post_message' => "สถิตในดวงใจตราบนิจนิรันดร์\nน้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้\nสมเด็จพระนางเจ้าสิริกิติ์ พระบรมราชินีนาถ พระบรมราชชนนีพันปีหลวง\n\nด้วยเกล้าด้วยกระหม่อม ขอเดชะ\nข้าพระพุทธเจ้า คณะผู้บริหารและทีมงาน Supernumber\n\n#น้อมรำลึกในพระมหากรุณาธิคุณ #สมเด็จพระบรมราชชนนีพันปีหลวง #สถิตในดวงใจตราบนิจนิรันดร์ #Supernumber",
            'line_broadcast_message' => null,
            'line_broadcast_bubbles' => [
                [
                    'type' => 'image',
                    'source' => 'cover_square',
                ],
                [
                    'type' => 'text',
                    'text' => "สถิตในดวงใจตราบนิจนิรันดร์\nน้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้\nสมเด็จพระนางเจ้าสิริกิติ์ พระบรมราชินีนาถ พระบรมราชชนนีพันปีหลวง\n\nด้วยเกล้าด้วยกระหม่อม ขอเดชะ\nข้าพระพุทธเจ้า คณะผู้บริหารและทีมงาน Supernumber",
                ],
            ],
            'content' => <<<'HTML'
<p><strong>สถิตในดวงใจตราบนิจนิรันดร์</strong></p>

<p>น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ <strong>สมเด็จพระนางเจ้าสิริกิติ์ พระบรมราชินีนาถ พระบรมราชชนนีพันปีหลวง</strong> ด้วยสำนึกในพระมหากรุณาธิคุณที่ทรงบำเพ็ญพระราชกรณียกิจนานัปการเพื่อประโยชน์สุขแห่งปวงพสกนิกรชาวไทยเสมอมา</p>

<h2>พระมหากรุณาธิคุณอันเปี่ยมล้นต่อพสกนิกรชาวไทย</h2>

<p>ตลอดระยะเวลาอันยาวนาน ทรงอุทิศพระวรกายและพระสติปัญญาในการบำบัดทุกข์บำรุงสุขแก่ราษฎรทั่วทุกภูมิภาคของประเทศ ทรงริเริ่มและส่งเสริมโครงการอันเนื่องมาจากพระราชดำริมากมาย ทั้งด้านศิลปาชีพ การอนุรักษ์ทรัพยากรธรรมชาติและสิ่งแวดล้อม ตลอดจนการสืบสานศิลปวัฒนธรรมไทยอันทรงคุณค่าให้คงอยู่คู่แผ่นดิน</p>

<p>พระราชจริยวัตรอันงดงามและน้ำพระราชหฤทัยอันเปี่ยมด้วยพระเมตตา จะยังคงสถิตอยู่ในดวงใจของปวงชนชาวไทยตราบนิจนิรันดร์</p>

<blockquote>
<p>ด้วยเกล้าด้วยกระหม่อม<br>
ข้าพระพุทธเจ้า คณะผู้บริหารและทีมงาน Supernumber</p>
</blockquote>
HTML,
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'meta_description' => 'น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ สมเด็จพระนางเจ้าสิริกิติ์ พระบรมราชินีนาถ พระบรมราชชนนีพันปีหลวง สถิตในดวงใจตราบนิจนิรันดร์',
            'keywords' => 'สถิตในดวงใจตราบนิจนิรันดร์, น้อมรำลึกในพระมหากรุณาธิคุณ, สมเด็จพระบรมราชชนนีพันปีหลวง',
            'is_published' => $alreadyPastSchedule,
            'is_pinned' => false,
            'is_auto_post' => true,
            'is_auto_line_broadcast' => true,
            'is_line_broadcasted' => $alreadyPastSchedule,
            'notified_at' => $alreadyPastSchedule ? $publishedAt : null,
            'published_at' => $publishedAt,
            'author_user_id' => $authorUserId,
        ];
    }
}
