<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class JanuaryWealth2570ArticleSeeder extends Seeder
{
    public const SLUG = 'january-wealth-lucky-numbers-2570';

    public const PUBLISH_DATE = '2027-01-05';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/january-wealth-lucky-numbers-2570/january-wealth-lucky-numbers-2570_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/january-wealth-lucky-numbers-2570/january-wealth-lucky-numbers-2570.png';

    public function run(): void
    {
        $this->syncCoverImagesToPublicDisk();

        $author = User::query()->whereIn('role', ['manager', 'admin'])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);
        if (! Schema::hasColumn('articles', 'author_id')) {
            unset($payload['author_id']);
        }
        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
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
                'type' => 'Evergreen',
                'topic' => 'มกรา พารวย เสริมด้วยคู่เลขสวย ร่ำรวยความมงคล',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:09',
                'type' => 'Evergreen',
                'topic' => 'มกรา พารวย เสริมด้วยคู่เลขสวย ร่ำรวยความมงคล',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/january_wealth_2570_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/january_wealth_2570_square.png'),
        ];

        foreach ($files as $target => $source) {
            if (! is_file($source)) {
                continue;
            }

            $bytes = (string) file_get_contents($source);
            Storage::disk('public')->put($target, $bytes);

            $publicMirror = public_path('storage/' . $target);
            if (! is_link(public_path('storage'))) {
                $dir = dirname($publicMirror);
                if (! is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
                @file_put_contents($publicMirror, $bytes);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'มกรา พารวย เสริมด้วยคู่เลขสวย ร่ำรวยความมงคล',
            'slug' => self::SLUG,
            'excerpt' => 'Supernumber แนะนำคู่เลขมงคลเสริมการเงิน เปิดรับความมั่งคั่งและการเงินคล่องตัว',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Luxury editorial 3D studio photograph of gleaming stacked 24k gold coins, polished gold bullion bars, and a sleek rising metallic golden upward arrow on warm travertine stone with champagne-cream studio backdrop, subtle gold hairline frame and Kanit typography for Supernumber (1582x994).',
                'square_prompt' => 'Luxury editorial 3D studio photograph of gleaming stacked 24k gold coins, polished gold bullion bars, and a sleek rising metallic golden upward arrow on warm travertine stone with champagne-cream studio backdrop, subtle gold hairline frame and Kanit typography for Supernumber (1254x1254).',
            ],
            'meta_description' => 'มกรา พารวย รวมคู่เลขมงคลเสริมการเงินแบบเน้นๆ 28/82, 36/63, 46/64, 56/65 และ 78/87 จาก Supernumber ช่วยเปิดรับทรัพย์ การเงินคล่องตัว ร่ำรวยตลอดปี',
            'keywords' => 'มกรา พารวย, คู่เลขมงคลเสริมการเงิน, เบอร์มงคลการเงิน, เลขสวยร่ำรวย, เบอร์มงคล supernumber',
            'lsi_keywords' => 'คู่เลข 28 82, คู่เลข 36 63, คู่เลข 46 64, คู่เลข 56 65, คู่เลข 78 87, เลขรับทรัพย์, เปลี่ยนเบอร์รับปีใหม่, ศาสตร์ตัวเลขการเงิน, เบอร์มงคลค้าขาย, วิเคราะห์เบอร์มงคล',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 1, 5, 9, 9, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<h2>มกรา พารวย เริ่มต้นปีใหม่ด้วยคู่เลขมงคลเสริมการเงิน</h2>
<p>เริ่มต้นเดือนมกราคมอย่างสดใสและมั่งคั่ง หลายท่านตั้งเป้าหมายปีใหม่ให้การเงินคล่องตัว ค้าขายมีกำไร และมีเงินเก็บมั่นคงมากขึ้น นอกจากความขยันและการวางแผนการเงินที่ดีแล้ว ในศาสตร์ตัวเลขมงคลการเลือกใช้ <strong>เบอร์มงคลเสริมการเงิน</strong> ที่ร้อยเรียงคู่เลขได้อย่างเหมาะสม ถือเป็นอีกหนึ่งตัวช่วยที่ส่งเสริมความมั่นใจ จังหวะโอกาส และพลังบวกในการเจรจาธุรกิจตลอดทั้งปี</p>
<p>บทความนี้ <strong>Supernumber</strong> คัดสรร <strong>5 คู่เลขมงคลเสริมการเงินยอดนิยม</strong> พร้อมตารางเปรียบเทียบตามลักษณะอาชีพ หลักการจัดวางตำแหน่งเลข 7 หลักท้าย และคำถามที่พบบ่อย เพื่อให้คุณเลือกคู่เลขสวยร่ำรวยความมงคลที่ตรงกับเป้าหมายชีวิตได้จริง</p>

<h2>5 คู่เลขมงคลเสริมการเงินแบบเน้นๆ ที่ใช้แล้วดีต่อใจ</h2>

<h3>1. คู่เลข 28 / 82 — เลขเงินก้อนใหญ่ ใจกว้าง บริหารโปรเจกต์เก่ง</h3>
<p><strong>28 และ 82</strong> คือคู่เลขที่โดดเด่นเรื่องการหมุนเงินก้อนใหญ่และการขยับขยายธุรกิจ เสริมวิสัยทัศน์ทางการเงินให้มองการณ์ไกล กล้าตัดสินใจลงทุนอย่างมีจังหวะ และดึงดูดพันธมิตรหรือคอนเนกชันระดับสูง</p>
<ul>
  <li><strong>จุดเด่น:</strong> หมุนเงินคล่อง มีโอกาสจับงานโครงการใหญ่ รายได้เข้าเป็นก้อน</li>
  <li><strong>เหมาะกับใคร:</strong> เจ้าของกิจการ นักลงทุน อสังหาริมทรัพย์ ธุรกิจนำเข้า-ส่งออก และผู้บริหารโครงการ</li>
</ul>

<h3>2. คู่เลข 36 / 63 — เสน่ห์แรงดึงดูดทรัพย์ งานเข้า เงินเข้าไม่ขาดสาย</h3>
<p><strong>36 และ 63</strong> ผสานพลังความกระตือรือร้นเข้ากับเสน่ห์ทางการเงิน ทำให้ผู้ใช้งานเป็นคนมีชีวิตชีวา ปิดการขายได้ไว ลูกค้าเอ็นดูและกลับมาอุดหนุนซ้ำอย่างต่อเนื่อง</p>
<ul>
  <li><strong>จุดเด่น:</strong> เสน่ห์เมตตาดี หาเงินเก่ง กระแสเงินสดหมุนเวียนสม่ำเสมอ</li>
  <li><strong>เหมาะกับใคร:</strong> งานขาย การตลาด แม่ค้าออนไลน์ ธุรกิจความงาม แฟชั่น อาหาร และงานบริการ</li>
</ul>

<h3>3. คู่เลข 46 / 64 — วาจาเรียกทรัพย์ เจรจาค้าขายคล่องตัว</h3>
<p><strong>46 และ 64</strong> เป็นคู่เลขแห่งการสื่อสารที่นำพาโชคลาภ ช่วยให้พูดจาน่าเชื่อถือ มีศิลปะในการโน้มน้าวใจ ปิดดีลได้ราบรื่น ลดแรงต้านในการต่อรองราคาและสัญญาธุรกิจ</p>
<ul>
  <li><strong>จุดเด่น:</strong> ค้าขายคล่อง พูดแล้วได้เงิน ได้รับความไว้วางใจจากลูกค้าและคู่ค้า</li>
  <li><strong>เหมาะกับใคร:</strong> เซลส์ นายหน้า ที่ปรึกษา พิธีกร อินฟลูเอนเซอร์ และผู้ประกอบการค้าปลีก-ค้าส่ง</li>
</ul>

<h3>4. คู่เลข 56 / 65 — คู่ทรัพย์คู่โชค การเงินมั่นคง มีสติในการเก็บออม</h3>
<p><strong>56 และ 65</strong> ได้รับการยกย่องว่าเป็นคู่เลขแห่งความสมดุลระหว่างปัญญาและทรัพย์สิน ช่วยให้หาเงินเก่งควบคู่กับการวางแผนการเงินอย่างรอบคอบ ไม่ใช้จ่ายสุรุ่ยสุร่าย เก็บเงินอยู่ และมีผู้ใหญ่คอยเกื้อหนุน</p>
<ul>
  <li><strong>จุดเด่น:</strong> การเงินมั่นคง เก็บออมเก่ง เติบโตอย่างยั่งยืน มีผู้ใหญ่อุปถัมภ์</li>
  <li><strong>เหมาะกับใคร:</strong> พนักงานประจำที่ต้องการสร้างฐานะ เจ้าของธุรกิจ นักบัญชี การเงินการธนาคาร และสายวิชาการ</li>
</ul>

<h3>5. คู่เลข 78 / 87 — เลขมังกรเรียกทรัพย์ บารมีและโชคลาภก้อนโต</h3>
<p><strong>78 และ 87</strong> เป็นคู่เลขทรงพลังด้านบารมี อำนาจการตัดสินใจ และทรัพย์สินมูลค่าสูง เหมาะกับผู้ที่ต้องการขยายกิจการสู่ระดับใหญ่ คุมทีมงานจำนวนมาก และสร้างความมั่งคั่งในระยะยาว</p>
<ul>
  <li><strong>จุดเด่น:</strong> เสริมบารมี คุมบริวารอยู่ โอกาสใหญ่และทรัพย์สินก้อนโต</li>
  <li><strong>เหมาะกับใคร:</strong> ผู้บริหารระดับสูง เจ้าของโรงงาน ธุรกิจรับเหมา นักลงทุนรายใหญ่ และผู้นำองค์กร</li>
</ul>

<h2>ตารางเปรียบเทียบคู่เลขเสริมการเงิน เลือกให้ตรงกับอาชีพ</h2>
<table>
  <thead>
    <tr>
      <th>คู่เลขมงคล</th>
      <th>พลังเด่นด้านการเงิน</th>
      <th>กลุ่มอาชีพที่แนะนำ</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>28 / 82</strong></td>
      <td>หมุนเงินก้อนใหญ่ ขยายธุรกิจและโปรเจกต์</td>
      <td>เจ้าของกิจการ นักลงทุน อสังหาริมทรัพย์</td>
    </tr>
    <tr>
      <td><strong>36 / 63</strong></td>
      <td>เสน่ห์เรียกทรัพย์ ปิดการขายไว ลูกค้าติดใจ</td>
      <td>งานขาย การตลาด ค้าขายออนไลน์ งานบริการ</td>
    </tr>
    <tr>
      <td><strong>46 / 64</strong></td>
      <td>วาจาเป็นทรัพย์ เจรจาต่อรองและปิดดีลราบรื่น</td>
      <td>เซลส์ นายหน้า ที่ปรึกษา ค้าปลีก-ค้าส่ง</td>
    </tr>
    <tr>
      <td><strong>56 / 65</strong></td>
      <td>คู่ทรัพย์คู่โชค การเงินมั่นคง เก็บออมเก่ง</td>
      <td>พนักงานประจำ เจ้าของธุรกิจ สายการเงิน</td>
    </tr>
    <tr>
      <td><strong>78 / 87</strong></td>
      <td>บารมีสูง โอกาสใหญ่และทรัพย์สินมูลค่าสูง</td>
      <td>ผู้บริหารระดับสูง เจ้าของโรงงาน ผู้นำองค์กร</td>
    </tr>
  </tbody>
</table>

<h2>หลักการจัดวางตำแหน่งเลข 7 หลักท้าย และคู่เลขที่ควรเลี่ยง</h2>
<p>การเลือกเบอร์มงคลเสริมการเงินให้เห็นผลเต็มประสิทธิภาพ ไม่ควรดูเพียงคู่เลขใดคู่เลขหนึ่งแบบแยกส่วน แต่ควรพิจารณาโครงสร้างของ <strong>เลข 7 หลักท้าย</strong> ทั้งหมดควบคู่กัน:</p>
<ul>
  <li><strong>ตำแหน่งต้นเบอร์ (หลักที่ 4–5):</strong> สะท้อนภาพลักษณ์แรกและแรงดึงดูดโอกาส เช่น วางคู่เลข <code>36</code>, <code>46</code> หรือ <code>28</code> เพื่อเปิดทางงานและลูกค้า</li>
  <li><strong>ตำแหน่งกลางเบอร์ (หลักที่ 6–7):</strong> สะท้อนกระบวนการทำงานและการบริหารจัดการเงิน เช่น <code>46</code>, <code>65</code> หรือ <code>82</code></li>
  <li><strong>ตำแหน่งท้ายเบอร์ (หลักที่ 8–10):</strong> สะท้อนการเก็บออมและบทสรุปทางการเงิน แนะนำให้ปิดท้ายด้วยเลขที่มีสติและเก็บเงินอยู่ เช่น <code>56</code>, <code>65</code> หรือ <code>45</code></li>
  <li><strong>คู่เลขที่ควรเลี่ยงในเบอร์การเงิน:</strong> ควรหลีกเลี่ยงคู่เลขที่ส่งผลให้รายจ่ายรั่วไหล เก็บเงินไม่อยู่ หรือตัดสินใจใจร้อน เช่น <code>02/20</code>, <code>27/72</code>, <code>37/73</code> หรือ <code>67/76</code></li>
</ul>

<h2>คำถามที่พบบ่อยเกี่ยวกับเบอร์มงคลเสริมการเงิน (FAQ)</h2>

<h3>เปลี่ยนเบอร์มงคลช่วงต้นปีเดือนมกราคมดีอย่างไร?</h3>
<p>ช่วงต้นปีเป็นจังหวะที่หลายคนเริ่มต้นแผนงานและเป้าหมายทางการเงินใหม่ การเปลี่ยนมาใช้เบอร์มงคลที่สอดคล้องกับอาชีพตั้งแต่เดือนมกราคม ช่วยสร้างความมั่นใจและจัดระเบียบพลังงานบวกให้พร้อมรับโอกาสตลอดทั้งปี</p>

<h3>สามารถรวมคู่เลขการเงินหลายคู่ไว้ในเบอร์เดียวกันได้ไหม?</h3>
<p>ได้ครับ เช่น การร้อยเรียง <code>465</code> (เจรจาเรียกทรัพย์แล้วเก็บเงินอยู่) หรือ <code>2878</code> (เงินก้อนใหญ่เสริมบารมี) แต่ควรจัดสมดุลให้เหมาะกับบุคลิกและอาชีพจริง ไม่ควรใส่เลขพลังแรงเกินความจำเป็น</p>

<h3>พนักงานประจำควรเลือกคู่เลขการเงินคู่ไหนดีที่สุด?</h3>
<p>แนะนำ <code>56 / 65</code> เป็นแกนหลักเพราะช่วยให้การเงินมั่นคง เก็บเงินอยู่ และผู้ใหญ่เมตตา สามารถเสริมด้วย <code>46 / 64</code> หรือ <code>15 / 51</code> เพื่อช่วยให้การประสานงานและการเลื่อนตำแหน่งราบรื่นขึ้น</p>

<h3>อยากรู้ว่าเบอร์ที่ใช้อยู่ปัจจุบันเสริมการเงินหรือไม่ ต้องทำอย่างไร?</h3>
<p>สามารถนำเบอร์โทรศัพท์ที่ใช้อยู่มาตรวจสอบความหมายรายคู่เลขได้ฟรีผ่านระบบวิเคราะห์เบอร์บนเว็บไซต์ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> เพื่อดูจุดเด่นและจุดที่ควรปรับเสริมครับ</p>

<h2>ปรึกษาศาสตร์ตัวเลขและเลือกเบอร์มงคลกับ Supernumber</h2>
<p>สนใจปรึกษาเรื่องศาสตร์ตัวเลข คัดเลือกเบอร์มงคลเสริมการเงินที่เหมาะกับดวงและอาชีพของคุณ หรือทดลองวิเคราะห์เบอร์ที่ใช้อยู่ได้ฟรีที่ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> ทีมงาน Supernumber พร้อมดูแลและให้คำแนะนำอย่างใกล้ชิดครับ</p>

<ul>
  <li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
  <li><strong>โทรศัพท์:</strong> 096-323-2656, 096-323-2665</li>
  <li><strong>LINE Official:</strong> @supernumber</li>
</ul>
HTML;
    }
}
