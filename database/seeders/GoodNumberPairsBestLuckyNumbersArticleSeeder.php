<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class GoodNumberPairsBestLuckyNumbersArticleSeeder extends Seeder
{
    public const SLUG = 'good-number-pairs-best-lucky-numbers-supernumber';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/good-number-pairs-best-lucky-numbers-supernumber/good-number-pairs-best-lucky-numbers-supernumber_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/good-number-pairs-best-lucky-numbers-supernumber/good-number-pairs-best-lucky-numbers-supernumber.png';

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
            'title' => 'อยากได้ “คู่เลขดี” อยากมี “เบอร์เด็ด” จัดได้เลยที่ Supernumber',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'ไม่ว่าความต้องการของคุณในทางไหน เรามีเบอร์มงคลเสริมให้ในทางที่คุณต้องการ เสริมพลังความมั่งคั่งให้ชีวิตคุณได้อย่างถูกทาง เลือกดูเบอร์มงคลว่างจริงครบทุกสายได้ที่ Supernumber ครับ',
            'fb_post_message' => "อยากได้ “คู่เลขดี” อยากมี “เบอร์เด็ด” จัดได้เลยที่ Supernumber\n\nไม่ว่าความต้องการของคุณในทางไหน เรามีเบอร์มงคลเสริมให้ในทางที่คุณต้องการ เสริมพลังความมั่งคั่งให้ชีวิตคุณได้อย่างถูกทาง\n\n• สายการเงินและธุรกิจ — คู่เลขเสริมยอดขาย เก็บเงินอยู่\n• สายการงานและบารมี — ผู้ใหญ่เมตตา เจรจาราบรื่น\n• สายความรักและเสน่ห์ — พูดคุยอ่อนหวาน คนรอบข้างรักใคร่\n• สายสุขภาพและสติ — จิตใจสงบร่มเย็น แคล้วคลาดปลอดภัย\n\nเลือกดูเบอร์มงคลเสริมชีวิตให้ดีขึ้นได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "อยากได้ “คู่เลขดี” อยากมี “เบอร์เด็ด” จัดได้เลยที่ Supernumber! คัดเบอร์มงคลถูกต้องตามหลักครบทุกสาย พร้อมอัปเดตเบอร์ว่างจริงตลอดเวลา\n\nเลือกดูเลย: {article_url}",
            'ig_post_message' => "อยากได้ “คู่เลขดี” อยากมี “เบอร์เด็ด” จัดได้เลยที่ Supernumber\n\nไม่ว่าความต้องการของคุณในทางไหน เรามีเบอร์มงคลเสริมให้ในทางที่คุณต้องการ เสริมพลังความมั่งคั่งให้ชีวิตคุณได้อย่างถูกทาง\n\nเลือกดูเบอร์มงคลว่างจริงครบทุกสายได้ที่ www.supernumber.co.th\n\n#คู่เลขดี #เบอร์เด็ด #เบอร์มงคล #Supernumber #เบอร์มงคลคัดพิเศษ",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury futuristic editorial photography in a deep midnight-navy, warm champagne-gold, and subtle soft-cyan glow palette symbolizing curated lucky energy and prosperity. Confined strictly to the lower 44% of the frame, an executive hand in a tailored dark charcoal suit cuff holds an open palm facing upward, gently radiating luminous golden and delicate translucent light particles, crystalline geometric light shards, and fine constellation network lines floating softly above the palm. The entire upper 54% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal faint bokeh, leaving generous room for centered typography overlay. Warm golden rim lighting on the hand, ultra-detailed skin and wool fabric textures, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no digits, no logos, no watermark.',
                'square_prompt' => 'Luxury futuristic editorial photography in a deep midnight-navy, warm champagne-gold, and subtle soft-cyan accent palette representing curated good energy and abundance. Positioned strictly within the lower 46% of the frame, a refined executive hand emerging from a tailored dark suit cuff opens its palm upward, glowing softly with rising champagne-gold stardust, delicate translucent light prisms, and ethereal fine geometric network trails hovering just above the fingertips. The entire upper 52% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal soft bokeh for crisp centered typography overlay. Warm golden rim lighting, rich realistic skin and tailored cuff textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no digits, no logos, no watermark.',
            ],
            'meta_description' => 'อยากได้คู่เลขดี อยากมีเบอร์เด็ด จัดได้เลยที่ Supernumber รวบรวมเบอร์มงคลถูกต้องตามหลักครบทุกสาย การเงิน การงาน ความรัก และสุขภาพ พร้อมอัปเดตเบอร์ว่างจริงตลอดเวลา',
            'keywords' => 'คู่เลขดี, เบอร์เด็ด, เบอร์มงคล, Supernumber, เลือกเบอร์มงคล, เบอร์มงคลถูกหลัก, เบอร์เสริมความมั่งคั่ง',
            'lsi_keywords' => 'เว็บขายเบอร์มงคล, เช็กเบอร์ว่างจริง, คู่เลขการเงิน, คู่เลขการงาน, คู่เลขความรัก, คู่เลขสุขภาพ, คัดเบอร์มงคลให้เหมาะกับอาชีพ',
            'recommended_numbers_heading' => 'คัดสรร “เบอร์เด็ด คู่เลขดี” ว่างจริงครบทุกสายจาก Supernumber',
            'recommended_number_groups' => [
                [
                    'title' => 'สายการเงินและธุรกิจ — 56 65 46 64 36 63 เงินหมุนคล่อง เก็บอยู่ ต่อยอดธุรกิจ',
                    'numbers' => ['56', '65', '46', '64', '36', '63'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สายการงานและบารมี — 14 41 45 54 15 51 ผู้ใหญ่สนับสนุน คำพูดน่าเชื่อถือ',
                    'numbers' => ['14', '41', '45', '54', '15', '51'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สายความรักและเสน่ห์ — 24 42 23 32 36 63 พูดคุยอ่อนหวาน คนรักใคร่เมตตา',
                    'numbers' => ['24', '42', '23', '32', '36', '63'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สายสุขภาพและสติ — 59 95 55 ใจสงบร่มเย็น แคล้วคลาดปลอดภัย',
                    'numbers' => ['59', '95', '55'],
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
<p><strong>อยากได้ “คู่เลขดี” อยากมี “เบอร์เด็ด” จัดได้เลยที่ Supernumber</strong><br>
ไม่ว่าความต้องการของคุณในทางไหน เรามีเบอร์มงคลเสริมให้ในทางที่คุณต้องการ เสริมพลังความมั่งคั่งให้ชีวิตคุณได้อย่างถูกทาง เลือกดูเบอร์มงคลเสริมชีวิตให้ดีขึ้นได้ที่ <strong>www.supernumber.co.th</strong> เว็บไซต์ที่รวบรวมเบอร์มงคลถูกต้องตามหลักไว้ครบทุกสาย พร้อมอัปเดตเบอร์ว่างจริงตลอดเวลาครับ</p>
</blockquote>

<p>การเลือกเบอร์โทรศัพท์มงคลไม่ใช่แค่การหยิบชุดตัวเลขที่อ่านเพราะหรือจำง่ายเท่านั้น แต่คือการคัดสรร <strong>“คู่เลขดี”</strong> ที่สอดคล้องกับอาชีพ เป้าหมาย และช่วงชีวิตของคุณ พร้อมคัดกรองคู่เลขเสียในตำแหน่งสำคัญออกอย่างละเอียด เพื่อให้ทุกครั้งที่หยิบมือถือขึ้นมาใช้งาน เป็นการเติมพลังบวกและเปิดโอกาสดีๆ ให้เข้ามาอย่างถูกทาง</p>

<h2>1. ทำไมต้องเลือก “เบอร์เด็ด” ที่ Supernumber</h2>

<ul>
<li><strong>คัดกรองถูกต้องตามหลัก:</strong> เน้นคู่เลขที่ส่งเสริมกันอย่างสมดุลใน 7 หลักท้าย และตรวจสอบตัดคู่เลขเสียหลักออกอย่างเป็นระบบ</li>
<li><strong>มีตัวเลือกครบทุกสาย:</strong> ไม่ว่าจะเป็นสายการเงิน ธุรกิจ ค้าขาย การงานประจำ ความรัก หรือสุขภาพและสติ มีตัวเลือกให้ตรงกับงบประมาณและความชอบ</li>
<li><strong>อัปเดตเบอร์ว่างจริงตลอดเวลา:</strong> เลือกดูและจองเบอร์ที่ชอบได้ทันทีบนหน้าเว็บไซต์ ไม่เสียเวลาสอบถามเบอร์ที่ถูกจองไปแล้ว</li>
<li><strong>ให้คำปรึกษาอย่างตรงไปตรงมา:</strong> ทีมผู้เชี่ยวชาญพร้อมช่วยวิเคราะห์เบอร์เดิมและแนะนำเบอร์ใหม่ที่เหมาะกับไลฟ์สไตล์ของคุณโดยเฉพาะ</li>
</ul>

<h2>2. ไกด์เลือก “คู่เลขดี” ให้ตรงกับเป้าหมายชีวิต</h2>

<p>หากยังไม่แน่ใจว่าควรเริ่มต้นจากกลุ่มเลขใด ลองเลือกจากด้านที่คุณต้องการเสริมมากที่สุดในตารางนี้ครับ</p>

<table>
<thead>
<tr>
<th>สายที่ต้องการเสริม</th>
<th>คู่เลขดีแนะนำ</th>
<th>จุดเด่นของพลังงาน</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>การเงินและธุรกิจ</strong></td>
<td><strong>56 65, 46 64, 36 63</strong></td>
<td>การเงินหมุนเวียนคล่อง เก็บเงินอยู่ ปิดการขายง่าย ต่อยอดธุรกิจได้ดี</td>
</tr>
<tr>
<td><strong>การงานและบารมี</strong></td>
<td><strong>14 41, 45 54, 15 51</strong></td>
<td>คำพูดน่าเชื่อถือ มีเหตุผล เข้าถึงผู้ใหญ่และเจ้านายได้ดี ก้าวหน้ามั่นคง</td>
</tr>
<tr>
<td><strong>ความรักและเสน่ห์</strong></td>
<td><strong>24 42, 23 32, 36 63</strong></td>
<td>สื่อสารอ่อนหวาน มีเสน่ห์เมตตา คนรอบข้างเอ็นดูและให้ความร่วมมือ</td>
</tr>
<tr>
<td><strong>สุขภาพและสติ</strong></td>
<td><strong>59 95, 55</strong></td>
<td>จิตใจสงบร่มเย็น มีสติมั่นคง สิ่งศักดิ์สิทธิ์คุ้มครอง แคล้วคลาดปลอดภัย</td>
</tr>
</tbody>
</table>

<h2>3. ขั้นตอนง่ายๆ ในการเลือกเบอร์มงคลให้เหมาะกับคุณ</h2>

<ol>
<li><strong>ตรวจสอบเบอร์ปัจจุบันก่อน:</strong> วิเคราะห์จุดเด่นและจุดที่ควรปรับของเบอร์เดิม เพื่อรู้ชัดว่าอยากเสริมเรื่องใดเพิ่มเติม</li>
<li><strong>เลือกด้านหลัก 1 ถึง 2 ด้าน:</strong> โฟกัสเป้าหมายให้ชัด เช่น เน้นการเงินคู่การงาน หรือการงานคู่ความเมตตา เพื่อให้พลังตัวเลขส่งเสริมกันได้เต็มที่</li>
<li><strong>เลี่ยงคู่เลขเสียหลักใน 7 หลักท้าย:</strong> ระวังคู่เลขที่อาจทำให้พลังติดขัด เช่น <strong>27 72</strong>, <strong>38 83</strong>, <strong>13 31</strong> และเลข <strong>0</strong> ในตำแหน่งสำคัญ</li>
<li><strong>เลือกเบอร์ที่อ่านลื่นหูและถูกใจ:</strong> เพื่อให้คุณหยิบไปใช้งานได้อย่างมั่นใจในทุกการติดต่อสื่อสาร</li>
</ol>

<h2>บทสรุป: จัด “คู่เลขดี” ที่ใช่ให้ชีวิตเดินหน้าอย่างมั่นคง</h2>

<p>ไม่ว่าคุณกำลังมองหาความก้าวหน้าในสายอาชีพ ยอดขายที่เติบโต การเงินที่มั่นคง หรือความสัมพันธ์ที่อบอุ่น การเลือกเบอร์มงคลให้ถูกทางคือจุดเริ่มต้นที่ดีในการเสริมพลังความมั่งคั่งและกำลังใจให้ตัวเองครับ</p>

<p>สามารถเลือกชม <strong>เบอร์เด็ด คู่เลขดี</strong> ว่างจริงที่คัดสรรมาแล้วได้จากรายการด้านล่างนี้ หรือเข้าค้นหาเพิ่มเติมได้ที่ <strong>www.supernumber.co.th</strong> และทักปรึกษาทีมงานได้ที่ LINE <strong>@supernumber</strong> ครับ</p>
HTML;
    }
}
