<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class NewYear2570ArticleSeeder extends Seeder
{
    public const SLUG = 'new-year-blessings-2570';

    public const PUBLISH_DATE = '2027-01-01';

    public const COVER_LANDSCAPE_PATH = 'images/new_year_2570_landscape.png';

    public const COVER_SQUARE_PATH = 'images/new_year_2570_square.png';

    public function run(): void
    {
        $this->syncCoverImagesToPublicDisk();

        $author = User::query()->whereIn('role', ['manager', 'admin'])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);
        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            // Preserve live publish state if the scheduled publisher already ran.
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
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:00',
                'type' => 'หวย/สำคัญ',
                'topic' => 'วันขึ้นปีใหม่',
                'is_lottery' => true,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    /**
     * Ensure both branded cover images exist on the public disk so
     * asset('storage/' . $path) resolves cleanly in every environment.
     */
    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/new_year_2570_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/new_year_2570_square.png'),
        ];

        foreach ($files as $target => $source) {
            if (is_file($source) && ! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, (string) file_get_contents($source));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'สุขสันต์วันปีใหม่ 2570',
            'slug' => self::SLUG,
            'excerpt' => 'สุขสันต์วันขึ้นปีใหม่ พ.ศ. 2570 (ค.ศ. 2027) ขอส่งความปรารถนาดี คำอวยพรอันอบอุ่น และบทกลอนความหมายดีเพื่อมอบความสุขและกำลังใจแด่ทุกท่านตลอดปีใหม่นี้',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Ultra-luxury New Year 2027 editorial centerpiece on deep dark espresso brown background: vintage ornate 24k gold pocket watch with Roman numerals flanked symmetrically by champagne-gold fireworks, golden stardust, and glowing Thai sky lanterns, with metallic champagne-gold serif 2027 numerals beneath, blended seamlessly onto the Supernumber landscape template (1582x994).',
                'square_prompt' => 'Ultra-luxury New Year 2027 editorial centerpiece on deep dark espresso brown background: centered ornate vintage 24k gold pocket watch with Roman numerals encircled by champagne-gold fireworks, sparkles, and warm bokeh, with metallic champagne-gold serif 2027 numerals beneath, blended seamlessly onto the Supernumber square template (1254x1254).',
            ],
            'meta_description' => 'สุขสันต์วันปีใหม่ 2570 รวมคำอวยพรและบทกลอนสวัสดีปีใหม่ความหมายดี สำหรับส่งต่อความสุข รอยยิ้ม และกำลังใจแด่ครอบครัว เพื่อน และคนพิเศษตลอดปีใหม่นี้',
            'keywords' => 'สุขสันต์วันปีใหม่ 2570, สวัสดีปีใหม่ 2570, คำอวยพรปีใหม่ 2570, กลอนปีใหม่ 2570, อวยพรวันขึ้นปีใหม่',
            'lsi_keywords' => 'สวัสดีปีใหม่ 2027, คำอวยพรปีใหม่ครอบครัว, คำอวยพรปีใหม่ผู้ใหญ่, คำอวยพรปีใหม่เพื่อน, คำอวยพรปีใหม่ลูกค้า, กลอนสวัสดีปีใหม่, ส่งท้ายปีเก่าต้อนรับปีใหม่, ข้อความอวยพรปีใหม่, การ์ดอวยพรปีใหม่, ความสุขวันขึ้นปีใหม่',
            'is_published' => false,
            'is_pinned' => false,
            'is_auto_post' => true,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::parse(self::PUBLISH_DATE . ' 09:00:00', 'Asia/Bangkok'),
            'author_user_id' => $authorId,
        ];
    }

    private static function articleHtml(): string
    {
        return <<<'HTML'
<h2>สุขสันต์วันขึ้นปีใหม่ พ.ศ. 2570</h2>
<p>เนื่องในวารดิถีขึ้นปีใหม่ <strong>พ.ศ. 2570 (ค.ศ. 2027)</strong> ขอส่งมอบความสุข ความปรารถนาดี และกำลังใจอันอบอุ่นแด่ทุกท่าน ขอให้ปีใหม่นี้เป็นจุดเริ่มต้นของเรื่องราวดีๆ โอกาสใหม่ที่สดใส รอยยิ้มที่เปี่ยมความสุข และสุขภาพกายใจที่แข็งแรงในทุกๆ วัน</p>
<p>ช่วงเวลาแห่งการก้าวข้ามสู่ศักราชใหม่คือโอกาสอันงดงามที่จะได้ส่งต่อถ้อยคำแห่งความห่วงใยให้แก่ครอบครัว ญาติผู้ใหญ่ เพื่อนสนิท และคนสำคัญรอบข้าง เพื่อเติมเต็มพลังบวกให้กันและกันตลอดทั้งปี</p>

<h2>รวมคำอวยพรวันปีใหม่ 2570 ความหมายดี</h2>
<p>สามารถเลือกข้อความอวยพรปีใหม่ที่อบอุ่นและจริงใจ ไปปรับใช้ส่งต่อให้เหมาะสมกับผู้รับแต่ละกลุ่มดังนี้:</p>

<h3>คำอวยพรสำหรับครอบครัวและผู้ใหญ่</h3>
<ul>
<li>ในวารดิถีขึ้นปีใหม่ พ.ศ. 2570 ขออาราธนาคุณพระศรีรัตนตรัยและสิ่งศักดิ์สิทธิ์ทั้งหลาย โปรดดลบันดาลให้คุณพ่อคุณแม่และครอบครัวมีสุขภาพพลานามัยแข็งแรง ปราศจากโรคภัย และมีความสุขร่มเย็นตลอดปี</li>
<li>สวัสดีปีใหม่ 2570 ขอบพระคุณสำหรับความเมตตา คำแนะนำ และความรักความอบอุ่นที่มีให้เสมอมา ขอให้ท่านสุขกายสบายใจ อายุมั่นขวัญยืน และพบเจอแต่เรื่องราวที่น่ายินดีในทุกๆ วัน</li>
<li>ขอให้ปีใหม่นี้เป็นปีแห่งความสุขสงบของบ้านเรา เต็มไปด้วยรอยยิ้ม เสียงหัวเราะ และความรักความเข้าใจที่แน่นแฟ้นยิ่งขึ้นตลอดไป</li>
</ul>

<h3>คำอวยพรสำหรับเพื่อนสนิทและคนรัก</h3>
<ul>
<li>สุขสันต์วันปีใหม่ 2570 ขอให้ปีนี้ใจดีกับเธอในทุกๆ เรื่อง มีความสุขกับสิ่งที่ทำ ยิ้มได้กว้างกว่าปีที่ผ่านมา และมีพลังใจที่เข้มแข็งในทุกก้าวที่เลือกเดิน</li>
<li>ขอบคุณที่อยู่เคียงข้างและแบ่งปันเรื่องราวดีๆ ตลอดปีเก่า ขอให้ปีใหม่ 2027 นี้พาโอกาสดีๆ ผู้คนน่ารัก และความสำเร็จในแบบที่ตั้งใจเข้ามาในชีวิตอย่างเต็มเปี่ยม</li>
<li>ขอให้ทุกความเหนื่อยล้าจบลงพร้อมปีเก่า และขอให้เช้าวันใหม่ของปี 2570 เต็มไปด้วยความสดใส สุขภาพแข็งแรง และความฝันที่ค่อยๆ เป็นจริงทีละก้าว</li>
</ul>

<h3>คำอวยพรสำหรับผู้ร่วมงาน คู่ค้า และลูกค้า</h3>
<ul>
<li>เนื่องในโอกาสวันขึ้นปีใหม่ พ.ศ. 2570 ขอขอบพระคุณสำหรับความไว้วางใจและการสนับสนุนอันดีเสมอมา ขออำนวยพรให้ท่านและครอบครัวประสบแต่ความสุข ความเจริญก้าวหน้า และความสำเร็จในทุกภารกิจตลอดปี</li>
<li>สวัสดีปีใหม่ 2570 ขออวยพรให้องค์กรและทีมงานของท่านเติบโตอย่างมั่นคง ราบรื่นในทุกโครงการ และเต็มไปด้วยความร่วมมือที่งดงามตลอดปีใหม่นี้</li>
<li>ขอส่งความปรารถนาดีเนื่องในวาระดิถีขึ้นปีใหม่ ขอให้ปี 2570 เป็นปีแห่งการเติบโต การเรียนรู้ และความสำเร็จที่ยั่งยืนสำหรับทุกท่าน</li>
</ul>

<h2>บทกลอนสวัสดีปีใหม่ พ.ศ. 2570</h2>
<p>สำหรับผู้ที่ต้องการส่งต่อความรู้สึกดีๆ ผ่านถ้อยคำอันไพเราะ สามารถนำบทกลอนสวัสดีปีใหม่ 2570 ไปใช้ประกอบการ์ดหรือข้อความอวยพรได้:</p>
<p><em>ศุภฤกษ์เบิกฟ้าศักราชใหม่<br>แสงอำไพเรืองรองผ่องสดใส<br>ปีสองห้าเจ็ดศูนย์พูนพรไทย<br>ส่งดวงใจเปี่ยมรักจักเจริญ</em></p>
<p><em>ขอคุณพระศรีรัตนตรัยคุ้ม<br>ช่วยโอบอุ้มทุกท่านมั่นสรรเสริญ<br>สุขภาพแข็งแรงแกร่งดำเนิน<br>สุขเพลิดเพลินร่มเย็นเป็นนิจเทอญ</em></p>

<h2>ส่งต่อความสุขและเริ่มต้นปีใหม่ด้วยรอยยิ้ม</h2>
<p>ขอให้วันขึ้นปีใหม่ พ.ศ. 2570 เป็นจุดเริ่มต้นของปีที่เต็มไปด้วยความสบายใจ ความอบอุ่นในครอบครัว มิตรภาพอันงดงาม และความสำเร็จในทุกสิ่งที่ตั้งใจไว้ สุขสันต์วันปีใหม่แด่ทุกท่านครับ</p>
HTML;
    }
}
