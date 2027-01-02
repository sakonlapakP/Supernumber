<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class MakhaBuchaDayArticleSeeder extends Seeder
{
    public const SLUG = 'makha-bucha-day';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/makha-bucha-day/makha-bucha-day_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/makha-bucha-day/makha-bucha-day.png';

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
        } else {
            Article::query()->create($payload);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'วันมาฆบูชา ขึ้น 15 ค่ำ เดือน 3 ทำบุญวันพระใหญ่ ปล่อยชีวิตสัตว์ เวียนเทียนเสริมสิริมงคล',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'วันมาฆบูชา วันขึ้น 15 ค่ำ เดือน 3 (21 กุมภาพันธ์ 2570) วันสำคัญทางพระพุทธศาสนา ชวนทำบุญวันพระใหญ่ ไหว้พระในบ้าน ปล่อยชีวิตสัตว์ และเวียนเทียน พร้อมข้อคิดรักษาศีล สำรวมกายใจ มีสติในทุกวันครับ',
            'fb_post_message' => "วันมาฆบูชา วันขึ้น 15 ค่ำ เดือน 3 (21 กุมภาพันธ์ 2570)\n\nวันสำคัญทางพระพุทธศาสนาที่ชาวพุทธจะได้ระลึกถึงพระคุณของพระสัมมาสัมพุทธเจ้า ผู้ประทานหลักคำสอนอันเป็นหัวใจของพระพุทธศาสนา อีกหนึ่งวันที่พุทธศาสนิกชนจะได้เข้าวัดทำบุญ ทำจิตใจให้สงบ สร้างสติให้แก่ตนเองเพื่อเสริมสิริมงคล\n\n• ทำบุญวันพระใหญ่ — ทำบุญตักบาตร และไหว้พระในบ้านอย่างพ่อแม่ผู้มีพระคุณ\n• ปล่อยชีวิตสัตว์ — การทำบุญที่ง่ายแต่อานิสงส์แรง เสมือนการต่อชีวิต อุทิศให้เจ้ากรรมนายเวร ร่มเย็นเป็นสุข\n• เวียนเทียน — กายสำรวม ใจสงบ ลดทิฐิ สะสมบุญบารมีและสมาธิ\n\nการทำบุญไม่ได้ทำเพียงวันสำคัญแล้วจบ ขอเพียงรักษาศีล สำรวมกายใจ มีสติในการใช้ชีวิต ก็เหมือนได้ทำบุญใหญ่ในทุกวันครับ\n\nอ่านบทความเต็มได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "วันมาฆบูชา ขึ้น 15 ค่ำ เดือน 3 (21 กุมภาพันธ์ 2570) รวม 3 กิจกรรมเสริมสิริมงคล ทำบุญวันพระใหญ่ ปล่อยชีวิตสัตว์ และเวียนเทียน\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "วันมาฆบูชา วันขึ้น 15 ค่ำ เดือน 3 (21 กุมภาพันธ์ 2570)\n\n• ทำบุญวันพระใหญ่ และไหว้พระในบ้าน\n• ปล่อยชีวิตสัตว์ ต่อชีวิต เสริมสิริมงคล\n• เวียนเทียน สำรวมกายใจ สะสมบุญบารมี\n\nการทำบุญไม่ได้ทำเพียงวันสำคัญแล้วจบ ขอเพียงรักษาศีล สำรวมกายใจ มีสติในการใช้ชีวิต ก็เหมือนได้ทำบุญใหญ่ในทุกวันครับ\n\nเลือกชมเบอร์มงคลสายบุญได้ที่ www.supernumber.co.th\n\n#วันมาฆบูชา #ขึ้น15ค่ำเดือน3 #ทำบุญวันพระใหญ่ #เวียนเทียน #เบอร์มงคล #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'square_prompt' => 'A 1:1 serene luxury Thai Buddhist twilight cover for Makha Bucha Day featuring a dignified meditating Buddha silhouette beside a calm reflective lake, glowing golden full moon in a warm amber-gold and dusk violet sky, floating lotus candle lanterns on the water, ultra-detailed, rich textures, no text, no watermark.',
                'landscape_prompt' => 'A 16:9 serene luxury Thai Buddhist twilight cover for Makha Bucha Day featuring a dignified meditating Buddha silhouette on the left third beside a calm reflective lake with floating lotus candles and a luminous golden full moon in a warm amber-gold and dusk violet sky, ultra-detailed, rich textures, no text, no watermark.',
            ],
            'meta_description' => 'วันมาฆบูชา ขึ้น 15 ค่ำ เดือน 3 (21 กุมภาพันธ์ 2570) รวม 3 กิจกรรมทำบุญเสริมสิริมงคล ทำบุญวันพระใหญ่ ไหว้พระในบ้าน ปล่อยชีวิตสัตว์ เวียนเทียน พร้อมคู่เลขสายบุญ',
            'keywords' => 'วันมาฆบูชา, ขึ้น 15 ค่ำ เดือน 3, ทำบุญวันพระใหญ่, ปล่อยชีวิตสัตว์, เวียนเทียน, อานิสงส์การเวียนเทียน, เบอร์มงคลสายบุญ, Supernumber',
            'lsi_keywords' => 'วันมาฆบูชา 2570, 21 กุมภาพันธ์ 2570, ไหว้พระในบ้าน, จาตุรงคสันนิบาต, โอวาทปาติโมกข์, คู่เลข 59 95, คู่เลข 15 51, รักษาศีล',
            'recommended_numbers_heading' => 'เบอร์มงคลสายบุญและสติปัญญาแนะนำจาก Supernumber',
            'recommended_number_groups' => [
                [
                    'title' => 'คู่เลข 59 95 — บุญบารมี สิ่งศักดิ์สิทธิ์คุ้มครอง',
                    'numbers' => ['59', '95'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 55 — จิตใจสงบ ร่มเย็น มั่นคง',
                    'numbers' => ['55'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 15 51 — ผู้ใหญ่เมตตา สติปัญญาดี',
                    'numbers' => ['15', '51'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 56 65 — คู่ทรัพย์คู่ปัญญา สมหวังร่มเย็น',
                    'numbers' => ['56', '65'],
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
            'published_at' => Carbon::create(2027, 2, 21, 9, 0, 0, 'Asia/Bangkok'),
            'notified_at' => null,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>วันมาฆบูชา วันขึ้น 15 ค่ำ เดือน 3</strong><br>
<strong>วันอาทิตย์ที่ 21 กุมภาพันธ์ 2570</strong></p>
<p>วันสำคัญทางพระพุทธศาสนาที่ชาวพุทธจะได้ระลึกถึงพระคุณของพระสัมมาสัมพุทธเจ้า ผู้ประทานหลักคำสอนอันเป็นหัวใจของพระพุทธศาสนา อีกหนึ่งวันที่พุทธศาสนิกชนจะได้เข้าวัดทำบุญ ทำจิตใจให้สงบ และสร้างสติให้แก่ตนเองเพื่อเสริมสิริมงคลครับ</p>
</blockquote>

<p><strong>วันมาฆบูชา</strong> ซึ่งตรงกับวันเพ็ญขึ้น 15 ค่ำ เดือน 3 (ในปี พ.ศ. 2570 ตรงกับวันอาทิตย์ที่ <strong>21 กุมภาพันธ์ 2570</strong>) เป็นวันที่เกิดเหตุการณ์สำคัญทางพระพุทธศาสนา หรือ <strong>จาตุรงคสันนิบาต</strong> และเป็นวันที่องค์สมเด็จพระสัมมาสัมพุทธเจ้าทรงแสดง <strong>โอวาทปาติโมกข์</strong> อันเป็นหัวใจของพระพุทธศาสนา คือ การไม่ทำความชั่วทั้งปวง การทำความดีให้ถึงพร้อม และการทำจิตใจให้บริสุทธิ์ผ่องใส</p>

<h2>1. ทำบุญวันพระใหญ่ และไหว้พระในบ้าน</h2>

<p>ทำบุญตักบาตร ถวายสังฆทาน และไหว้พระในบ้านเพื่อให้จิตใจสงบ การทำบุญที่ได้กุศลมากที่สุดคือ <strong>การทำบุญกับพ่อแม่ผู้มีพระคุณ</strong> การเริ่มต้นทำความดีและความกตัญญูจากในบ้านก่อน จึงเป็นรากฐานของสิริมงคลที่แท้จริง</p>

<ul>
<li><strong>เริ่มต้นที่บ้าน:</strong> ดูแลเอาใจใส่ พูดจาอ่อนโยน และสร้างรอยยิ้มให้กับคุณพ่อคุณแม่หรือผู้มีพระคุณ</li>
<li><strong>เริ่มต้นวันด้วยพลังบวก:</strong> ตื่นเช้าทำบุญตักบาตรด้วยความตั้งใจและจิตใจที่เต็มใจ</li>
</ul>

<h2>2. ปล่อยชีวิตสัตว์ ต่อชีวิตเสริมสิริมงคล</h2>

<p>การปล่อยชีวิตสัตว์เป็นการทำบุญที่ทำได้ง่ายแต่อานิสงส์แรง มีความเชื่อกันว่าการปล่อยสัตว์เสมือนการต่อชีวิตนั้นๆ และยังส่งผลให้เราได้บุญเสริมสิริมงคลมากมาย ทั้งการอุทิศส่วนกุศลให้เจ้ากรรมนายเวร ช่วยให้ชีวิตร่มเย็นเป็นสุข และอายุมั่นขวัญยืน</p>

<ul>
<li><strong>เลือกสถานที่ที่เหมาะสม:</strong> ควรปล่อยสัตว์น้ำในแหล่งน้ำธรรมชาติที่สะอาด เหมาะกับการดำรงชีวิต เพื่อไม่ให้เกิดผลกระทบต่อระบบนิเวศ</li>
<li><strong>ตั้งจิตเมตตาและอุทิศบุญ:</strong> ทำด้วยความจริงใจ ไม่เบียดเบียน และอธิษฐานให้ตนเองและผู้อื่นพ้นทุกข์</li>
</ul>

<h2>3. เวียนเทียน ฝึกกายสำรวมและใจสงบ</h2>

<p>สำหรับอานิสงส์ของการเวียนเทียน คือ <strong>กายจะสำรวมขึ้น และใจจะบังเกิดความสงบ</strong> เนื่องจากสมาธิในระหว่างการเดินรอบอุโบสถหรือพระเจดีย์ อีกทั้งยังช่วยให้ไม่ลืมตัว ลดทิฐิ สะสมบุญบารมี และสะสมสมาธิเพื่อความสงบเย็นทั้งในปัจจุบันและภายภาคหน้า</p>

<table>
<thead>
<tr>
<th>กิจกรรมวันมาฆบูชา</th>
<th>หลักปฏิบัติที่แนะนำ</th>
<th>อานิสงส์และสิริมงคล</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>ทำบุญวันพระใหญ่</strong></td>
<td>ตักบาตร และดูแลคุณพ่อคุณแม่ผู้มีพระคุณ</td>
<td>จิตใจผ่องใส มีกุศลหนุนนำทั้งในบ้านและนอกบ้าน</td>
</tr>
<tr>
<td><strong>ปล่อยชีวิตสัตว์</strong></td>
<td>ปล่อยในแหล่งน้ำหรือพื้นที่เหมาะสมด้วยใจเมตตา</td>
<td>อุทิศให้เจ้ากรรมนายเวร ร่มเย็นเป็นสุข อายุมั่นขวัญยืน</td>
</tr>
<tr>
<td><strong>เวียนเทียน</strong></td>
<td>เดินอย่างมีสติ ระลึกถึงพระรัตนตรัย</td>
<td>กายสำรวม ใจสงบ ลดทิฐิ สะสมสมาธิและบุญบารมี</td>
</tr>
</tbody>
</table>

<h2>บทสรุป: ทำบุญได้ทุกวัน ไม่ต้องรอแค่วันสำคัญ</h2>

<p>การทำบุญไม่ได้ทำเพียงวันสำคัญทางศาสนาแล้วจบ ไม่ว่าจะเป็นวันไหนๆ ขอเพียง <strong>รักษาศีล สำรวมกายใจ และมีสติในการใช้ชีวิต</strong> ก็เหมือนกับได้ทำบุญใหญ่โดยไม่ต้องรอทำแต่วันสำคัญทางศาสนานะครับ</p>

<p>หากคุณกำลังมองหาเบอร์มงคลสายบุญ สติ และปัญญา เช่น กลุ่มเลข <strong>59 95</strong>, <strong>55</strong>, <strong>15 51</strong> และ <strong>56 65</strong> เพื่อใช้เสริมกำลังใจควบคู่กับการทำความดี สามารถเลือกชมเบอร์ว่างจริงได้จากรายการแนะนำด้านล่างนี้ หรือปรึกษาทีม Supernumber ได้ที่ LINE <strong>@supernumber</strong> ครับ</p>
HTML;
    }
}
