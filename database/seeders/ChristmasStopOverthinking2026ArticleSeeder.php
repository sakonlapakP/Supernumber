<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ChristmasStopOverthinking2026ArticleSeeder extends Seeder
{
    public const SLUG = 'christmas-stop-overthinking-2026';

    public const PUBLISH_DATE = '2026-12-25';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/christmas-stop-overthinking-2026/christmas-stop-overthinking-2026_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/christmas-stop-overthinking-2026/christmas-stop-overthinking-2026.png';

    public function run(): void
    {
        $this->syncCoverImagesToPublicDisk();

        $author = User::query()->whereIn('role', ['manager', 'admin'])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);
        if (! Schema::hasColumn('articles', 'author_id')) {
            unset($payload['author_id']);
        }

        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            unset($payload['is_published'], $payload['is_auto_post'], $payload['is_pinned'], $payload['is_line_broadcasted']);
            $existing->update($payload);
            $article = $existing->fresh();
        } else {
            $article = Article::query()->create($payload);
        }

        $plan = ArticlePlan::query()
            ->whereDate('publish_date', self::PUBLISH_DATE)
            ->first();

        if ($plan) {
            $plan->update([
                'type' => 'Seasonal',
                'topic' => 'สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:09',
                'type' => 'Seasonal',
                'topic' => 'สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/christmas_stop_overthinking_2026_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/christmas_stop_overthinking_2026_square.png'),
        ];

        foreach ($files as $target => $source) {
            if (! is_file($source)) {
                continue;
            }

            $bytes = (string) file_get_contents($source);
            Storage::disk('public')->put($target, $bytes);

            $publicMirror = public_path('storage/' . $target);
            if (! is_link(public_path('storage'))) {
                $dir = dirname($publicMirror);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @file_put_contents($publicMirror, $bytes);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'สุขสันต์วันคริสต์มาส กับเบอร์ดี เลิกคิดมาก',
            'slug' => self::SLUG,
            'excerpt' => 'ต้อนรับเทศกาลคริสต์มาส 2026 ด้วยใจที่เบาสบาย เช็กเลข 5 และ 50 ในเบอร์มือถือที่อาจทำให้คิดเยอะ พร้อมวิธีเติมเลข 6 และเลข 3 เพื่อความสมดุล',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Ultra-detailed 16:9 luxury festive Christmas cover featuring rich deep crimson velvet, lush evergreen pine branches with red holly berries, warm champagne gold ornaments, glowing fairy light bokeh, golden sparkles, and neatly wrapped gift boxes with centered 3D metallic gold and festive red Thai typography reading "สุขสันต์วันคริสต์มาส", generous safe margins, editorial studio quality, no watermark, no extra text.',
                'square_prompt' => 'Ultra-detailed 1:1 luxury festive Christmas cover featuring rich deep crimson velvet, lush evergreen pine branches with red holly berries, warm champagne gold ornaments, glowing fairy light bokeh, golden sparkles, and neatly wrapped gift boxes with centered 3D metallic gold and festive red Thai typography reading "สุขสันต์วันคริสต์มาส", generous safe margins, editorial studio quality, no watermark, no extra text.',
            ],
            'meta_description' => 'สุขสันต์วันคริสต์มาส 2026 กับเบอร์ดี เลิกคิดมาก รู้ทันพลังเลข 5 และเลข 50 ลงท้ายที่ทำให้คิดเยอะ ฟุ้งซ่าน พร้อมแนวทางผสมเลข 6 และเลข 3 ให้ชีวิตสมดุลโดย Supernumber',
            'keywords' => 'วันคริสต์มาส 2026, เบอร์ดี เลิกคิดมาก, เลข 5 ในเบอร์มือถือ, เลข 50 ลงท้าย, เบอร์มงคล, supernumber',
            'lsi_keywords' => 'สุขสันต์วันคริสต์มาส, แก้อาการคิดมาก, พลังตัวเลข 5, คู่เลข 50, เลข 6 เสริมความสุข, เลข 3 เสริมความกล้าตัดสินใจ, จัดวางเบอร์มงคล, วิเคราะห์เบอร์มือถือฟรี, เปลี่ยนเบอร์มงคล, อ.พี่จิมมี่',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2026, 12, 25, 9, 9, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<p>เข้าสู่ช่วงเทศกาลแห่งความสุขส่งท้ายปี <strong>สุขสันต์วันคริสต์มาส 2026</strong> หลายท่านอาจกำลังอยากให้ของขวัญตัวเองด้วยความสบายใจ ปล่อยวางความกังวล และเริ่มต้นปีใหม่ด้วยพลังบวก แต่รู้หรือไม่ว่า ตัวเลขบางตัวในเบอร์โทรศัพท์มือถือที่เราใช้อยู่ทุกวัน อาจเป็นส่วนหนึ่งที่ส่งผลให้เราคิดวนซ้ำและเครียดง่ายกว่าปกติ</p>

<h2>1. ไม่ควรมีเลข 5 อยู่ในเบอร์มากเกินไป</h2>
<p>ตามหลักศาสตร์ตัวเลข <strong>เลข 5</strong> คือตัวแทนของสติปัญญา เหตุผล และการไตร่ตรอง หากมีในปริมาณที่พอเหมาะจะช่วยให้รอบคอบและมีผู้ใหญ่เมตตา แต่หากมีเลข 5 อยู่ในเบอร์มากเกินไป จะส่งผลให้กลายเป็นคนคิดเยอะ คิดซับซ้อน ลังเลในการตัดสินใจ และแบกรับความกังวลไว้กับตัวเองมากเกินจำเป็น</p>

<h2>2. ไม่ควรมีเลข 50 ลงท้ายเบอร์</h2>
<p>ตำแหน่งท้ายเบอร์ถือเป็นจุดสรุปพลังงานของเบอร์โทรศัพท์ หากวาง <strong>เลข 50</strong> ไว้ท้ายเบอร์ พลังของเลข 0 จะขยายความคิดและจินตนาการของเลข 5 ให้ฟุ้งกระจาย ส่งผลให้คิดมาก ฟุ้งซ่าน วิตกกังวลกับเรื่องที่ยังไม่เกิดขึ้น และพักผ่อนทางความคิดได้ยาก</p>

<h2>3. ลดปริมาณเลข 5 ลง แล้วผสมเลข 6 และเลข 3 เพื่อความสมดุล</h2>
<p>หากต้องการให้เบอร์โทรศัพท์ช่วยเสริมความผ่อนคลาย สดใส และกล้าลงมือทำ แนะนำให้ปรับสัดส่วนตัวเลขในเบอร์ให้สมดุลมากขึ้น:</p>
<ul>
    <li><strong>ลดจำนวนเลข 5 ให้พอดี:</strong> เก็บไว้เพียงระดับที่ช่วยเรื่องสติและเหตุผล ไม่ให้ถ่วงความสบายใจ</li>
    <li><strong>เติมเลข 6 (เสน่ห์และความสุข):</strong> ช่วยเปิดรับความรื่นรมย์ ความสดใส ความอบอุ่นในความสัมพันธ์ และดึงดูดโอกาสทางการเงิน</li>
    <li><strong>เติมเลข 3 (พลังและความเด็ดขาด):</strong> ช่วยให้กล้าคิด กล้าตัดสินใจ ลงมือทำได้จริง ไม่ติดอยู่กับความลังเล</li>
</ul>

<h2>มอบของขวัญวันคริสต์มาสให้ตัวเองด้วยการเช็กเบอร์</h2>
<p>คริสต์มาสปีนี้ ลองตรวจเช็กเบอร์ปัจจุบันของคุณได้ฟรีที่ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> เพื่อดูว่ามีจุดไหนที่ทำให้เหนื่อยใจหรือคิดมากเกินไปหรือไม่ พร้อมปรึกษาการเลือกเบอร์มงคลที่สมดุลกับตัวคุณโดยตรงได้ที่ LINE: <strong>@supernumber</strong> หรือโทร <strong>096-323-2656, 096-323-2665</strong></p>
HTML;
    }
}
