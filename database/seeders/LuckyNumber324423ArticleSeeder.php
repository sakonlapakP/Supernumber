<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class LuckyNumber324423ArticleSeeder extends Seeder
{
    public const SLUG = 'lucky-number-324-423-love-attraction';

    public const PUBLISH_DATE = '2027-07-08';

    public const PUBLISH_TIME = '09:09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/lucky-number-324-423-love-attraction/lucky-number-324-423-love-attraction_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/lucky-number-324-423-love-attraction/lucky-number-324-423-love-attraction.png';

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
            'title' => '324 / 423 รหัสลับตัวเลข “แห่งความรัก” มักดึงดูดคนที่ใช่ พร้อมเสริมเสน่ห์เมตตาและค้าขาย',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'ถอดรหัสลับชุดตัวเลขมงคล 324 และ 423 ที่ผสานพลังคู่เสน่ห์ 32/23 กับคู่มหามิตรเมตตา 24/42 เข้าด้วยกันอย่างลงตัว ดึงดูดความรักและคนที่ใช่ พร้อมส่งเสริมงานขาย การเจรจา และความคล่องตัวด้านการเงิน',
            'fb_post_message' => "324 / 423 รหัสลับตัวเลข “แห่งความรัก” มักดึงดูดคนที่ใช่\n\nเมื่อคู่เลขเสน่ห์ล้นเหลือ (32 / 23) โคจรมาจับคู่กับคู่เลขเมตตามหานิยม (24 / 42) จึงเกิดพลังดึงดูดที่ทั้งมีออร่า อบอุ่น พูดจาน่าฟัง และเป็นที่รักของผู้พบเห็น\n\nอ่านครบในบทความเดียว: ถอดรหัส 324 vs 423 ต่างกันอย่างไร เหมาะกับใครบ้าง คู่เลขเสียความรักที่ควรเลี่ยง และรวมเบอร์มงคลแนะนำจาก Supernumber\n\nอ่านเพิ่มเติมได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_LINK,
            'line_broadcast_message' => "324 / 423 รหัสลับตัวเลข “แห่งความรัก” มักดึงดูดคนที่ใช่ เสริมเสน่ห์ เมตตา และการค้าขายคล่อง\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "324 / 423 รหัสลับตัวเลข “แห่งความรัก” มักดึงดูดคนที่ใช่\n\nผสานพลัง 32/23 (เสน่ห์แรง มั่นใจ กล้าลุย) เข้ากับ 24/42 (เมตตามหานิยม วาจาเป็นเลิศ) ได้อย่างลงตัว ไม่ได้เด่นแค่เรื่องความรัก แต่ยังดึงดูดลูกค้า โอกาสดีๆ และคนอุปถัมภ์เข้าหาไม่ขาด\n\nอ่านบทความเต็มได้ที่ www.supernumber.co.th\n\n#เลข324 #เลข423 #เบอร์ความรัก #เบอร์มงคล #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Romantic luxury editorial photography positioned strictly in the lower half of the frame: a serene silhouette of a loving young couple sitting close together on a quiet twilight sandy beach, the woman gently leaning her head on the man\'s shoulder while looking out at calm gentle ocean waves glowing softly with warm rose-amber horizon reflections, subtle warm coral-pink glowing light particles and delicate bokeh drifting near the lower horizon, vast deep royal violet-plum and midnight-indigo starry night sky fading smoothly into generous clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic atmospheric photography, ultra-detailed, rich textures, 16:9 widescreen aspect ratio, no text, no numbers, no letters, no watermark',
                'square_prompt' => 'Romantic luxury editorial photography positioned strictly in the lower half of the frame: a serene silhouette of a loving young couple sitting close together on a quiet twilight sandy beach, the woman gently resting her head on the man\'s shoulder while looking out at calm shimmering ocean waves reflecting warm rose-amber twilight, subtle warm coral-pink glowing bokeh sparks floating gently near the horizon behind them, vast deep royal violet-plum and midnight-indigo starry night sky fading smoothly into generous clean dark atmospheric negative space across the upper 45 percent of the frame for typography, cinematic atmospheric photography, ultra-detailed, rich textures, 1:1 square aspect ratio, no text, no numbers, no letters, no watermark',
            ],
            'meta_description' => 'ถอดรหัสลับ 324 / 423 ตัวเลขแห่งความรักที่ดึงดูดคนที่ใช่ ผสานพลัง 32/23 กับ 24/42 เสริมเสน่ห์ เมตตา วาทศิลป์ พร้อมเปรียบเทียบ 324 vs 423 และเบอร์แนะนำ',
            'keywords' => 'เลข 324, เลข 423, เบอร์ความรัก, คู่เลขเสน่ห์, เลขดึงดูดคนที่ใช่, เบอร์มงคลความรัก',
            'lsi_keywords' => 'ความหมายเลข 324, ความหมายเลข 423, คู่เลข 32 23, คู่เลข 24 42, เมตตามหานิยม, เบอร์มงคลดึงดูดเนื้อคู่, เบอร์สายขาย, วิเคราะห์เบอร์มือถือฟรี',
            'recommended_numbers_heading' => 'เบอร์มงคลชุดตัวเลขความรักและเมตตามหานิยม 324 / 423',
            'recommended_number_groups' => [
                [
                    'title' => 'ชุดเลข 324, 423 — รหัสลับความรัก ดึงดูดคนที่ใช่ เสน่ห์ครบสูตร',
                    'numbers' => ['324', '423'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 32, 23 — เสน่ห์ล้นเหลือ มั่นใจเปิดเผย เป็นที่รักของผู้พบเห็น',
                    'numbers' => ['32', '23'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลข 24, 42 — เมตตามหานิยม วาจาเป็นเลิศ มหามิตรและคนอุปถัมภ์',
                    'numbers' => ['24', '42'],
                    'excluded_numbers' => ['0', '27', '72', '38', '83', '13', '31'],
                ],
                [
                    'title' => 'คู่เลขเสริมความรักและทรัพย์ 36, 63, 46, 64 — หวานละมุน เงินงานคล่อง',
                    'numbers' => ['36', '63', '46', '64'],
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
            'published_at' => Carbon::create(2027, 7, 8, 9, 9, 0, 'Asia/Bangkok'),
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>324 / 423 — รหัสลับตัวเลข “แห่งความรัก” มักดึงดูดคนที่ใช่</strong><br>
<strong>เสน่ห์ที่ลงตัว ไม่ใช่แค่ดึงดูดคนเข้ามา แต่ทำให้คนที่เข้ามาอยากอยู่เคียงข้างนานๆ</strong></p>
<p>ชุดตัวเลข <strong>324</strong> และ <strong>423</strong> คือการผสานพลังมงคลของคู่เลข <strong>32 / 23</strong> (เสน่ห์ล้นเหลือ กล้าลุย มั่นใจ) เข้ากับคู่เลข <strong>24 / 42</strong> (เมตตามหานิยม วาจาเป็นเลิศ) จนกลายเป็นรหัสตัวเลขยอดนิยมของสายความรักและการค้าขายครับ</p>
</blockquote>

<p>หลายคนอาจเคยสงสัยว่า ทำไมคนที่มีเสน่ห์บางคนจึงดูเข้าถึงง่าย คุยแล้วสบายใจ และมักดึงดูดทั้งความรักดีๆ รวมถึงโอกาสในการงานเข้ามาพร้อมกัน คำตอบหนึ่งในศาสตร์พลังตัวเลขคือการวางคู่เลขที่<strong>เชื่อมโยงกันได้อย่างสมดุล</strong> โดยเฉพาะชุดตัวเลข <strong>324</strong> และ <strong>423</strong> ซึ่งมี <strong>เลข 2 (ดาวจันทร์)</strong> เป็นแกนกลางคอยเชื่อมพลังความมุ่งมั่นของ <strong>เลข 3 (ดาวอังคาร)</strong> และศิลปะการสื่อสารของ <strong>เลข 4 (ดาวพุธ)</strong> เข้าไว้ด้วยกันอย่างงดงาม</p>

<h2>1. ถอดรหัสความหมายคู่เลขย่อยใน 324 และ 423</h2>

<p>การอ่านชุดตัวเลข 3 หลักให้แม่นยำตามหลัก Supernumber จะแยกอ่านเป็น 2 คู่ติดกันที่ส่งต่อพลังถึงกันโดยตรง ดังนี้</p>

<ul>
<li><strong>คู่เลข 32 / 23 (พลังเสน่ห์และความกล้าลุย):</strong> เป็นเลขของคนที่มี<em>เสน่ห์ล้นเหลือ เป็นที่รักของผู้พบเห็น มีคนเมตตาอยู่เสมอ</em> นิสัยใจคอกว้างขวาง เปิดเผย รักอิสระ ขยันขันแข็ง คล่องแคล่วว่องไว และมีความมั่นใจสูง ส่งผลให้ทั้งความรักดูน่าค้นหา และการค้าขายทำกำไรได้ดี</li>
<li><strong>คู่เลข 24 / 42 (พลังเมตตามหานิยมและมหามิตร):</strong> เป็นเลขของคนที่มี<em>เพื่อนฝูงมาก เข้ากับคนได้เก่ง มีคนคอยอุปถัมภ์อยู่เสมอ</em> เอื้อเฟื้อเผื่อแผ่ วาจาเป็นเลิศ พูดจาอ่อนหวานน่าเชื่อถือ มักมีโชคลาภลอย และส้มหล่นด้านการงานอยู่บ่อยครั้ง</li>
</ul>

<p>เมื่อทั้งสองคู่นี้ร้อยเรียงเป็น <strong>324</strong> หรือ <strong>423</strong> จึงเกิดผลลัพธ์แบบทวีคูณ คือ<strong>ไม่ใช่แค่ดึงดูดสายตาในครั้งแรก แต่ยังใช้คำพูดและความอ่อนโยนผูกใจคนไว้ได้ยาวนาน</strong></p>

<h2>2. เปรียบเทียบ 324 กับ 423 ต่างกันอย่างไร เลือกแบบไหนเหมาะกับคุณ</h2>

<p>แม้จะใช้ตัวเลขชุดเดียวกัน แต่ลำดับการเรียงจะส่งผลต่อ “จังหวะพลังงาน” และบุคลิกที่แสดงออกแตกต่างกันเล็กน้อยครับ</p>

<table>
<thead>
<tr>
<th>หัวข้อเปรียบเทียบ</th>
<th>ชุดเลข 324 (32 + 24)</th>
<th>ชุดเลข 423 (42 + 23)</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>เสน่ห์และความรัก</strong></td>
<td>เปิดฉากด้วยออร่าความมั่นใจ กล้าเข้าหา ดึงดูดความสนใจก่อน แล้วสานต่อด้วยความอบอุ่นอ่อนหวาน</td>
<td>เริ่มต้นจากการพูดคุยถูกคอ สบายใจ เป็นมิตรก่อน แล้วค่อยพัฒนาเป็นแรงดึงดูดที่ลึกซึ้งและมั่นคง</td>
</tr>
<tr>
<td><strong>สไตล์การงาน</strong></td>
<td>ขยันลุย ปิดดีลเก่ง เหมาะกับงานที่ต้องสร้างความประทับใจเร็วและปิดท้ายด้วยความสัมพันธ์ระยะยาว</td>
<td>เก่งด้านเจรจา ประสานงาน และดูแลลูกค้าก่อน แล้วต่อยอดสู่ความสำเร็จและการทำกำไรอย่างคล่องตัว</td>
</tr>
<tr>
<td><strong>เหมาะกับใครเป็นพิเศษ</strong></td>
<td>คนโสดที่อยากเพิ่มออร่าดึงดูดคนที่ใช่ เจ้าของธุรกิจ สายขาย และคนที่อยากกล้าเปิดใจมากขึ้น</td>
<td>สายบริการ การตลาด ประชาสัมพันธ์ อินฟลูเอนเซอร์ และคู่รักที่อยากให้คุยกันเข้าใจมากขึ้น</td>
</tr>
</tbody>
</table>

<h2>3. นอกจากความรักแล้ว 324 / 423 ช่วยเรื่องงานและการเงินได้อย่างไร</h2>

<p>หลายคนมักเข้าใจว่าเลขสายความรักจะเด่นแค่เรื่องคู่ครองเพียงอย่างเดียว แต่ความจริงแล้วในโลกยุคปัจจุบัน <strong>“เมตตามหานิยม” คือต้นทุนสำคัญของการทำงานและการสร้างรายได้</strong> ผู้ถือชุดเลข <strong>324 / 423</strong> จึงมักได้รับประโยชน์ครบทั้ง 3 ด้าน</p>

<ul>
<li><strong>ด้านความรักและความสัมพันธ์:</strong> มีโอกาสได้พบคนที่เข้ากันได้ดีทั้งไลฟ์สไตล์และการสื่อสาร คนมีคู่จะพูดจากันละมุนละม่อม ลดความแข็งกระด้าง และเข้าใจความรู้สึกของกันและกันมากขึ้น</li>
<li><strong>ด้านการงานและสังคม:</strong> มีมหามิตรคอยช่วยเหลือ ผู้ใหญ่เมตตาเปิดทางให้ ได้รับความร่วมมือจากเพื่อนร่วมงานและพาร์ตเนอร์อย่างราบรื่น</li>
<li><strong>ด้านการค้าขายและการเงิน:</strong> พลัง <strong>32/23</strong> ช่วยให้กล้าลงมือและขยันทำมาหากิน ส่วนพลัง <strong>24/42</strong> ช่วยให้เจรจาลูกค้าง่าย การเงินหมุนคล่องตัว ไม่ฝืดเคือง</li>
</ul>

<h2>4. ข้อควรระวัง: ใช้ 324 / 423 อย่างไรไม่ให้พลังความรักสะดุด</h2>

<p>เพื่อให้พลังของ <strong>324</strong> และ <strong>423</strong> ทำงานได้อย่างเต็มประสิทธิภาพโดยไม่ถูกหักล้าง ควรตรวจเช็ก 7 หลักท้ายของเบอร์มือถือร่วมกันเสมอครับ</p>

<ul>
<li><strong>หลีกเลี่ยงเลข 0 หรือคู่เลขเสียความรักประกบติด:</strong> เช่น <strong>02/20, 03/30, 27/72, 38/83</strong> เพราะจะทำให้ความสัมพันธ์ดีๆ เกิดความระแวง คิดมาก มีปากเสียง หรือรักคาราคาซัง</li>
<li><strong>วางคู่เลขเก็บเงินหรือสติปัญญาควบคู่กัน:</strong> หากเป็นคนที่เสน่ห์แรงและใจคอกว้างขวาง แนะนำให้จับคู่กับ <strong>56/65</strong> หรือ <strong>45/54</strong> เพื่อช่วยคัดกรองคนดีๆ ที่จริงใจและบริหารการเงินให้มั่นคงยิ่งขึ้น</li>
<li><strong>เปิดใจรับฟังและตั้งขอบเขตให้พอดี:</strong> ตัวเลขเป็นพลังสนับสนุนที่ดี ส่วนความรักที่ยั่งยืนเกิดจากการเลือกคนที่ให้เกียรติและสื่อสารกันอย่างจริงใจครับ</li>
</ul>

<p>ไม่ว่าคุณจะกำลังตามหาความรักครั้งใหม่ อยากเติมความหวานให้ความสัมพันธ์เดิม หรือต้องการเสริมเมตตามหานิยมเพื่อต่อยอดธุรกิจ ลองเลือกชมเบอร์มงคลว่างจริงที่มีชุดเลข <strong>324 / 423</strong> และคู่เลขเสริมเสน่ห์ได้จากรายการแนะนำด้านล่างนี้ หรือเช็กเบอร์ปัจจุบันของคุณได้ฟรีที่หน้าวิเคราะห์เบอร์ของ Supernumber ครับ</p>
HTML;
    }
}
