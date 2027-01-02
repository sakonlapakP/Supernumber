<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class BadNumber2772ArticleSeeder extends Seeder
{
    public const SLUG = 'bad-number-27-72-money-drain';

    public const PUBLISH_DATE = '2027-06-21';

    public const PUBLISH_TIME = '09:09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/bad-number-27-72-money-drain/bad-number-27-72-money-drain_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/bad-number-27-72-money-drain/bad-number-27-72-money-drain.png';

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

        $openPlan = ArticlePlan::query()
            ->whereDate('publish_date', self::PUBLISH_DATE)
            ->where('is_lottery', false)
            ->whereNull('article_id')
            ->orderBy('id')
            ->first();

        $planData = [
            'publish_date' => self::PUBLISH_DATE,
            'publish_time' => self::PUBLISH_TIME,
            'type' => 'บทวิเคราะห์',
            'topic' => $article->title,
            'is_lottery' => false,
        ];
        if (Schema::hasColumn('article_plans', 'article_id')) {
            $planData['article_id'] = $article->id;
        }
        if (Schema::hasColumn('article_plans', 'status')) {
            $planData['status'] = ArticlePlan::STATUS_DONE;
        }

        if ($openPlan) {
            $openPlan->update($planData);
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
            'title' => 'เช็กเบอร์มือถือด่วน! 27 / 72 “คู่เลขเสีย สูบเงิน” หาได้เท่าไหร่ก็รั่วไหล เก็บเงินไม่อยู่',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'เจาะลึกความหมายคู่เลขเสีย 27 / 72 “คู่เลขเสีย สูบเงิน” ตามหลักพลังตัวเลข ทำไมหาเงินเก่งแต่เก็บไม่อยู่ มีเหตุให้เสียเงินและถูกเบียดเบียนตลอดเวลา พร้อม 5 สัญญาณเตือน ผลกระทบตามตำแหน่งในเบอร์ และคู่เลขมงคลเก็บเงินทดแทน',
            'fb_post_message' => "เช็กเบอร์มือถือด่วน! คุณมีคู่เลข 27 / 72 ซ่อนอยู่หรือไม่?\n\n27 / 72 ฉายา “คู่เลขเสีย สูบเงิน” หาเงินมาได้เท่าไหร่ก็มีเหตุให้ไหลออก ถูกคนรอบข้างเบียดเบียน ยืมแล้วไม่คืน ควบคุมรายจ่ายได้ยาก แถมกระทบความรักและคนรอบข้าง\n\nอ่านครบในบทความเดียว: พลังดาวจันทร์ปะทะดาวเสาร์ 5 สัญญาณเตือน ตำแหน่งไหนแรงสุด และคู่เลขเก็บเงิน-ดึงดูดทรัพย์ที่ควรเลือกแทน (56/65, 46/64, 24/42, 36/63)\n\nอ่านเพิ่มเติมได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_LINK,
            'line_broadcast_message' => "เช็กเบอร์มือถือด่วน! 27 / 72 “คู่เลขเสีย สูบเงิน” หาได้เท่าไหร่ก็เก็บไม่อยู่ พร้อมวิธีแก้และคู่เลขเก็บทรัพย์ทดแทน\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "27 / 72 “คู่เลขเสีย สูบเงิน”\n\nหาเงินมาเหนื่อยแค่ไหน แต่เงินก็ไหลออกไม่หยุด มีคนคอยผลาญหรือยืมเงินแล้วไม่ได้คืน แถมยังเหนื่อยใจกับเรื่องความรักและคนรอบข้าง\n\nรีบเช็ก 7 ตัวท้ายเบอร์มือถือของคุณตอนนี้เลย หากพบ 27 หรือ 72 แนะนำศึกษาวิธีแก้ทางและคู่เลขเก็บเงินที่เหมาะสม เช่น 56/65, 46/64, 24/42, 36/63\n\nอ่านบทความเต็มได้ที่ www.supernumber.co.th\n\n#คู่เลขเสีย #เลข27 #เลข72 #เบอร์มงคล #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Dramatic luxury editorial conceptual photography representing money draining away, positioned entirely in the lower half of the frame: a sleek dark leather wallet hovering mid-air above a reflective dark violet tiled studio floor, caught inside a luminous vertical beam of electric blue-violet tractor light that gently pulls glowing translucent banknotes and faint floating sparks upward from the open wallet toward the center, subtle crimson-orange ambient mist around the light edges, deep royal midnight-purple and dark indigo cosmic studio backdrop fading smoothly into vast clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic volumetric lighting, ultra-detailed, rich textures, 16:9 widescreen aspect ratio, no text, no numbers, no letters, no watermark',
                'square_prompt' => 'Dramatic luxury editorial conceptual photography representing money draining away, positioned entirely in the lower half of the frame: a sleek dark leather wallet hovering mid-air above a reflective dark violet tiled studio floor, caught inside a luminous vertical beam of electric blue-violet tractor light pulling glowing translucent banknotes and soft golden-red floating sparks upward from the open wallet, deep royal midnight-purple and dark indigo cosmic studio backdrop fading smoothly into vast clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic volumetric lighting, ultra-detailed, rich textures, 1:1 square aspect ratio, no text, no numbers, no letters, no watermark',
            ],
            'meta_description' => 'เจาะลึกความหมาย 27 / 72 “คู่เลขเสีย สูบเงิน” ทำไมหาได้เท่าไหร่ก็รั่วไหล เก็บเงินไม่อยู่ โดนเบียดเบียน เช็กสัญญาณเตือนและคู่เลขเก็บทรัพย์ทดแทน',
            'keywords' => 'เลข 27 72, คู่เลขเสีย สูบเงิน, คู่เลขเสีย, เบอร์เก็บเงินไม่อยู่, เช็กเบอร์มือถือ, เบอร์มงคลการเงิน',
            'lsi_keywords' => 'ความหมายเลข 27, ความหมายเลข 72, หนี้ล้นพ้นตัว, เงินรั่วไหล, ดาวจันทร์ปะทะดาวเสาร์, คู่เลขเก็บเงิน, คู่เลข 56 65, คู่เลข 46 64, วิเคราะห์เบอร์มือถือฟรี',
            'recommended_numbers_heading' => 'เบอร์มงคลเก็บเงินอยู่ ดึงดูดทรัพย์ (คัดกรองไร้เลข 27 และ 72)',
            'recommended_number_groups' => [
                [
                    'title' => 'คู่เลข 56, 65 — เก็บเงินอยู่ บริหารทรัพย์เก่ง เงินทองมั่นคง',
                    'numbers' => ['56', '65'],
                    'excluded_numbers' => ['27', '72', '0', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 46, 64 — วาจาเรียกทรัพย์ ปิดการขายคล่อง เงินไหลเข้าสม่ำเสมอ',
                    'numbers' => ['46', '64'],
                    'excluded_numbers' => ['27', '72', '0', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 24, 42 — เมตตาอุปถัมภ์ การเงินนุ่มนวล ค้าขายราบรื่น',
                    'numbers' => ['24', '42'],
                    'excluded_numbers' => ['27', '72', '0', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 36, 63 — ดึงดูดรายได้ก้อนโต เสน่ห์การค้า ขจัดพลังติดขัด',
                    'numbers' => ['36', '63'],
                    'excluded_numbers' => ['27', '72', '0', '38', '83', '13', '31'],
                ],
            ],
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 6, 21, 9, 9, 0, 'Asia/Bangkok'),
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>27 / 72 — “คู่เลขเสีย สูบเงิน”</strong><br>
<strong>หาเงินมาได้เท่าไหร่ ก็เหมือนมีลำแสงดูดเงินออกจากกระเป๋าตลอดเวลา</strong></p>
<p>ลองหยิบโทรศัพท์ขึ้นมาเช็ก 7 หลักท้ายของเบอร์คุณดูตอนนี้ หากพบคู่เลข <strong>27</strong> หรือ <strong>72</strong> เรียงติดกัน อาจเป็นสาเหตุสำคัญที่ทำให้คุณเหนื่อยเรื่องเงิน หนี้สินพอกพูน ถูกคนรอบข้างเบียดเบียน และเก็บเงินสำรองเผื่ออนาคตได้ยากครับ</p>
</blockquote>

<p>ในศาสตร์การวิเคราะห์เบอร์โทรศัพท์มงคล <strong>คู่เลข 27 และ 72</strong> ถูกจัดอยู่ในกลุ่ม<strong>คู่เลขเสียระดับรุนแรงด้านการเงิน</strong> จนได้รับฉายาว่าเป็น <strong>“คู่เลขเสีย สูบเงิน”</strong> เพราะธรรมชาติของตัวเลขคู่นี้ไม่ได้ทำให้เจ้าของเบอร์ขี้เกียจหรือหาเงินไม่เก่ง ตรงกันข้าม หลายคนทำงานหนักและมีรายได้เข้ามาไม่น้อย แต่กลับ<strong>มีเหตุให้ต้องควักจ่ายไม่หยุด</strong> เหมือนมีรอยรั่วขนาดใหญ่ที่ดูดเงินออกไปทีละก้อนจนเหลือติดบัญชีไม่เท่าไหร่</p>

<h2>1. ทำไม 27 / 72 จึงมีพลัง “สูบเงิน” ตามหลักดวงดาว</h2>

<p>เมื่อแยกองค์ประกอบของตัวเลขตามหลักโหราศาสตร์ไทย จะเห็นการปะทะกันอย่างชัดเจนของดาวสองดวงที่มีพลังงานต่างกันสุดขั้ว</p>

<ul>
<li><strong>เลข 2 (ดาวจันทร์):</strong> ตัวแทนของ<em>กระแสเงินสด ความอ่อนไหว จิตใจ ความเมตตา และเสน่ห์ความรัก</em> เป็นพลังที่นุ่มนวลและต้องการความอบอุ่น</li>
<li><strong>เลข 7 (ดาวเสาร์):</strong> ตัวแทนของ<em>ความทุกข์ ภาระหนัก หนี้สิน ความเครียด ความกดดัน และการสูญเสียอย่างยืดเยื้อ</em></li>
</ul>

<p>เมื่อดาวจันทร์ (2) ประกบติดกับดาวเสาร์ (7) กลายเป็น <strong>27 หรือ 72</strong> จึงเปรียบเสมือน<strong>เงินสดและจิตใจที่ถูกภาระหนี้สินและความกดดันกดทับตลอดเวลา</strong> ส่งผลให้หาเงินมาเท่าไหร่ก็มักถูกดึงไปใช้กับปัญหาเดิมๆ ภาระคนอื่น หรือค่าใช้จ่ายที่ควบคุมไม่ได้</p>

<h2>2. 5 สัญญาณเตือนในชีวิตจริงของคนถือคู่เลข 27 / 72</h2>

<p>หากคุณมีเลข <strong>27</strong> หรือ <strong>72</strong> อยู่ใน 7 หลักท้ายของเบอร์มือถือ ลองสังเกตว่าตนเองกำลังเจออาการเหล่านี้หรือไม่</p>

<ol>
<li><strong>เงินเข้าปุ๊บ ออกปั๊บ เก็บเงินไม่อยู่:</strong> วางแผนออมเงินทีไร มักมีเรื่องฉุกเฉินเข้ามาให้ต้องใช้เงินก้อนทุกครั้ง เช่น ของเสีย ซ่อมรถ ค่ารักษา หรือรายจ่ายแฝงที่คาดไม่ถึง</li>
<li><strong>มีคนคอยผลาญและเบียดเบียนเรื่องเงิน:</strong> มักใจอ่อนให้คนรอบข้างหยิบยืมเงินแล้วไม่ได้คืน หรือต้องแบกรับภาระค่าใช้จ่ายแทนครอบครัว คนรัก หรือหุ้นส่วนอย่างเลี่ยงไม่ได้</li>
<li><strong>หนี้สินพอกพูน ลงทุนสะดุด:</strong> บริหารสภาพคล่องลำบาก ควบคุมรายจ่ายได้ยาก หากลงทุนผิดจังหวะอาจเกิดภาวะหมุนเงินไม่ทันหรือหนี้ล้นพ้นตัว</li>
<li><strong>ความรักอ่อนไหว คาราคาซัง:</strong> พลังลบของเลข 2 กับ 7 ไม่ได้กระทบแค่กระเป๋าเงิน แต่ยังทำให้จิตใจไม่มั่นคง ลังเล คิดมาก เจอปัญหาคนรักไม่เข้าใจหรือเรื่องมือที่สามแวะเวียนมากวนใจ</li>
<li><strong>คนรอบข้างสร้างประเด็นไม่รู้จบ:</strong> ต้องระวังการผิดใจ ทะเลาะเบาะแว้ง การถูกใส่ร้าย หรือถูกเลื่อยเก้าอี้ในที่ทำงาน เรียกว่าปัญหาเงิน งาน และความรักมักมาพร้อมกันจนแทบไม่มีเวลาพักหายใจ</li>
</ol>

<h2>3. ตำแหน่งของ 27 / 72 ในเบอร์มือถือ ส่งผลต่างกันอย่างไร</h2>

<p>ระดับความรุนแรงของคู่เลขเสีย 27 / 72 จะขึ้นอยู่กับตำแหน่งที่ปรากฏในเบอร์ 10 หลัก (โดยปกติจะไม่นับรหัสเครือข่าย 3 หลักแรก เช่น 08x, 09x, 06x)</p>

<table>
<thead>
<tr>
<th>ตำแหน่งในเบอร์ 10 หลัก</th>
<th>ระดับผลกระทบ</th>
<th>ลักษณะอาการที่มักพบ</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>2 ตัวท้าย (หลักที่ 9–10)</strong></td>
<td><strong>รุนแรงมาก</strong></td>
<td>ส่งผลตรงกับบทสรุปของการเงินและเงินเก็บ มักลงเอยด้วยหนี้สิน รายจ่ายหนัก หรือเก็บทรัพย์สินระยะยาวได้ยาก</td>
</tr>
<tr>
<td><strong>คู่ติดท้าย (หลักที่ 7–8, 8–9)</strong></td>
<td><strong>รุนแรง</strong></td>
<td>มีเหตุให้เสียเงินและถูกคนรอบข้างเบียดเบียนเป็นประจำ ส่งผลต่อทั้งสภาพคล่องและความสัมพันธ์ในครอบครัว</td>
</tr>
<tr>
<td><strong>กลางเบอร์ (หลักที่ 4–7)</strong></td>
<td><strong>ปานกลางถึงสูง</strong></td>
<td>มักทำงานเหนื่อยกว่าคนอื่น บริหารต้นทุนหรือคุมงบประมาณยาก มีเรื่องจุกจิกกวนใจจากเพื่อนร่วมงานและคนใกล้ตัว</td>
</tr>
<tr>
<td><strong>มีซ้ำหรือพ่วงคู่เสียอื่น (เช่น 027, 272, 273)</strong></td>
<td><strong>รุนแรงที่สุด</strong></td>
<td>พลังสูบเงินและความเครียดจะทวีคูณ แนะนำให้วางแผนเปลี่ยนเบอร์หรือคัดกรองเลขรอบข้างโดยเร็ว</td>
</tr>
</tbody>
</table>

<h2>4. เปรียบเทียบคู่เลข 27 / 72 กับคู่เลขมงคล “เก็บเงินอยู่”</h2>

<p>หากต้องการปิดรอยรั่วทางการเงินและสร้างฐานะให้มั่นคงขึ้น สิ่งแรกคือหลีกเลี่ยงคู่เลข <strong>27 / 72</strong> และเลือกคู่เลขที่ช่วย<strong>ทั้งหาเงินเก่งและวางแผนเก็บออมได้ดี</strong>เข้ามาแทน</p>

<ul>
<li><strong>คู่เลข 56, 65 (แทน 27/72 เพื่อการเก็บออม):</strong> เปลี่ยนจากเงินไหลออกเป็นการวางแผนการเงินเป็นระบบ รู้จักแบ่งเก็บแบ่งใช้ รายรับและรายจ่ายสมดุลมั่นคง</li>
<li><strong>คู่เลข 46, 64 (แทน 27/72 เพื่อกระแสเงินสด):</strong> เสริมเสน่ห์ในการเจรจา ปิดการขายคล่อง ดึงดูดเงินเข้าสม่ำเสมอโดยไม่ต้องเหนื่อยเกินกำลัง</li>
<li><strong>คู่เลข 24, 42 (แทน 27/72 เพื่อความเมตตาเชิงบวก):</strong> คงพลังดีของดาวจันทร์ (2) ไว้ แต่จับคู่กับดาวพุธ (4) เพื่อให้คนรอบข้างเกื้อกูลและค้าขายราบรื่น แทนการถูกเอาเปรียบ</li>
<li><strong>คู่เลข 36, 63 (แทน 27/72 เพื่อขจัดความติดขัด):</strong> พลิกบรรยากาศความรักและการเงินให้กลับมาสดใส มีพลังดึงดูดรายได้และโอกาสใหม่ๆ</li>
</ul>

<h2>5. คำแนะนำสำหรับคนที่กำลังใช้เบอร์มีเลข 27 / 72</h2>

<p>หากคุณตรวจสอบแล้วพบคู่เลข <strong>27</strong> หรือ <strong>72</strong> ในเบอร์ที่ใช้อยู่ อย่าเพิ่งตื่นตระหนกครับ สิ่งที่ทำได้ทันทีคือ</p>

<ul>
<li><strong>จัดระเบียบรายรับ-รายจ่ายอย่างจริงจัง:</strong> แยกบัญชีเงินเก็บออกจากบัญชีใช้จ่าย และตั้งสติก่อนให้ใครหยิบยืมเงินหรือค้ำประกันทุกครั้ง</li>
<li><strong>เช็กภาพรวมเบอร์ทั้ง 7 ตัวท้าย:</strong> ดูว่ามีเลขมงคลมาช่วยพยุงหรือมีคู่เสียอื่นซ้อนอยู่ด้วยหรือไม่ โดยสามารถตรวจสอบฟรีได้ที่หน้าวิเคราะห์เบอร์ของ Supernumber</li>
<li><strong>หากพร้อมเปลี่ยนเบอร์ใหม่:</strong> เลือกเบอร์ที่ปราศจากเลข <strong>27, 72</strong> รวมถึงคู่เสียการเงินอื่นอย่าง <strong>38, 83, 13, 31</strong> และมีคู่เลขเก็บทรัพย์อย่าง <strong>56/65</strong> หรือ <strong>46/64</strong> เข้ามาวางในตำแหน่งที่เหมาะสม</li>
</ul>

<p>จำไว้เสมอครับว่า การเงินที่ดีเริ่มจากการปิดรอยรั่วก่อนเติมน้ำใหม่ สามารถเลือกชมเบอร์มงคลว่างจริงที่ผ่านการคัดกรอง<strong>ไร้เลข 27 และ 72</strong> ได้จากรายการแนะนำด้านล่างเลยครับ</p>
HTML;
    }
}
