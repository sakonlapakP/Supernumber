<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class NewYearNewNumberNewLifeArticleSeeder extends Seeder
{
    public const SLUG = 'new-year-new-number-new-life';

    public const PUBLISH_DATE = '2026-12-31';

    public const PUBLISH_TIME = '09:09';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/new-year-new-number-new-life/new-year-new-number-new-life_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/new-year-new-number-new-life/new-year-new-number-new-life.png';

    public function run(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $author = User::query()->whereIn('role', [User::ROLE_MANAGER, User::ROLE_ADMIN])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);

        foreach ([
            'author_user_id',
            'layout_type',
            'recommended_numbers_heading',
            'recommended_number_groups',
            'fb_post_message',
            'fb_post_type',
            'line_broadcast_message',
            'ig_post_message',
            'is_auto_line_broadcast',
            'is_auto_ig_post',
        ] as $optionalColumn) {
            if (! Schema::hasColumn('articles', $optionalColumn)) {
                unset($payload[$optionalColumn]);
            }
        }

        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            unset(
                $payload['layout_type'],
                $payload['is_published'],
                $payload['is_auto_post'],
                $payload['is_auto_line_broadcast'],
                $payload['is_auto_ig_post'],
                $payload['is_pinned'],
                $payload['is_line_broadcasted'],
                $payload['published_at']
            );
            $existing->update($payload);
            $article = $existing->fresh();
        } else {
            $article = Article::query()->create($payload);
        }

        if (! Schema::hasTable('article_plans') || ! $article) {
            return;
        }

        $alreadyLinked = ArticlePlan::query()
            ->where('article_id', $article->id)
            ->exists();

        if ($alreadyLinked) {
            return;
        }

        $plan = ArticlePlan::query()
            ->whereDate('publish_date', self::PUBLISH_DATE)
            ->where('is_lottery', false)
            ->whereNull('article_id')
            ->orderBy('id')
            ->first();

        $planData = [
            'publish_date' => self::PUBLISH_DATE,
            'publish_time' => self::PUBLISH_TIME,
            'type' => 'วันสำคัญ',
            'topic' => $article->title,
            'is_lottery' => false,
        ];
        if (Schema::hasColumn('article_plans', 'article_id')) {
            $planData['article_id'] = $article->id;
        }
        if (Schema::hasColumn('article_plans', 'status')) {
            $planData['status'] = ArticlePlan::STATUS_DONE;
        }

        if ($plan) {
            $plan->update($planData);
        } else {
            ArticlePlan::query()->create($planData);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่ มอบเบอร์มงคลให้กับคนที่คุณรักในวันปีใหม่',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'เริ่มต้นปีใหม่อย่างมีพลังด้วยการมอบ “เบอร์มงคล” เป็นของขวัญที่มีความหมายและใช้งานได้ทุกวัน รวมวิธีเลือกคู่เลขมงคลมอบให้คุณพ่อคุณแม่ คู่รัก วัยทำงาน และวัยเรียน พร้อมเช็กลิสต์ก่อนเปลี่ยนเบอร์รับชีวิตใหม่จาก Supernumber',
            'fb_post_message' => "ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่\nมอบเบอร์มงคลให้กับคนที่คุณรักในวันปีใหม่\n\nของขวัญปีใหม่บางชิ้นใช้เพียงชั่วคราว แต่ “เบอร์มงคล” คือของขวัญที่อยู่เคียงข้างและส่งพลังดีๆ ให้คนที่คุณรักได้ทุกวันตลอดทั้งปี\n\nอ่านครบในบทความเดียว: วิธีเลือกคู่เลขมงคลให้ตรงใจทั้งคุณพ่อคุณแม่ คู่รัก สายงาน-การเงิน และวัยเรียน พร้อมเช็กลิสต์ก่อนเปลี่ยนเบอร์รับปีใหม่\n\nเลือกชมเบอร์มงคลได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_LINK,
            'line_broadcast_message' => "ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่ มอบเบอร์มงคลให้คนที่คุณรักในวันปีใหม่ รวมวิธีเลือกคู่เลขให้เหมาะกับแต่ละวัย\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่\nมอบเบอร์มงคลให้กับคนที่คุณรักในวันปีใหม่\n\nเพราะการเริ่มต้นปีที่ดีเริ่มจากพลังรอบตัวที่ดี ไม่ว่าจะมอบให้คุณพ่อคุณแม่เพื่อสุขภาพและความร่มเย็น คู่รักเพื่อความเข้าใจ หรือให้ตัวเองเพื่อการงานและการเงินที่ก้าวหน้า\n\nเลือกชมเบอร์มงคลว่างจริงได้ที่ www.supernumber.co.th\n\n#ปีใหม่เบอร์ใหม่ชีวิตใหม่ #เบอร์มงคล #ของขวัญปีใหม่ #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury editorial New Year celebration background photography with a deep midnight-navy and obsidian-indigo velvet backdrop, featuring radiant champagne-gold starburst fireworks gracefully blooming exclusively along the far left and far right edges, delicate falling golden confetti dust and soft shimmering bokeh ribbons gently scattered near the corners, leaving a wide clean dark uncluttered central vertical column and upper center area completely clear for overlaying typography and a centered smartphone graphic displaying 0XX-XXX-XXXX, warm metallic gold rim light, ultra-detailed, rich textures, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no phone, no watermark',
                'square_prompt' => 'Luxury editorial New Year celebration background photography with a deep midnight-navy and obsidian-indigo velvet backdrop, featuring radiant champagne-gold starburst fireworks gracefully blooming exclusively along the lower-left and lower-right edges, delicate falling golden confetti dust and soft out-of-focus gold ribbons framing the very top corners, leaving a wide clean dark uncluttered central area and upper center completely clear for overlaying typography and a centered smartphone graphic displaying 0XX-XXX-XXXX, warm metallic gold glow, ultra-detailed, rich textures, 1:1 square aspect ratio, no text, no letters, no numbers, no phone, no watermark',
            ],
            'meta_description' => 'ปีใหม่ เบอร์ใหม่ ชีวิตใหม่ ไอเดียของขวัญปีใหม่ด้วยการมอบเบอร์มงคลให้คนที่คุณรัก รวมวิธีเลือกคู่เลขตามวัย พร้อมเช็กลิสต์เปลี่ยนเบอร์รับปีใหม่',
            'keywords' => 'ปีใหม่ เบอร์ใหม่ ชีวิตใหม่, มอบเบอร์มงคลวันปีใหม่, ของขวัญปีใหม่, เปลี่ยนเบอร์รับปีใหม่, เบอร์มงคล Supernumber',
            'lsi_keywords' => 'เบอร์มงคลให้พ่อแม่, เบอร์มงคลให้แฟน, เบอร์มงคลวัยทำงาน, เบอร์มงคลวัยเรียน, คู่เลข 59 95, คู่เลข 56 65, คู่เลข 24 42, คู่เลข 15 51, เช็กเบอร์มือถือฟรี',
            'recommended_numbers_heading' => 'เลือกเบอร์มงคลของขวัญปีใหม่ตามสไตล์คนที่คุณรัก',
            'recommended_number_groups' => [
                [
                    'title' => 'สำหรับคุณพ่อคุณแม่ / ผู้ใหญ่ — 59, 95, 55 สุขภาพ จิตใจสงบ สิ่งศักดิ์สิทธิ์คุ้มครอง',
                    'numbers' => ['59', '95', '55'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สำหรับคู่รัก / คนพิเศษ — 24, 42, 36, 63 ความรักหวานละมุน เมตตาเข้าใจ',
                    'numbers' => ['24', '42', '36', '63'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สำหรับวัยทำงาน / เจ้าของธุรกิจ — 56, 65, 46, 64 การเงินคล่อง งานรุ่ง เก็บเงินอยู่',
                    'numbers' => ['56', '65', '46', '64'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สำหรับวัยเรียน / ลูกหลาน — 15, 51, 45, 54 สติปัญญาเฉียบคม ผู้ใหญ่เอ็นดู',
                    'numbers' => ['15', '51', '45', '54'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
            ],
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2026, 12, 31, 9, 9, 0, 'Asia/Bangkok'),
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>ปีใหม่ | เบอร์ใหม่ | ชีวิตใหม่</strong><br>
<strong>มอบเบอร์มงคลให้กับคนที่คุณรักในวันปีใหม่</strong></p>
<p>ของขวัญที่ดีที่สุดไม่ใช่ของที่แพงที่สุด แต่คือของขวัญที่อยู่เคียงข้าง ใช้ได้ทุกวัน และส่งพลังความปรารถนาดีให้คนที่คุณรักได้ตลอดทั้งปี เริ่มต้นปีใหม่นี้ด้วยเบอร์โทรศัพท์มงคลที่คัดสรรมาอย่างใส่ใจจาก Supernumber ครับ</p>
</blockquote>

<p>เมื่อเข้าสู่ช่วงส่งท้ายปีเก่าต้อนรับปีใหม่ หลายคนมักเริ่มมองหาของขวัญชิ้นพิเศษเพื่อมอบให้คุณพ่อคุณแม่ คนรัก เพื่อนสนิท หรือแม้แต่เป็นรางวัลให้ตัวเองหลังเหน็ดเหนื่อยมาตลอดปี นอกเหนือจากกระเช้าของขวัญ เสื้อผ้า หรือเครื่องประดับแล้ว <strong>“เบอร์โทรศัพท์มงคล”</strong> กำลังกลายเป็นของขวัญปีใหม่ที่มีความหมายลึกซึ้งขึ้นเรื่อยๆ เพราะเป็นสิ่งของชิ้นเดียวที่เราหยิบขึ้นมาใช้ติดต่อสื่อสาร สร้างโอกาส และสร้างความสำเร็จแทบทุกชั่วโมงตลอด 365 วัน</p>

<h2>1. ทำไม “เบอร์มงคล” จึงเป็นของขวัญปีใหม่ที่มีความหมายไม่เหมือนใคร</h2>

<ul>
<li><strong>ใช้ได้จริงทุกวัน ไม่วางทิ้งไว้เฉยๆ:</strong> แตกต่างจากของขวัญตามฤดูกาลที่อาจเก็บไว้ในตู้ เบอร์มงคลเป็นส่วนหนึ่งของชีวิตประจำวันและการทำงานตลอดทั้งปี</li>
<li><strong>ส่งต่อความปรารถนาดีอย่างเป็นรูปธรรม:</strong> เราสามารถเลือกพลังตัวเลขให้ตรงกับสิ่งที่อยากอวยพรผู้รับได้โดยตรง เช่น อยากให้พ่อแม่สุขภาพแข็งแรงใจสงบ อยากให้คู่รักเข้าใจกัน หรืออยากให้คนที่รักการงานก้าวหน้า</li>
<li><strong>เป็นจุดเริ่มต้นของ “ชีวิตใหม่” ที่ตั้งใจกว่าเดิม:</strong> การเปลี่ยนเบอร์รับปีใหม่เปรียบเสมือนการปัดฝุ่นพลังงานเก่า คัดกรองสิ่งที่ทำให้ติดขัดออก และเปิดรับโอกาสใหม่ๆ ด้วยใจที่พร้อม</li>
</ul>

<h2>2. วิธีเลือกคู่เลขมงคลมอบเป็นของขวัญปีใหม่ให้ตรงใจผู้รับ</h2>

<p>เพื่อให้เบอร์ที่มอบให้ส่งพลังได้ตรงจุดและเหมาะกับไลฟ์สไตล์ของแต่ละคน ลองใช้ตารางแนะนำนี้เป็นแนวทางในการเลือกครับ</p>

<table>
<thead>
<tr>
<th>กลุ่มผู้รับ</th>
<th>คู่เลขมงคลแนะนำ</th>
<th>คำอวยพรและพลังที่ช่วยส่งเสริม</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>คุณพ่อคุณแม่ / ญาติผู้ใหญ่</strong></td>
<td><strong>59, 95, 55, 45, 54</strong></td>
<td>จิตใจสงบร่มเย็น มีสติมั่นคง แคล้วคลาดปลอดภัย ผู้คนเคารพนับถือและเกื้อกูล</td>
</tr>
<tr>
<td><strong>คู่รัก / คนพิเศษ</strong></td>
<td><strong>24, 42, 36, 63, 46, 64</strong></td>
<td>ความสัมพันธ์อบอุ่นอ่อนหวาน พูดคุยเข้าใจกันง่าย เมตตาและเสน่ห์ดึงดูดใจ</td>
</tr>
<tr>
<td><strong>วัยทำงาน / เจ้าของธุรกิจ</strong></td>
<td><strong>56, 65, 46, 64, 15, 51</strong></td>
<td>การงานมั่นคง เก็บเงินอยู่ ปิดการขายคล่อง เจรจาได้เปรียบและผู้ใหญ่เมตตา</td>
</tr>
<tr>
<td><strong>วัยเรียน / ลูกหลาน</strong></td>
<td><strong>15, 51, 45, 54, 59, 95</strong></td>
<td>สมองปลอดโปร่ง จดจำแม่นยำ มีสมาธิในการเรียน และได้รับคำแนะนำที่ดีจากครูอาจารย์</td>
</tr>
</tbody>
</table>

<h2>3. เช็กลิสต์ 4 ข้อก่อนเลือกเปลี่ยนเบอร์ใหม่รับปีใหม่</h2>

<ol>
<li><strong>ตรวจสอบ 7 หลักท้ายให้สะอาดไร้คู่เลขเสีย:</strong> นอกจากเลือกคู่เลขมงคลแล้ว สิ่งสำคัญไม่แพ้กันคือหลีกเลี่ยงคู่เลขเสียที่อาจขัดขวางพลังดีๆ เช่น <strong>27/72</strong> (เงินรั่วไหล), <strong>38/83</strong> (ขัดแย้งใจร้อน), <strong>13/31</strong> (อุบัติเหตุปะทะ) และ <strong>0</strong> ในตำแหน่งที่ทำให้พลังติดขัด</li>
<li><strong>ตั้งเป้าหมายหลักเพียง 1–2 ด้าน:</strong> เบอร์ที่ดีไม่จำเป็นต้องรวมทุกด้านจนขัดกันเอง เลือกให้ชัดว่าปีใหม่นี้ต้องการเน้นเรื่องใดเป็นพิเศษ เช่น การเงิน-การงาน, ความรัก-ครอบครัว หรือสุขภาพ-ความสงบ</li>
<li><strong>เลือกตัวเลขที่จำง่ายและผู้รับถูกใจ:</strong> เพื่อให้ผู้รับหยิบไปใช้ได้อย่างมั่นใจ แนะนำให้เลือกจังหวะตัวเลขที่อ่านลื่นหู และเข้ากับบุคลิกของผู้ใช้</li>
<li><strong>ตรวจสอบความหมายเบอร์ปัจจุบันฟรีก่อนตัดสินใจ:</strong> คุณสามารถนำเบอร์เดิมของคุณหรือคนที่รักมากรอกตรวจสอบอย่างละเอียดได้ฟรีที่หน้าวิเคราะห์เบอร์ของ Supernumber เพื่อเทียบให้เห็นความเปลี่ยนแปลงอย่างชัดเจน</li>
</ol>

<h2>4. ส่งต่อพลังดีๆ ให้คนที่คุณรักตั้งแต่ต้นปี</h2>

<p>ไม่ว่าปีที่ผ่านมาจะมีเรื่องราวดีหรือเรื่องท้าทายใดเกิดขึ้น การก้าวเข้าสู่ปีใหม่พร้อมเบอร์ใหม่ที่คัดสรรอย่างตั้งใจ คือการบอกกับตัวเองและคนที่คุณรักว่า <strong>“ปีนี้จะเป็นปีที่ดีกว่าเดิม”</strong></p>

<p>สามารถเลือกชมเบอร์มงคลว่างจริงตามกลุ่มผู้รับทั้ง 4 สไตล์ได้จากรายการแนะนำด้านล่างนี้ (ทุกเบอร์ผ่านการคัดกรองไร้คู่เลขเสียหลักแล้ว) หรือทักปรึกษาทีมผู้เชี่ยวชาญของ Supernumber ได้ที่ LINE <strong>@supernumber</strong> เพื่อช่วยคัดเบอร์ที่ลงตัวที่สุดสำหรับคุณและคนที่คุณรักในวันปีใหม่นี้ครับ</p>
HTML;
    }
}
