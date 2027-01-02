<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class EnhanceLuckyNumberPowerByYourselfArticleSeeder extends Seeder
{
    public const SLUG = 'enhance-lucky-number-power-by-yourself';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/enhance-lucky-number-power-by-yourself/enhance-lucky-number-power-by-yourself_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/enhance-lucky-number-power-by-yourself/enhance-lucky-number-power-by-yourself.png';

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
            'title' => 'หนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'แม้จะมีเบอร์มงคลช่วยเสริมให้ดวงดีขึ้นแล้ว แต่การทำดีในชีวิตประจำวันทั้งการทำบุญตักบาตร การมีเมตตา และการสวดมนต์ จะช่วยหนุนพลังเบอร์ให้ส่งผลชัดเจนยิ่งขึ้นทั้งสติ รูปลักษณ์ และความปิติครับ',
            'fb_post_message' => "หนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ\n\nแม้จะมีเบอร์มงคลช่วยเสริมให้ดวงดีขึ้นแล้ว แต่เราก็ควรเพิ่มสิ่งที่ชาวพุทธควรทำควบคู่ไปด้วย เพราะทุกอย่างจะส่งผลให้หลายๆ ด้านของคุณดีขึ้นทั้ง สติ รูปลักษณ์ และความปิติ หากเราทำดีด้วยความจริงใจและเต็มใจ ยังไงก็ต้องมีแต่สิ่งดีๆ กลับมาแน่นอนครับ\n\n1. ทำบุญตักบาตร — หากไม่สะดวกไปวัด พ่อแม่เรานี่แหละคือพระในบ้าน ทำให้ท่านมีความสุขในทุกวัน\n2. มีเมตตา — เอื้อเฟื้อ ทำทาน ควบคู่กับการมีสติ ไม่ใจร้อน\n3. สวดมนต์ — ช่วยให้จิตใจสงบ มีสมาธิ และมีความจำที่ดี\n\nอ่านบทความเต็มและเลือกชมเบอร์มงคลได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "หนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ! รวม 3 วิธีเสริมพลังใจให้คู่กับเบอร์มงคล ทั้งทำบุญตักบาตร มีเมตตา และสวดมนต์\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "หนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ\n\nแม้จะมีเบอร์มงคลช่วยเสริมดวงแล้ว แต่การทำดีด้วยความจริงใจและเต็มใจจะช่วยหนุนให้ชีวิตดีขึ้นทั้งสติ รูปลักษณ์ และความปิติครับ\n\n• ทำบุญตักบาตร และดูแลพระในบ้าน\n• มีเมตตา เอื้อเฟื้อ ควบคู่การมีสติ\n• สวดมนต์ให้จิตใจสงบและมีสมาธิ\n\nเลือกชมเบอร์มงคลว่างจริงได้ที่ www.supernumber.co.th\n\n#เบอร์มงคล #หนุนเบอร์มงคล #ทำบุญ #มีเมตตา #สวดมนต์ #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury serene Buddhist spiritual editorial photography in a deep midnight-navy and warm champagne-gold palette symbolizing merit-making, loving-kindness, and mindful chanting. Confined strictly to the lower 42% of the frame, serene graceful hands gently pressed together in a respectful Thai wai prayer gesture illuminated by warm amber candlelight, softly flanked in the lower foreground by a gleaming antique bronze alms bowl with soft golden lotus petals, gentle incense mist, and delicate drifting golden bokeh particles across a dark polished surface. The entire upper 55% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric sky with minimal subtle starlight bokeh, providing generous negative space for centered typography overlay. Warm golden rim lighting, rich skin, bronze, and petal textures, ultra-detailed, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no watermark.',
                'square_prompt' => 'Luxury serene Buddhist spiritual editorial photography in a deep midnight-navy and warm champagne-gold palette symbolizing merit-making, compassion, and peaceful prayer. Positioned strictly within the lower 44% of the frame, graceful Thai hands pressed together in a calm wai prayer posture glowing with warm golden candlelight, accompanied low in the foreground by a blooming soft cream-and-gold lotus flower, warm brass candle bowl, delicate wisps of golden light dust, and shimmering amber bokeh rising gently from the bottom edge. The entire upper 52% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with very subtle soft bokeh for crisp centered typography overlay. Rich bronze, lotus petal, and warm lighting textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no watermark.',
            ],
            'meta_description' => 'รวม 3 วิธีหนุนให้เบอร์มงคลมีพลังมากขึ้นด้วยตัวคุณ ทั้งการทำบุญตักบาตร การมีเมตตา และการสวดมนต์ เสริมสติ สมาธิ ความปิติ และดึงดูดสิ่งดีๆ เข้าสู่ชีวิตจาก Supernumber',
            'keywords' => 'หนุนเบอร์มงคล, เสริมพลังเบอร์มงคล, ทำบุญตักบาตร, มีเมตตา, สวดมนต์, เบอร์มงคลสายบุญ, Supernumber',
            'lsi_keywords' => 'วิธีเสริมดวงควบคู่เบอร์มงคล, พระในบ้าน, คู่เลขสายบุญ, คู่เลข 59 95, คู่เลข 45 54, คู่เลข 15 51, จิตใจสงบ, มีสติ',
            'recommended_numbers_heading' => 'เลือกชมเบอร์มงคลสายสติ ปัญญา และความสงบร่มเย็น',
            'recommended_number_groups' => [
                [
                    'title' => 'สายบุญและสติมั่นคง — 59 95 55 สิ่งศักดิ์สิทธิ์คุ้มครอง จิตใจสงบ',
                    'numbers' => ['59', '95', '55'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สายปัญญาและสมาธิ — 45 54 15 51 ความจำดี มีเหตุผล ผู้ใหญ่เมตตา',
                    'numbers' => ['45', '54', '15', '51'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'สายเมตตามหานิยม — 24 42 56 65 เอื้อเฟื้อ คนรอบข้างรักใคร่เกื้อกูล',
                    'numbers' => ['24', '42', '56', '65'],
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
<p><strong>แม้จะมีเบอร์มงคลช่วยเสริมให้ดวงดีขึ้นแล้ว</strong> แต่เราก็ควรเพิ่มสิ่งที่ชาวพุทธแบบเราควรทำควบคู่ไปด้วย เพราะทุกอย่างจะส่งผลให้หลายๆ ด้านของคุณดีขึ้น ทั้ง <strong>สติ รูปลักษณ์ และความปิติ</strong> หากเราทำดีด้วยความจริงใจและเต็มใจ ยังไงก็ต้องมีแต่สิ่งดีๆ กลับมาแน่นอนครับ</p>
</blockquote>

<p>หลายคนอาจสงสัยว่า เมื่อเปลี่ยนมาใช้เบอร์โทรศัพท์มงคลที่คัดสรรมาอย่างดีแล้ว จำเป็นต้องทำสิ่งใดเพิ่มเติมอีกหรือไม่ คำตอบคือ <strong>“จำเป็นมากครับ”</strong> เพราะเบอร์มงคลเปรียบเสมือนลมส่งท้ายที่ช่วยให้เส้นทางชีวิตราบรื่นขึ้น แต่ตัวผู้ใช้นี่แหละคือหางเสือสำคัญ หากใจเรานิ่ง สติมั่นคง และหมั่นสร้างพลังบุญอย่างสม่ำเสมอ พลังดีๆ จากตัวเลขก็ยิ่งเปล่งประกายและดึงดูดโอกาสดีๆ เข้ามาได้ชัดเจนขึ้น</p>

<h2>1. ทำบุญตักบาตร และดูแล “พระในบ้าน”</h2>

<p>หาเวลาว่างตื่นเช้ามาทำบุญตักบาตร เข้าวัด ปล่อยนกปล่อยปลา เพื่อฝึกจิตใจให้สงบและรู้จักการแบ่งปันตั้งแต่เริ่มต้นวัน การได้ลงมือทำความดีในยามเช้าช่วยให้จิตใจผ่องใส เบาสบาย และพร้อมรับมือกับทุกเรื่องราวตลอดทั้งวัน</p>

<p>แต่หากวันไหนไม่สะดวกไปวัดหรือใส่บาตรพระ อย่าลืมว่า <strong>“พ่อแม่เรานี่แหละคือพระในบ้าน”</strong> เพียงแค่ดูแลเอาใจใส่ พูดจาอ่อนโยน ไถ่ถามสารทุกข์สุกดิบ หรือทำให้ท่านมีรอยยิ้มและความสุข วันนั้นก็จะเป็นวันที่ดีและเต็มไปด้วยความเป็นสิริมงคลของคุณแล้วครับ</p>

<ul>
<li><strong>เริ่มต้นง่ายๆ ในชีวิตประจำวัน:</strong> ตั้งใจใส่บาตรในวันที่สะดวก หรือแบ่งปันอาหารให้ผู้ที่ขาดแคลนด้วยใจที่เต็มใจ</li>
<li><strong>ทำบุญใกล้ตัวที่สุด:</strong> โทรหา พูดคุย หรือดูแลคุณพ่อคุณแม่และผู้มีพระคุณอย่างสม่ำเสมอ</li>
</ul>

<h2>2. มีเมตตา เอื้อเฟื้อ ควบคู่กับการมีสติ</h2>

<p>ความเมตตาเป็นสิ่งที่สำคัญมากๆ เพราะความเมตตา เอื้อเฟื้อ และรู้จักทำทานแก่คนรอบข้างหรือสัตว์โลก เป็นสิ่งที่จำเป็นและควรทำอย่างยิ่ง เพราะตัวเรานั้นไม่ได้อยู่เพียงลำพังบนโลกใบนี้</p>

<p>เมื่อเรามีความเมตตา ควบคู่กับการมีสติ ไม่ใจร้อน ไม่ตัดสินผู้อื่นด้วยอารมณ์ บรรยากาศรอบตัวจะค่อยๆ เปลี่ยนไป คนรอบข้างจะรู้สึกสบายใจเมื่ออยู่ใกล้ เกิดมิตรภาพและความช่วยเหลือเกื้อกูลกันมากขึ้น แล้วชีวิตก็จะดีขึ้นอย่างเป็นธรรมชาติทั้งเรื่องงาน ความสัมพันธ์ และความสุขใจ</p>

<ul>
<li><strong>เมตตาทางคำพูด:</strong> เลือกใช้ถ้อยคำที่สุภาพ ให้กำลังใจ และรับฟังผู้อื่นอย่างเข้าใจ</li>
<li><strong>เมตตาทางใจ:</strong> ฝึกปล่อยวางความขุ่นเคือง มีสติรู้เท่าทันอารมณ์ก่อนโต้ตอบในทุกสถานการณ์</li>
</ul>

<h2>3. สวดมนต์ เติมพลังสงบและสมาธิ</h2>

<p>การสวดมนต์ช่วยให้จิตใจเราสงบ และยังช่วยให้เรามีสมาธิ มีความจำที่ดี ลองสังเกตกันดูนะครับว่า หากเราตั้งใจสวดมนต์อย่างจดจ่ออยู่กับบทสวดและลมหายใจ จิตใจที่เคยฟุ้งซ่านหรือเหน็ดเหนื่อยจะค่อยๆ สงบนิ่งลงโดยที่เราแทบไม่รู้ตัว</p>

<p>เพียงแบ่งเวลาสักวันละ 5 ถึง 15 นาทีก่อนนอนหรือตอนเช้า สวดบทสั้นๆ ด้วยความตั้งใจและแผ่เมตตาให้ตนเองและผู้อื่น จะช่วยให้หลับสบายขึ้น ตื่นมาพร้อมสมองที่ปลอดโปร่ง และตัดสินใจเรื่องสำคัญในชีวิตได้อย่างรอบคอบมากขึ้น</p>

<table>
<thead>
<tr>
<th>แนวทางเสริมพลังใจ</th>
<th>สิ่งที่เกิดขึ้นกับตัวคุณ</th>
<th>ผลลัพธ์ที่ช่วยหนุนเบอร์มงคล</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>ทำบุญตักบาตร / ดูแลพระในบ้าน</strong></td>
<td>ใจผ่องใส มีความปิติ รู้จักการให้</td>
<td>เปิดรับโอกาสดีๆ และพลังความช่วยเหลือจากคนรอบข้าง</td>
</tr>
<tr>
<td><strong>มีเมตตา และไม่ใจร้อน</strong></td>
<td>รูปลักษณ์อ่อนโยน น่าเข้าหา มีสติมั่นคง</td>
<td>หนุนเสน่ห์เมตตา ความสัมพันธ์ และการเจรจาราบรื่น</td>
</tr>
<tr>
<td><strong>สวดมนต์สม่ำเสมอ</strong></td>
<td>จิตใจสงบนิ่ง มีสมาธิและความจำที่ดี</td>
<td>ช่วยตัดสินใจแม่นยำ เสริมพลังสติและปัญญาให้เด่นชัด</td>
</tr>
</tbody>
</table>

<h2>บทสรุป: พลังเบอร์ที่ดีที่สุด เริ่มจากใจที่ดีของคุณ</h2>

<p>เบอร์มงคลเป็นตัวช่วยที่ดีที่ช่วยจัดจังหวะชีวิตและเสริมพลังให้ราบรื่นขึ้น แต่สิ่งที่จะทำให้พลังดีนั้นอยู่กับเราอย่างยั่งยืนก็คือ <strong>การกระทำและจิตใจที่ดีของเราเอง</strong> ลองเริ่มจากสิ่งเล็กๆ อย่างการทำบุญตามกำลัง การมีเมตตาต่อคนรอบตัว และแบ่งเวลาสวดมนต์ให้ใจสงบทุกวัน แล้วคุณจะสัมผัสได้เองว่าทั้งสติ รูปลักษณ์ และความปิติในชีวิตค่อยๆ ดีขึ้นอย่างชัดเจนครับ</p>

<p>หากคุณกำลังมองหาเบอร์มงคลสายสติ ปัญญา และความสงบร่มเย็น เช่น กลุ่มเลข <strong>59 95</strong>, <strong>45 54</strong>, <strong>15 51</strong> หรือกลุ่มเมตตามหานิยมอย่าง <strong>24 42</strong> และ <strong>56 65</strong> สามารถเลือกชมเบอร์ว่างจริงได้จากรายการแนะนำด้านล่างนี้ หรือปรึกษาทีม Supernumber ได้ที่ LINE <strong>@supernumber</strong> ครับ</p>
HTML;
    }
}
