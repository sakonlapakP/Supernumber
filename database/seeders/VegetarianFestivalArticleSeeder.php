<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class VegetarianFestivalArticleSeeder extends Seeder
{
    public const SLUG = 'vegetarian-festival';

    public const PUBLISH_DATE = '2027-09-29';

    public const PUBLISH_TIME = '09:09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/vegetarian-festival/vegetarian-festival_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/vegetarian-festival/vegetarian-festival.png';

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

        $plan = ArticlePlan::query()
            ->whereYear('publish_date', 2027)
            ->where(function ($query): void {
                $query->where('topic', 'like', '%กินเจ%')
                    ->orWhereDate('publish_date', self::PUBLISH_DATE);
            })
            ->orderByRaw('CASE WHEN topic LIKE ? THEN 0 ELSE 1 END', ['%กินเจ%'])
            ->first();

        $planData = [
            'publish_date' => self::PUBLISH_DATE,
            'publish_time' => self::PUBLISH_TIME,
            'type' => 'วันมู',
            'topic' => 'เทศกาลกินเจ',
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
            'title' => 'เทศกาลกินเจ 2570 วันที่เท่าไหร่? ข้อห้าม ผักฉุน 5 ชนิด เคล็ดลับกินเจได้ทั้งบุญและสุขภาพ พร้อมคู่เลขมงคลสายบุญ',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'เทศกาลกินเจ ปี 2570 ตรงกับวันที่ 30 กันยายน – 8 ตุลาคม 2570 (วันล้างท้อง 29 กันยายน) รวมครบทั้งความหมายเทศกาลเจี๊ยะฉ่าย ผักฉุน 5 ชนิดที่ต้องงด วิธีเตรียมตัวและเคล็ดลับกินเจไม่ให้อ้วน พร้อมคู่เลขมงคลเสริมบุญ สุขภาพ และความสงบร่มเย็น',
            'fb_post_message' => "เทศกาลกินเจ 2570 (เจี๊ยะฉ่าย — ขึ้น 1–9 ค่ำ เดือน 9 จีน)\n\nปี 2570 ตรงกับวันที่ 30 กันยายน – 8 ตุลาคม 2570\nวันล้างท้อง: วันพุธที่ 29 กันยายน 2570\n\nรวมครบจบในบทความเดียว: ที่มาและความหมายของการถือศีลกินเจ ตารางผักฉุน 5 ชนิดและสิ่งที่ต้องงด เคล็ดลับกินเจให้ได้ทั้งบุญและสุขภาพ พร้อมคู่เลขมงคลสายบุญและความสงบ 59/95, 55, 45/54, 56/65\n\nอ่านเพิ่มเติมได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_LINK,
            'line_broadcast_message' => "เทศกาลกินเจ 2570 (30 ก.ย. – 8 ต.ค. 2570, วันล้างท้อง 29 ก.ย.) รวมข้อห้าม ผักฉุน 5 ชนิด เคล็ดลับสุขภาพ และคู่เลขสายบุญ 59, 55, 45, 56\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "เทศกาลกินเจ 2570 (30 กันยายน – 8 ตุลาคม 2570)\nวันล้างท้อง: วันพุธที่ 29 กันยายน 2570\n\n9 วันแห่งการชำระกาย วาจา ใจ ละเว้นเนื้อสัตว์และผักฉุน 5 ชนิด เพื่อเสริมสิริมงคลและสุขภาพที่ดี พร้อมพลังคู่เลขมงคลสายบุญ 59/95, 55, 45/54, 56/65\n\nอ่านบทความเต็มได้ทาง www.supernumber.co.th\n\n#เทศกาลกินเจ #กินเจ2570 #สายบุญ #เบอร์มงคล #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury editorial food and cultural photography for the Thai Vegetarian Festival positioned entirely in the lower half of the frame, featuring a refined dark slate table displaying elegant minimalist bowls of golden vegetarian dishes (crispy tofu, braised shiitake mushrooms, fresh green bok choy, lotus seeds, and clear herbal tea in ceramic cups), white blooming lotus flowers, delicate warm glowing yellow paper lanterns resting softly at the lower left and right corners, and gentle wisps of temple incense smoke in the background, set against a deep charcoal-amber and warm dark espresso atmospheric backdrop fading smoothly into generous clean dark negative space across the upper 45 percent of the frame for typography, cinematic soft golden rim lighting, ultra-detailed, rich textures, 16:9 widescreen aspect ratio, no text, no letters, no watermark',
                'square_prompt' => 'Luxury editorial food and cultural photography for the Thai Vegetarian Festival positioned entirely in the lower half of the frame, featuring an elegant dark wooden altar-style table arranged with refined ceramic bowls of golden vegetarian delicacies (braised shiitake mushrooms, silky tofu, fresh green bok choy, lotus seeds, and warm amber tea in porcelain cups), blooming white lotus flowers, softly glowing warm yellow silk lanterns resting at the far lower sides, and delicate incense wisps drifting near the horizon, set against a deep warm charcoal and dark espresso atmospheric background fading smoothly into generous clean dark negative space across the upper 45 percent of the frame for typography, cinematic golden rim lighting, ultra-detailed, rich textures, 1:1 square aspect ratio, no text, no letters, no watermark',
            ],
            'meta_description' => 'เทศกาลกินเจ 2570 ตรงกับ 30 ก.ย. – 8 ต.ค. 2570 (วันล้างท้อง 29 ก.ย.) รวมผักฉุน 5 ชนิด ข้อห้าม เคล็ดลับกินเจสุขภาพดี และคู่เลขสายบุญ 59, 55, 45, 56',
            'keywords' => 'เทศกาลกินเจ, กินเจ 2570, วันล้างท้อง, ผักฉุน 5 ชนิด, ข้อห้ามกินเจ, คู่เลขสายบุญ',
            'lsi_keywords' => '30 กันยายน 2570, 29 กันยายน 2570, เจี๊ยะฉ่าย, ขึ้น 1 ค่ำ เดือน 9 จีน, อาหารเจสุขภาพ, กินเจไม่ให้อ้วน, คู่เลข 59 95, คู่เลข 55, คู่เลข 45 54, คู่เลข 56 65',
            'recommended_numbers_heading' => 'เบอร์มงคลสายบุญ สุขภาพ จิตใจสงบ และความเจริญรุ่งเรือง',
            'recommended_number_groups' => [
                [
                    'title' => 'คู่เลข 59, 95 — บุญบารมี สิ่งศักดิ์สิทธิ์คุ้มครอง แคล้วคลาดปลอดภัย',
                    'numbers' => ['59', '95'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 55 — จิตใจสงบร่มเย็น มีสติมั่นคง สุขภาพและชีวิตราบรื่น',
                    'numbers' => ['55'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 45, 54 — สติปัญญาลึกซึ้ง คำพูดน่าเชื่อถือ ผู้ใหญ่ไว้วางใจ',
                    'numbers' => ['45', '54'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 56, 65 — ความอุดมสมบูรณ์ การเงินคล่องตัว ใจเย็นเป็นสุข',
                    'numbers' => ['56', '65'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
            ],
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 9, 29, 9, 9, 0, 'Asia/Bangkok'),
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>เทศกาลกินเจ (เจี๊ยะฉ่าย) — ขึ้น 1 ค่ำ ถึง 9 ค่ำ เดือน 9 ตามปฏิทินจันทรคติจีน</strong><br>
<strong>9 วันแห่งการถือศีล งดเว้นเนื้อสัตว์ ชำระกาย วาจา และจิตใจให้ผ่องใส</strong></p>
<p>สำหรับปีพุทธศักราช 2570 เทศกาลกินเจตรงกับวันที่ <strong>30 กันยายน – 8 ตุลาคม 2570</strong> โดยมี<strong>วันล้างท้อง</strong>ตรงกับ<strong>วันพุธที่ 29 กันยายน 2570</strong></p>
</blockquote>

<p><strong>เทศกาลกินเจ</strong> หรือที่ชาวจีนเรียกว่า <strong>ประเพณีถือศีลกินผัก (เจี๊ยะฉ่าย / เก้าอ๊วงเจ)</strong> เป็นเทศกาลสำคัญที่จัดขึ้นเป็นประจำทุกปีตลอดระยะเวลา 9 วัน 9 คืน ในช่วง<strong>วันขึ้น 1 ค่ำ ถึงวันขึ้น 9 ค่ำ เดือน 9 ตามปฏิทินจันทรคติจีน</strong> เพื่อน้อมบูชาพระพุทธเจ้าและองค์กิ้วอ้วงฮุกโจ้ว (ดาวนพเคราะห์ทั้งเก้า) พร้อมฝึกฝนตนเองให้มีเมตตา ละเว้นการเบียดเบียนชีวิตสัตว์ และรักษาสมดุลให้ทั้งร่างกายและจิตใจ</p>

<p>ในปี <strong>2570</strong> เทศกาลกินเจตรงกับ<strong>วันพฤหัสบดีที่ 30 กันยายน ถึงวันศุกร์ที่ 8 ตุลาคม 2570</strong> โดยผู้ที่ตั้งใจถือศีลกินเจอย่างเคร่งครัดมักเริ่ม<strong>วันล้างท้อง</strong>ล่วงหน้าใน<strong>วันพุธที่ 29 กันยายน 2570</strong> เพื่อปรับระบบย่อยอาหารและล้างสิ่งตกค้างจากเนื้อสัตว์ก่อนเริ่มต้นวันแรกของเทศกาลอย่างสมบูรณ์</p>

<h2>1. ความหมายที่แท้จริงของการกินเจ (ไม่ใช่แค่เรื่องอาหาร)</h2>

<p>คำว่า <strong>“เจ”</strong> ในภาษาจีนมีความหมายว่า <strong>“อุโบสถ”</strong> หรือการรักษาศีล ดังนั้นการกินเจอย่างแท้จริงจึงประกอบด้วยหลักสำคัญ 3 ประการควบคู่กัน ได้แก่</p>

<ul>
<li><strong>การบริโภคอาหารบริสุทธิ์:</strong> งดเว้นเนื้อสัตว์ นม เนย ไข่ และผลิตภัณฑ์จากสัตว์ รวมถึงผักฉุน 5 ชนิดที่มีกลิ่นแรง เพื่อช่วยลดการกระตุ้นอารมณ์และความเร่าร้อนในร่างกาย</li>
<li><strong>การรักษาศีลและวาจา:</strong> พูดจาสุภาพ หลีกเลี่ยงคำหยาบ การนินทา หรือคำพูดที่ทำให้ผู้อื่นเจ็บช้ำน้ำใจ</li>
<li><strong>การชำระจิตใจให้สงบ:</strong> ฝึกความอดทน มีสติ เมตตา กรุณา ไม่โกรธง่าย และทำจิตใจให้เบิกบานแจ่มใสตลอดช่วงเทศกาล</li>
</ul>

<h2>2. ผักฉุน 5 ชนิดและข้อห้ามสำคัญในช่วงเทศกาลกินเจ</h2>

<p>หลายคนอาจสงสัยว่าเหตุใดอาหารเจจึงต้องงดผักบางชนิด ตามหลักความเชื่อจีนโบราณระบุว่า<strong>ผักฉุน 5 ชนิด</strong>มีธาตุร้อนและกลิ่นแรง ส่งผลให้การทำงานของอวัยวะภายในเสียสมดุลและกระตุ้นให้เกิดอารมณ์แปรปรวน จึงจัดเป็นข้อห้ามหลักของอาหารเจ</p>

<table>
<thead>
<tr>
<th>หมวดหมู่</th>
<th>รายการที่ต้องงดในช่วงกินเจ</th>
<th>เหตุผลตามความเชื่อ / คำแนะนำ</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>ผักฉุน 5 ชนิด</strong></td>
<td>กระเทียม, หัวหอม (หอมใหญ่/หอมแดง/ต้นหอม), หลักเกียว (กระเทียมโทนจีน), กุยช่าย และใบยาสูบ (บุหรี่/ยาเส้น)</td>
<td>เชื่อว่าทำลายพลังธาตุทั้งห้าและกระตุ้นจิตใจให้เร่าร้อน ไม่สงบ</td>
</tr>
<tr>
<td><strong>เนื้อสัตว์และผลิตภัณฑ์จากสัตว์</strong></td>
<td>เนื้อสัตว์ทุกชนิด อาหารทะเล น้ำปลา กะปิ นมวัว ชีส เนย ไข่ไก่/ไข่เป็ด และน้ำผึ้ง</td>
<td>ละเว้นการเบียดเบียนชีวิตและลดภาระระบบย่อยอาหาร</td>
</tr>
<tr>
<td><strong>อาหารรสจัดและของมึนเมา</strong></td>
<td>เครื่องดื่มแอลกอฮอล์ สุรา ของหมักดองบางชนิด และอาหารรสเผ็ดจัด/เค็มจัดเกินไป</td>
<td>เพื่อให้มีสติครบถ้วนและรักษาสุขภาพกระเพาะอาหารในช่วงถือศีล</td>
</tr>
<tr>
<td><strong>พฤติกรรมที่ควรหลีกเลี่ยง</strong></td>
<td>การพูดคำหยาบ การทะเลาะเบาะแว้ง การฆ่าสัตว์ หรือการใช้ภาชนะปะปนกับอาหารคาว</td>
<td>รักษาความบริสุทธิ์ทั้งกาย วาจา ใจ และความสบายใจตลอด 9 วัน</td>
</tr>
</tbody>
</table>

<h2>3. วิธีเตรียมตัวก่อนเริ่มกินเจ และวันล้างท้อง 29 กันยายน 2570</h2>

<p>สำหรับมือใหม่หรือผู้ที่ทำงานประจำ การเตรียมตัวล่วงหน้าเพียงเล็กน้อยจะช่วยให้การกินเจตลอด 9 วันราบรื่น ไม่หิวโหย และได้ประโยชน์สูงสุด</p>

<ol>
<li><strong>ล้างท้องอย่างถูกวิธีในวันที่ 29 กันยายน 2570:</strong> ค่อยๆ ลดปริมาณเนื้อสัตว์ตั้งแต่ช่วงบ่ายหรือมื้อเย็น หันมารับประทานผักผลไม้ เต้าหู้ และน้ำเปล่ามากขึ้น พร้อมล้างทำความสะอาดภาชนะที่จะใช้แยกสำหรับอาหารเจ</li>
<li><strong>วางแผนแหล่งโปรตีนจากพืช:</strong> อาหารเจส่วนใหญ่มีแป้งสูง หากวางแผนเลือกโปรตีนจากเต้าหู้ ถั่วเหลือง โปรตีนเกษตร เห็ดหอม ถั่วเมล็ดแห้ง และธัญพืช จะช่วยให้อิ่มนานและไม่เพลีย</li>
<li><strong>สังเกตสัญลักษณ์ธงเจสีเหลือง:</strong> เลือกซื้ออาหารและเครื่องปรุงที่มีเครื่องหมายรับรอง “เจ” หรือเช็กฉลากโภชนาการว่าไม่มีส่วนผสมของนม ไข่ น้ำปลา และผงปรุงรสจากสัตว์</li>
<li><strong>แต่งกายสุภาพโทนสีขาว:</strong> ผู้ที่ตั้งใจไปสวดมนต์ที่ศาลเจ้าหรือโรงเจนิยมสวมชุดสีขาวสะอาดตาเพื่อสื่อถึงความบริสุทธิ์และลดความยึดติดทางโลก</li>
</ol>

<h2>4. เคล็ดลับกินเจให้ได้ทั้งบุญและสุขภาพ (ไม่อ้วน ไม่ขาดสารอาหาร)</h2>

<p>ปัญหาที่พบบ่อยของคนกินเจคือรู้สึกอ่อนเพลีย หิวบ่อย หรือน้ำหนักขึ้นเพราะอาหารเจตามท้องตลาดมักเน้นผัด ทอด และแป้งขัดขาว ลองปรับพฤติกรรมง่ายๆ ด้วย 4 ข้อนี้ครับ</p>

<ul>
<li><strong>ลดของทอด เน้นต้ม นึ่ง อบ ยำ:</strong> เลือกเมนูต้มจับฉ่าย แกงจืดเต้าหู้สาหร่าย เห็ดตุ๋นยาจีน หรือยำวุ้นเส้นเจ แทนหมี่ซั่วผัดน้ำมันหรือเต้าหู้ทอดกรอบทุกมื้อ</li>
<li><strong>เพิ่มผักหลากสีและข้าวกล้อง:</strong> แทนที่ข้าวขาวล้วนด้วยข้าวกล้อง ข้าวไรซ์เบอร์รี หรือเพิ่มธัญพืชต้มอย่างลูกเดือยและเม็ดบัว เพื่อรับใยอาหารและวิตามินบีครบถ้วน</li>
<li><strong>ควบคุมโซเดียมจากซอสและของสำเร็จรูป:</strong> หมั่นจิบน้ำเปล่าสะอาดตลอดวัน เพื่อลดอาการบวมน้ำและช่วยระบบขับถ่ายทำงานคล่องตัว</li>
<li><strong>พักผ่อนให้เพียงพอและฝึกสติ:</strong> เมื่ออาหารย่อยง่ายและจิตใจสงบ ร่างกายจะรู้สึกเบาสบาย นอนหลับลึกขึ้น และสดชื่นกว่าเดิมอย่างเห็นได้ชัด</li>
</ul>

<h2>5. เสริมสิริมงคลสายบุญ สุขภาพ และความสงบร่มเย็นด้วยคู่เลขมงคล</h2>

<p>ช่วงเทศกาลกินเจถือเป็นจังหวะดีในการ “รีเซ็ตพลังงานชีวิต” ทั้งการดูแลสุขภาพ การตั้งจิตเมตตา และการคัดกรองสิ่งดีๆ เข้ามาอยู่รอบตัว รวมถึงตัวเลขที่เราใช้งานเป็นประจำทุกวัน หากคุณต้องการเสริมพลังด้าน<strong>บุญบารมี จิตใจสงบ สติปัญญา และความอุดมสมบูรณ์</strong> ลองสังเกตคู่เลขมงคลกลุ่มนี้ครับ</p>

<ul>
<li><strong>คู่เลข 59, 95 (บุญบารมีและสิ่งศักดิ์สิทธิ์คุ้มครอง):</strong> เด่นเรื่องศรัทธา ความแคล้วคลาดปลอดภัย สัญชาตญาณเฉียบคม และมีสติในการตัดสินใจ</li>
<li><strong>คู่เลข 55 (จิตใจสงบร่มเย็นและสุขภาพราบรื่น):</strong> เหมาะกับผู้ที่ต้องการความนิ่งสงบ ลดความเครียดสะสม ใช้ชีวิตอย่างสมดุลและมีเหตุผล</li>
<li><strong>คู่เลข 45, 54 (สติปัญญาและความน่าเชื่อถือ):</strong> เสริมการสื่อสารที่สุภาพมีหลักการ ผู้ใหญ่เมตตาให้ความไว้วางใจ งานเดินหน้ามั่นคง</li>
<li><strong>คู่เลข 56, 65 (ความอุดมสมบูรณ์และเมตตา):</strong> ดึงดูดความคล่องตัวด้านการเงิน ความสบายใจ และโอกาสดีๆ เข้ามาอย่างต่อเนื่อง</li>
</ul>

<p>เทศกาลกินเจปี 2570 นี้ ขอให้ทุกท่านอิ่มบุญ อิ่มใจ สุขภาพแข็งแรง และชีวิตราบรื่นตลอดทั้ง 9 วัน สามารถเลือกชมเบอร์มงคลว่างจริงที่สอดคล้องกับคู่เลขสายบุญและความสงบร่มเย็นได้จากรายการด้านล่าง หรือเช็กความหมายเบอร์ปัจจุบันของคุณได้ฟรีที่หน้าวิเคราะห์เบอร์ของ Supernumber ครับ</p>
HTML;
    }
}
