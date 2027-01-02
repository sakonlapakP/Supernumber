<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class MidAutumnFestivalArticleSeeder extends Seeder
{
    public const SLUG = 'mid-autumn-festival';

    public const PUBLISH_DATE = '2027-09-15';

    public const PUBLISH_TIME = '09:09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/mid-autumn-festival/mid-autumn-festival_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/mid-autumn-festival/mid-autumn-festival.png';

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
                $query->where('topic', 'like', '%ไหว้พระจันทร์%')
                    ->orWhereDate('publish_date', self::PUBLISH_DATE);
            })
            ->orderByRaw('CASE WHEN topic LIKE ? THEN 0 ELSE 1 END', ['%ไหว้พระจันทร์%'])
            ->first();

        $planData = [
            'publish_date' => self::PUBLISH_DATE,
            'publish_time' => self::PUBLISH_TIME,
            'type' => 'วันมู',
            'topic' => 'วันไหว้พระจันทร์',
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
            'title' => 'วันไหว้พระจันทร์ ขึ้น 15 ค่ำ เดือน 8 ตำนานฉางเอ๋อ วิธีไหว้ขอพรความรัก เสน่ห์ และโชคลาภ พร้อมคู่เลขมงคล',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'วันไหว้พระจันทร์ (Mid-Autumn Festival) ปี 2570 ตรงกับวันพุธที่ 15 กันยายน 2570 ค่ำคืนแห่งความกลมเกลียวในครอบครัวและการขอพรพระจันทร์ด้านความรัก เสน่ห์ เมตตา และโชคลาภ รวมตำนานฉางเอ๋อ ความหมายขนมไหว้พระจันทร์ ขั้นตอนการจัดโต๊ะไหว้ และคู่เลขมงคลสายเสน่ห์รับทรัพย์',
            'fb_post_message' => "วันไหว้พระจันทร์ ขึ้น 15 ค่ำ เดือน 8 จีน\n\nปี 2570 ตรงกับวันพุธที่ 15 กันยายน 2570 ค่ำคืนแห่งความกลมเกลียวในครอบครัว และการตั้งจิตขอพรเจ้าแม่จันทราด้านความรัก เสน่ห์ เมตตามหานิยม และโชคลาภการเงิน\n\nรวมครบในบทความเดียว: ตำนานฉางเอ๋อ-กระต่ายหยก ความหมายขนมไหว้พระจันทร์ ตารางของไหว้มงคล ขั้นตอนไหว้ และคู่เลขมงคลเสริมเสน่ห์รับทรัพย์ 24/42, 36/63, 46/64, 56/65\n\nอ่านเพิ่มเติมได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_LINK,
            'line_broadcast_message' => "วันไหว้พระจันทร์ (15 ก.ย. 2570) รวมตำนานฉางเอ๋อ วิธีไหว้ขอพรความรัก-โชคลาภ ของไหว้ และคู่เลขมงคลเสน่ห์รับทรัพย์ 24, 36, 46, 56\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "วันไหว้พระจันทร์ ขึ้น 15 ค่ำ เดือน 8 จีน (ปี 2570 ตรงกับวันพุธที่ 15 กันยายน 2570)\n\nค่ำคืนแห่งพระจันทร์เต็มดวง ความอบอุ่นของครอบครัว และพลังแห่งเสน่ห์เมตตา ขอพรความรัก การเงินคล่องตัว และความอุดมสมบูรณ์ พร้อมเปิดรับพลังคู่เลขมงคล 24/42, 36/63, 46/64, 56/65\n\nอ่านบทความเต็มได้ทาง www.supernumber.co.th\n\n#วันไหว้พระจันทร์ #ขนมไหว้พระจันทร์ #เบอร์มงคล #สายมู #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury editorial photography of a serene traditional Thai-Chinese Mid-Autumn Festival table setting positioned entirely in the lower half of the frame, featuring richly embossed golden-brown mooncakes arranged on a dark celadon porcelain plate, a steaming antique ceramic teapot with two teacups, fresh pink lotus blossoms, ripe pomelo and pomegranate, and softly glowing warm amber-red silk lanterns resting at the far lower left and right edges, a soft luminous golden full moon rising low right behind distant misty pagoda silhouettes near the lower third, vast deep midnight-indigo night sky fading into clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic moonlight and warm lantern rim lighting, ultra-detailed, rich textures, 16:9 widescreen aspect ratio, no text, no letters, no watermark',
                'square_prompt' => 'Luxury editorial photography of a serene traditional Thai-Chinese Mid-Autumn Festival offering table positioned entirely in the lower half of the frame, featuring richly embossed golden-brown mooncakes on a dark celadon porcelain plate, an antique ceramic teapot with two teacups, softly glowing warm amber-red silk lanterns at the lower edges, fresh pink lotus blossoms, ripe pomelo and pomegranate, a soft luminous golden full moon hovering low behind misty traditional rooftops near the middle-lower horizon, vast deep midnight-indigo night sky fading smoothly into clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic moonlight and warm lantern rim lighting, ultra-detailed, rich textures, 1:1 square aspect ratio, no text, no letters, no watermark',
            ],
            'meta_description' => 'วันไหว้พระจันทร์ 2570 ตรงกับ 15 กันยายน 2570 ตำนานฉางเอ๋อ วิธีไหว้ขอพรเจ้าแม่จันทรา ของไหว้ ความหมายขนมไหว้พระจันทร์ พร้อมคู่เลขเสน่ห์ 24, 36, 46, 56',
            'keywords' => 'วันไหว้พระจันทร์, วันไหว้พระจันทร์ 2570, ขนมไหว้พระจันทร์, วิธีไหว้พระจันทร์, คู่เลขเสน่ห์, เบอร์มงคลความรัก',
            'lsi_keywords' => 'ขึ้น 15 ค่ำ เดือน 8 จีน, 15 กันยายน 2570, ตำนานฉางเอ๋อ, เจ้าแม่จันทรา, ขอพรความรัก วันไหว้พระจันทร์, ของไหว้พระจันทร์, คู่เลข 24 42, คู่เลข 36 63, คู่เลข 46 64, คู่เลข 56 65',
            'recommended_numbers_heading' => 'เบอร์มงคลเสน่ห์ เมตตา ความรัก และโชคลาภรับวันไหว้พระจันทร์',
            'recommended_number_groups' => [
                [
                    'title' => 'คู่เลข 24, 42 — เมตตามหานิยม พูดจาน่าฟัง ค้าขายและผู้คนรักใคร่',
                    'numbers' => ['24', '42'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 36, 63 — เสน่ห์แรงดึงดูดใจ ความรักสดใส งานปิดการขายคล่อง',
                    'numbers' => ['36', '63'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 46, 64 — เจรจาราบรื่น เสน่ห์คำพูด ดึงดูดโชคลาภและการเงิน',
                    'numbers' => ['46', '64'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 56, 65 — ความอุดมสมบูรณ์ เงินทองไหลมาเทมา ครอบครัวอบอุ่น',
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
            'published_at' => Carbon::create(2027, 9, 15, 9, 9, 0, 'Asia/Bangkok'),
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>วันไหว้พระจันทร์ — ขึ้น 15 ค่ำ เดือน 8 ตามปฏิทินจันทรคติจีน</strong><br>
<strong>ค่ำคืนแห่งพระจันทร์เต็มดวง ความรัก ความกลมเกลียวในครอบครัว และโชคลาภอันอุดมสมบูรณ์</strong></p>
<p>สำหรับปีพุทธศักราช 2570 เทศกาลไหว้พระจันทร์ (Mid-Autumn Festival) ตรงกับ<strong>วันพุธที่ 15 กันยายน 2570</strong> ร่วมจัดโต๊ะบูชาเจ้าแม่จันทราและรับประทานขนมไหว้พระจันทร์พร้อมหน้าครอบครัว เพื่อเปิดรับพลังเมตตา เสน่ห์ และความมั่งคั่งตลอดทั้งปี</p>
</blockquote>

<p><strong>วันไหว้พระจันทร์ (จงชิวเจี๋ย / Mid-Autumn Festival)</strong> เป็นเทศกาลสำคัญของชาวจีนและชาวไทยเชื้อสายจีนที่สืบทอดกันมายาวนานนับพันปี ตรงกับ<strong>วันขึ้น 15 ค่ำ เดือน 8 ตามปฏิทินจันทรคติจีน</strong> ซึ่งเป็นคืนที่ดวงจันทร์เต็มดวงกลมโต สว่างไสว และงดงามที่สุดในรอบปีตามความเชื่อโบราณ ในปีพุทธศักราช <strong>2570</strong> นี้ ตรงกับ<strong>วันพุธที่ 15 กันยายน 2570</strong></p>

<p>ความหมายลึกซึ้งของเทศกาลนี้มี 2 มิติหลัก คือ <strong>การเฉลิมฉลองฤดูเก็บเกี่ยวและการรวมตัวของครอบครัว</strong> เพราะรูปทรงกลมของดวงจันทร์และขนมไหว้พระจันทร์สื่อถึงความสมบูรณ์พูนสุขและการกลับมารวมตัวกันพร้อมหน้า และอีกมิติหนึ่งคือ <strong>การบูชาเทพีแห่งดวงจันทร์ (เจ้าแม่จันทรา)</strong> เพื่อขอพรด้านความรัก เมตตามหานิยม เสน่ห์ในการเจรจา สุขภาพ และความมั่งคั่งอุดมสมบูรณ์</p>

<h2>1. ตำนานวันไหว้พระจันทร์: ฉางเอ๋อ โฮ่วอี้ และกระต่ายหยก</h2>

<p>ตำนานอันเป็นที่รู้จักมากที่สุดของเทศกาลไหว้พระจันทร์ คือเรื่องราวความรักและความเสียสละของ <strong>โฮ่วอี้</strong> ยอดนักยิงธนู และภรรยาผู้เลอโฉม <strong>ฉางเอ๋อ</strong> เล่ากันว่าในกาลครั้งหนึ่งมีดวงอาทิตย์ขึ้นพร้อมกันถึงสิบดวงจนแผ่นดินแห้งแล้ง โฮ่วอี้จึงยิงธนูล้มดวงอาทิตย์ลงไปเก้าดวงเพื่อช่วยชีวิตผู้คน และได้รับยาอายุวัฒนะจากเจ้าแม่ซีหวังหมู่เป็นรางวัล</p>

<p>ด้วยความที่โฮ่วอี้รักฉางเอ๋อมาก จึงไม่อยากดื่มยาเพียงลำพังและฝากยาไว้กับภรรยา ทว่าเมื่อมีคนชั่วคิดแย่งชิงยาในยามที่โฮ่วอี้ไม่อยู่บ้าน ฉางเอ๋อจึงตัดสินใจดื่มยาทั้งหมดเสียเอง ร่างของนางลอยขึ้นสู่ดวงจันทร์และประทับอยู่บนนั้นพร้อมกับ<strong>กระต่ายหยก</strong>คู่ใจ โฮ่วอี้ผู้คิดถึงภรรยาจับใจจึงจัดโต๊ะผลไม้และขนมหวานที่ฉางเอ๋อชื่นชอบกลางแจ้งเพื่อบูชาดวงจันทร์ในคืนเพ็ญเดือน 8 กลายเป็นต้นกำเนิดของประเพณีการไหว้พระจันทร์และการส่งมอบขนมไหว้พระจันทร์สืบต่อมาจนถึงปัจจุบัน</p>

<h2>2. ความหมายมงคลของขนมไหว้พระจันทร์แต่ละไส้</h2>

<p><strong>ขนมไหว้พระจันทร์</strong> ไม่ใช่เพียงของหวานประจำเทศกาลเท่านั้น แต่ยังเป็นสื่อแทนคำอวยพรอันงดงามเมื่อมอบให้ญาติผู้ใหญ่ ครอบครัว หรือคู่ค้าธุรกิจ โดยไส้ยอดนิยมมีความหมายมงคลดังนี้</p>

<ul>
<li><strong>ไส้ลูกบัวและไข่แดงเค็ม:</strong> สื่อถึงความบริสุทธิ์ ความเจริญก้าวหน้า และไข่แดงกลมสีทองแทนดวงจันทร์เต็มดวงหรือความโชคดีมั่งคั่ง</li>
<li><strong>ไส้โหงวยิ้ง (ธัญพืช 5 ชนิด):</strong> รวมพลังแห่งธาตุทั้งห้า สื่อถึงความมั่งคั่ง ความสมบูรณ์พูนสุข และสุขภาพแข็งแรงอายุยืนยาว</li>
<li><strong>ไส้ทุเรียนหมอนทอง:</strong> ยอดนิยมในประเทศไทย สื่อถึงความร่ำรวย อุดมสมบูรณ์ และการมีทรัพย์สินพูนทวีดั่งทองคำ</li>
<li><strong>ไส้ถั่วแดง:</strong> สื่อถึงความคิดถึง ความห่วงใย และความสัมพันธ์อันอบอุ่นมั่นคงในครอบครัวและคู่รัก</li>
<li><strong>ไส้พุทราจีน:</strong> สื่อถึงความรักความสามัคคี และความสำเร็จในการเริ่มต้นสิ่งดีๆ</li>
</ul>

<h2>3. ของไหว้พระจันทร์ที่ควรจัดเตรียม และสิ่งที่ควรหลีกเลี่ยง</h2>

<p>การจัดโต๊ะไหว้พระจันทร์นิยมตั้งกลางแจ้งหรือระเบียงบ้านที่มองเห็นดวงจันทร์ได้ชัดเจน หันหน้าไปทางทิศตะวันออก โดยเน้นของไหว้ที่สื่อถึงความกลมเกลียว ความหอมหวาน และความสว่างไสว</p>

<table>
<thead>
<tr>
<th>หมวดหมู่</th>
<th>รายการที่นิยมจัดถวาย</th>
<th>ความหมายมงคล / ข้อแนะนำ</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>ขนมไหว้พระจันทร์</strong></td>
<td>ขนมไหว้พระจันทร์จัดเป็นเลขคู่ เช่น 2, 4, 6 หรือ 8 ชิ้น</td>
<td>สื่อถึงความสมบูรณ์ ความกลมเกลียว และการกลับมารวมตัวกัน</td>
</tr>
<tr>
<td><strong>ผลไม้มงคล</strong></td>
<td>ส้มโอ ทับทิม ส้มสีทอง องุ่น แอปเปิล สาลี่ หรือลูกท้อ</td>
<td>เน้นผลไม้ทรงกลม รสหวาน สื่อถึงลูกหลานเต็มบ้านและโชคลาภ (หลีกเลี่ยงผลไม้ชื่อไม่เป็นมงคลหรือมีรสขมจัด)</td>
</tr>
<tr>
<td><strong>ดอกไม้และต้นอ้อย</strong></td>
<td>ดอกไม้สดสีสวยกลิ่นหอม เช่น ดอกบัว ดอกมะลิ ดอกกุหลาบ และต้นอ้อย 1 คู่ทำเป็นซุ้ม</td>
<td>เสริมเสน่ห์เมตตา และสื่อถึงความเจริญก้าวหน้าราบรื่นตลอดปี</td>
</tr>
<tr>
<td><strong>เครื่องประทินโฉม</strong></td>
<td>แป้งพัฟ ลิปสติก น้ำหอม หรือเครื่องสำอางชิ้นใหม่ที่ยังไม่เปิดใช้</td>
<td>นิยมถวายเพื่อขอพรด้านเสน่ห์ ผิวพรรณผ่องใส และเมตตามหานิยม (นำกลับมาใช้หลังลาของไหว้ได้)</td>
</tr>
<tr>
<td><strong>เครื่องดื่มและแสงไฟ</strong></td>
<td>น้ำชาจีน น้ำสะอาด ธูปหอม และเทียนคู่ (โคมแดงประดับเพิ่มได้)</td>
<td>ความใสบริสุทธิ์และความสว่างไสว ดึงดูดโอกาสและพลังงานดีๆ</td>
</tr>
</tbody>
</table>

<h2>4. ขั้นตอนการไหว้พระจันทร์ให้ครบถ้วนและเป็นสิริมงคล</h2>

<p>ตามประเพณีสามารถจัดโต๊ะไหว้ได้ตั้งแต่ช่วงหัวค่ำ (ราว 19.00–22.00 น.) เมื่อดวงจันทร์เริ่มลอยเด่นบนท้องฟ้า โดยมีขั้นตอนเรียบง่ายดังนี้</p>

<ol>
<li><strong>เตรียมกายใจและแต่งกายสุภาพ:</strong> แนะนำเสื้อผ้าสะอาดโทนสีอ่อน สีชมพู สีขาวครีม สีเหลืองทอง หรือสีแดงมงคล เพื่อเปิดรับพลังบวก</li>
<li><strong>จัดโต๊ะกลางแจ้งหันไปทางทิศตะวันออก:</strong> ปูผ้าสีสะอาด จัดวางขนมไหว้พระจันทร์ ผลไม้ ดอกไม้ น้ำชา และของใช้เสริมเสน่ห์ให้เป็นระเบียบ</li>
<li><strong>จุดธูปและเทียนคู่:</strong> กล่าวคำบูชาขอพรพระจันทร์และเจ้าแม่จันทรา พร้อมตั้งจิตอธิษฐานให้ชัดเจน เช่น ขอให้ครอบครัวร่มเย็น ความรักราบรื่น ผู้คนรักใคร่เมตตา หรือการค้าขายเจริญรุ่งเรือง</li>
<li><strong>รับพลังแสงจันทร์และลาของไหว้:</strong> เมื่อธูปใกล้หมดดอก ให้ลาของไหว้แล้วแบ่งกันรับประทานในครอบครัว โดยขนมไหว้พระจันทร์นิยมตัดแบ่งตามจำนวนสมาชิกในบ้านเพื่อสื่อถึงการแบ่งปันความสุขที่เท่าเทียมกัน</li>
</ol>

<p><em>ข้อควรรู้:</em> ตามธรรมเนียมดั้งเดิม หลังไหว้เสร็จแล้วจะเก็บโต๊ะก่อนที่พระจันทร์จะคล้อยต่ำเลยศีรษะ และนำน้ำอบหรือเครื่องสำอางที่ถวายไว้มาใช้เพื่อเสริมสิริมงคลและความมั่นใจในการพบปะผู้คนครับ</p>

<h2>5. เสริมพลังความรัก เสน่ห์เมตตา และโชคลาภด้วยคู่เลขมงคล</h2>

<p>พลังของพระจันทร์เต็มดวงในทางโหราศาสตร์เชื่อมโยงกับ<strong>ดาวจันทร์ (เลข 2)</strong> และ<strong>ดาวศุกร์ (เลข 6)</strong> ซึ่งโดดเด่นเรื่องเสน่ห์ เมตตามหานิยม ความอ่อนโยน ความรัก และการดึงดูดโชคลาภทรัพย์สิน จึงเหมาะอย่างยิ่งสำหรับผู้ที่ต้องการเสริมดวงด้านความสัมพันธ์ การเจรจา และยอดขายด้วยคู่เลขมงคลเหล่านี้</p>

<ul>
<li><strong>คู่เลข 24, 42 (เมตตามหานิยมและวาทศิลป์):</strong> พูดจาอ่อนหวานน่าฟัง ใครอยู่ใกล้ก็สบายใจ เหมาะกับงานบริการ การค้าขาย และคนที่ต้องการเสริมความสัมพันธ์ให้ราบรื่น</li>
<li><strong>คู่เลข 36, 63 (เสน่ห์แรงดึงดูดใจ):</strong> ดึงดูดโอกาสและคนดีๆ เข้ามาในชีวิต ความรักสดใสมีชีวิตชีวา เหมาะกับสายขาย การตลาด และคนที่ต้องการเพิ่มออร่าความมั่นใจ</li>
<li><strong>คู่เลข 46, 64 (วาจาเรียกทรัพย์):</strong> คำพูดมีเสน่ห์น่าเชื่อถือ ปิดการขายคล่อง เจรจาเรื่องเงินและสัญญาได้ลงตัว</li>
<li><strong>คู่เลข 56, 65 (ความอุดมสมบูรณ์และโชคลาภ):</strong> ดึงดูดความมั่งคั่ง เงินทองหมุนคล่อง ครอบครัวอบอุ่น และวางแผนการเงินได้อย่างมั่นคง</li>
</ul>

<p>ในค่ำคืนวันไหว้พระจันทร์ 15 กันยายน 2570 นี้ ขอให้ทุกท่านเปี่ยมด้วยความสุข ความอบอุ่นจากครอบครัว และได้รับพรแห่งเสน่ห์เมตตาและความโชคดีตลอดปี สามารถเลือกชมเบอร์มงคลว่างจริงที่รวมคู่เลขเสน่ห์และรับทรัพย์ได้จากรายการด้านล่าง หรือตรวจสอบความหมายเบอร์มือถือของคุณได้ฟรีที่หน้าวิเคราะห์เบอร์ของ Supernumber ครับ</p>
HTML;
    }
}
