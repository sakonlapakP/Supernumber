<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class LuckyNumberNeverStuckInLifeArticleSeeder extends Seeder
{
    public const SLUG = 'lucky-number-never-stuck-in-life';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/lucky-number-never-stuck-in-life/lucky-number-never-stuck-in-life_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/lucky-number-never-stuck-in-life/lucky-number-never-stuck-in-life.png';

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
            'title' => 'มีเบอร์มงคล ไม่มีอับจนแน่นอน',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'เปิดใจทำความเข้าใจเหตุและผลของศาสตร์เบอร์มงคล อย่าเพิ่งมองแค่การรวยเร็วหรือรวยทางลัด แต่ใช้เป็นการเสริมพลังงานและกำลังใจให้เหมาะกับตนเอง ทั้งการงาน การเงิน สุขภาพ และความรัก เพื่อชีวิตที่มั่นคงไม่อับจนครับ',
            'fb_post_message' => "มีเบอร์มงคล ไม่มีอับจนแน่นอน\n\nอยากให้คุณลองเปิดใจทำความเข้าใจกับเหตุและผล รวมทั้งความเชื่อในศาสตร์นี้เสียก่อน อย่าเพิ่งเน้นแค่การรวยเร็วหรือรวยทางลัด แต่ขอให้ใช้เป็นการเสริมทั้งในแง่พลังงานและกำลังใจให้กับตนเอง ทั้งในการทำธุรกิจ ค้าขาย การงาน การเงิน ความรัก สุขภาพ และการดำรงชีวิต\n\nเลือกใช้ให้เหมาะสมกับตัวคุณเอง ต้องการด้านไหนก็เน้นในเรื่องนั้น รับรองชีวิตมีแต่ดี ไม่อับจนแน่นอนครับ\n\nเลือกชมเบอร์มงคลได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "มีเบอร์มงคล ไม่มีอับจนแน่นอน! เปิดใจเข้าใจเหตุและผลของศาสตร์ตัวเลข เลือกเสริมให้ตรงจุดทั้งการงาน การเงิน สุขภาพ และความรัก\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "มีเบอร์มงคล ไม่มีอับจนแน่นอน\n\nอย่าเพิ่งเน้นแค่การรวยเร็วหรือรวยทางลัด แต่ลองเปิดใจเข้าใจเหตุและผล ใช้เบอร์มงคลเป็นการเสริมพลังงานและกำลังใจให้กับตนเองในทุกด้าน\n\n• การงานและธุรกิจ\n• การเงินและการค้าขาย\n• สุขภาพและความสงบ\n• ความรักและความสัมพันธ์\n\nเลือกชมเบอร์มงคลว่างจริงได้ที่ www.supernumber.co.th\n\n#มีเบอร์มงคลไม่อับจนแน่นอน #เบอร์มงคล #ศาสตร์ตัวเลข #เสริมพลังงานชีวิต #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury editorial technology and lifestyle photography in a deep midnight-navy and warm champagne-gold palette symbolizing balanced energy across career, wealth, health, and love. Confined strictly to the lower 44% of the frame, refined graceful human hands gently holding and touching a sleek matte-gold minimalist smartphone angled softly toward the right, surrounded by delicate luminous champagne-gold concentric halo rings and soft drifting golden bokeh lights over a dark atmospheric backdrop. The entire upper 54% of the frame is clean, smooth, uncluttered deep midnight-navy negative space with faint subtle geometric stardust only, leaving generous room for centered typography overlay. Warm golden rim lighting, rich realistic skin and brushed metal textures, ultra-detailed, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no logos, no watermark.',
                'square_prompt' => 'Luxury editorial technology and lifestyle photography in a deep midnight-navy and warm champagne-gold palette representing harmony in career, finance, health, and love. Positioned strictly within the lower 46% of the frame, elegant graceful hands gently holding a sleek champagne-gold smartphone seen from a three-quarter side angle, radiating delicate translucent golden circular energy arcs and floating warm amber bokeh orbs across the dark lower background. The entire upper 52% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal delicate starlight dust, ensuring clear space for centered typography overlay. Warm golden rim light, realistic skin and metallic glass textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no logos, no watermark.',
            ],
            'meta_description' => 'มีเบอร์มงคล ไม่มีอับจนแน่นอน ชวนเปิดใจเข้าใจเหตุและผลของศาสตร์ตัวเลข ไม่ใช่ทางลัดรวยเร็ว แต่เสริมพลังงานและกำลังใจให้เหมาะกับตนเองครบทั้งการงาน การเงิน สุขภาพ และความรัก',
            'keywords' => 'มีเบอร์มงคล ไม่มีอับจนแน่นอน, เลือกเบอร์มงคล, ศาสตร์เบอร์มงคล, เบอร์มงคลการงาน, เบอร์มงคลการเงิน, เบอร์มงคลความรัก, เบอร์มงคลสุขภาพ, Supernumber',
            'lsi_keywords' => 'เหตุและผลของเบอร์มงคล, วิธีเลือกเบอร์ให้เหมาะกับตัวเอง, คู่เลข 14 41, คู่เลข 56 65, คู่เลข 59 95, คู่เลข 24 42, เสริมกำลังใจด้วยเบอร์มงคล',
            'recommended_numbers_heading' => 'เลือกชมเบอร์มงคลที่เหมาะกับคุณครบทั้ง 4 ด้าน',
            'recommended_number_groups' => [
                [
                    'title' => 'ด้านการงานและธุรกิจ — 14 41 45 54 15 51 ก้าวหน้า น่าเชื่อถือ ผู้ใหญ่สนับสนุน',
                    'numbers' => ['14', '41', '45', '54', '15', '51'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'ด้านการเงินและการค้าขาย — 56 65 46 64 36 63 เงินหมุนเวียนคล่อง ปิดการขายดี',
                    'numbers' => ['56', '65', '46', '64', '36', '63'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'ด้านสุขภาพและจิตใจสงบ — 59 95 55 สติมั่นคง ใจร่มเย็น แคล้วคลาดปลอดภัย',
                    'numbers' => ['59', '95', '55'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'ด้านความรักและเมตตา — 24 42 36 63 46 64 อ่อนหวาน เข้าใจกัน คนรอบข้างรักใคร่',
                    'numbers' => ['24', '42', '36', '63', '46', '64'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
            ],
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => false,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => null,
            'notified_at' => null,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>มีเบอร์มงคล ไม่มีอับจนแน่นอน</strong><br>
อยากให้คุณลองเปิดใจทำความเข้าใจกับเหตุและผล รวมทั้งความเชื่อในศาสตร์นี้เสียก่อน อย่าเพิ่งเน้นแค่การรวยเร็วหรือรวยทางลัด แต่ขอให้ใช้เป็นการเสริมทั้งในแง่พลังงาน และกำลังใจให้กับตนเอง ทั้งในการทำธุรกิจ ค้าขาย การงาน การเงิน ความรัก และการดำรงชีวิต เลือกใช้ให้เหมาะสมกับตัวคุณเอง ต้องการด้านไหนก็เน้นในเรื่องนั้น รับรองชีวิตมีแต่ดีไม่อับจนแน่นอนครับ</p>
</blockquote>

<p>ในยุคที่ใครหลายคนกำลังมองหาจุดเปลี่ยนให้ชีวิตดีขึ้น คำว่า <strong>“เบอร์มงคล”</strong> มักถูกพูดถึงอยู่เสมอ แต่ก่อนจะตัดสินใจเลือกเบอร์ใหม่ สิ่งสำคัญที่สุดคือการวางมุมมองให้ถูกต้อง ไม่มองศาสตร์ตัวเลขเป็นทางลัดในการรวยข้ามคืน หากแต่มองเป็นเครื่องมือที่ช่วยจัดระเบียบพลังงาน สร้างความมั่นใจ และเป็นกำลังใจที่ดีในทุกย่างก้าวของชีวิต</p>

<h2>1. เปิดใจเข้าใจ “เหตุ ผล และความเชื่อ” ก่อนเลือกเบอร์</h2>

<p>เบอร์โทรศัพท์คือสิ่งที่เราใช้ติดต่อสื่อสารกับผู้คนและโอกาสทางธุรกิจแทบทุกวัน เมื่อเราเลือกใช้ชุดตัวเลขที่ผ่านการคัดกรองอย่างมีหลักการ ทั้งหลีกเลี่ยงคู่เลขที่ส่งพลังติดขัดและเลือกคู่เลขที่สอดคล้องกับเป้าหมาย ย่อมช่วยให้ผู้ใช้เกิดความรู้สึกมั่นใจ พูดคุยเจรจาได้อย่างสบายใจ และกล้าลงมือคว้าโอกาสใหม่ๆ มากขึ้น</p>

<ul>
<li><strong>ไม่เน้นรวยเร็วหรือรวยทางลัด:</strong> พลังตัวเลขจะส่งผลได้ดีที่สุดเมื่อควบคู่กับความขยัน ความซื่อสัตย์ และการวางแผนชีวิตที่ดี</li>
<li><strong>เสริมพลังงานและกำลังใจให้ตัวเอง:</strong> การรู้ว่าตนเองเลือกสิ่งที่ดีที่สุดให้ชีวิตช่วยสร้างความเชื่อมั่นเชิงบวกและทัศนคติที่ดีในทุกวัน</li>
<li><strong>เลือกใช้ให้เหมาะกับตัวตน:</strong> แต่ละอาชีพและแต่ละช่วงวัยมีเป้าหมายไม่เหมือนกัน ไม่จำเป็นต้องใช้สูตรเดียวเหมือนกันทุกคน</li>
</ul>

<h2>2. เลือกเน้นให้ตรงด้านทั้ง 4 เสาหลักของชีวิต</h2>

<p>หากคุณกำลังสงสัยว่าควรเริ่มเลือกเบอร์มงคลอย่างไร ลองตั้งคำถามง่ายๆ ว่าช่วงนี้ของชีวิตคุณอยากเสริมด้านไหนมากที่สุด แล้วค่อยเลือกกลุ่มตัวเลขให้ตอบโจทย์ด้านนั้นอย่างชัดเจนครับ</p>

<table>
<thead>
<tr>
<th>ด้านที่ต้องการเสริม</th>
<th>คู่เลขมงคลแนะนำ</th>
<th>แนวทางพลังงานที่ช่วยหนุน</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>การงานและธุรกิจ</strong></td>
<td><strong>14 41, 45 54, 15 51</strong></td>
<td>คำพูดน่าเชื่อถือ มีเหตุผล เข้าถึงผู้ใหญ่และเจ้านายได้ดี การงานราบรื่น</td>
</tr>
<tr>
<td><strong>การเงินและการค้าขาย</strong></td>
<td><strong>56 65, 46 64, 36 63</strong></td>
<td>การเงินหมุนเวียนคล่องตัว บริหารเงินเป็นระบบ ปิดการขายง่าย</td>
</tr>
<tr>
<td><strong>สุขภาพและความสงบ</strong></td>
<td><strong>59 95, 55</strong></td>
<td>จิตใจสงบร่มเย็น มีสติมั่นคง ลดความเครียดและเสริมความสบายใจ</td>
</tr>
<tr>
<td><strong>ความรักและความสัมพันธ์</strong></td>
<td><strong>24 42, 36 63, 46 64</strong></td>
<td>สื่อสารอ่อนหวาน เข้าใจกันง่าย เพิ่มเสน่ห์เมตตาและมิตรภาพที่ดี</td>
</tr>
</tbody>
</table>

<h2>3. หลักคิดง่ายๆ เพื่อเลือกเบอร์ให้เหมาะกับตัวคุณเอง</h2>

<ol>
<li><strong>กำหนดเป้าหมายหลักให้ชัดเจน:</strong> เลือกเน้น 1 ถึง 2 ด้านที่จำเป็นที่สุดในปัจจุบัน เพื่อให้พลังงานของตัวเลขไปในทิศทางเดียวกัน</li>
<li><strong>ตรวจสอบ 7 หลักท้ายให้ไร้คู่เลขเสียหลัก:</strong> หลีกเลี่ยงเลขที่มักก่อให้เกิดความติดขัดหรือปัญหา เช่น <strong>27 72</strong>, <strong>38 83</strong>, <strong>13 31</strong> และเลข <strong>0</strong> ในตำแหน่งสำคัญ</li>
<li><strong>ลงมือทำควบคู่ไปอย่างสม่ำเสมอ:</strong> เมื่อมีเบอร์ที่ถูกใจและเสริมกำลังใจแล้ว หมั่นพัฒนาทักษะ ดูแลความสัมพันธ์ และสร้างคุณค่าในงานที่ทำอยู่เสมอ</li>
</ol>

<h2>บทสรุป: เริ่มต้นชีวิตที่มีแต่ดีและไม่อับจนได้ตั้งแต่วันนี้</h2>

<p>เบอร์มงคลไม่ได้มาแทนที่ความพยายามของคุณ แต่เข้ามาเป็น <strong>“พลังเสริมและกำลังใจ”</strong> ที่ช่วยให้การทำธุรกิจ ค้าขาย การงาน การเงิน สุขภาพ ความรัก และการดำรงชีวิตเดินหน้าได้อย่างมั่นคงขึ้น เพียงเลือกให้เหมาะกับตัวคุณเอง ต้องการด้านไหนก็เน้นด้านนั้น รับรองว่าชีวิตจะค่อยๆ ดีขึ้นและไม่อับจนแน่นอนครับ</p>

<p>สามารถเลือกชมเบอร์มงคลว่างจริงที่ผ่านการคัดกรองครบทั้ง 4 ด้านได้จากรายการแนะนำด้านล่างนี้ หรือเข้าเลือกเบอร์มงคลได้ที่ <strong>www.supernumber.co.th</strong> และปรึกษาทีมผู้เชี่ยวชาญได้ทาง LINE <strong>@supernumber</strong> ครับ</p>
HTML;
    }
}
