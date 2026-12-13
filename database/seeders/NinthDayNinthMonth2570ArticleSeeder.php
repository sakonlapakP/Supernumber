<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class NinthDayNinthMonth2570ArticleSeeder extends Seeder
{
    public const SLUG = 'ninth-day-ninth-month-meaning-of-9';

    public const PUBLISH_DATE = '2027-09-09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/ninth-day-ninth-month-meaning-of-9/ninth-day-ninth-month-meaning-of-9_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/ninth-day-ninth-month-meaning-of-9/ninth-day-ninth-month-meaning-of-9.png';

    public function run(): void
    {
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
                'type' => 'วันสำคัญ',
                'topic' => 'วันที่ 9 เดือน 9 รู้จักเลข 9 ดาวเกตุคืออะไร',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:09',
                'type' => 'วันสำคัญ',
                'topic' => 'วันที่ 9 เดือน 9 รู้จักเลข 9 ดาวเกตุคืออะไร',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        return [
            'title' => 'วันที่ 9 เดือน 9 รู้จักเลข 9 ดาวเกตุคืออะไร',
            'slug' => self::SLUG,
            'excerpt' => 'คำอวยพรวันดี 9 เดือน 9 พร้อมทำความรู้จักเลข 9 หรือดาวเกตุในศาสตร์โหราศาสตร์ไทย',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Ultra-luxury dark espresso-brown backdrop with radiant luminous 24k champagne-gold stardust wave, golden light trails and bokeh orbs, minimal thin gold hairline frame and bright metallic gold Kanit Thai typography blessing for 9/9 (1582x994).',
                'square_prompt' => 'Ultra-luxury dark espresso-brown backdrop with radiant luminous 24k champagne-gold stardust wave, golden light trails and bokeh orbs, minimal thin gold hairline frame and bright metallic gold Kanit Thai typography blessing for 9/9 (1254x1254).',
            ],
            'meta_description' => 'สวัสดีวันที่ 9 เดือน 9 ทำความรู้จักเลข 9 คือดาวเกตุ ดาวเกตุคืออะไรในโหราศาสตร์ไทย มีความหมายและพลังเด่นด้านใด พร้อมวิธีเสริมสิริมงคลรับวันดี',
            'keywords' => 'วันที่ 9 เดือน 9, ดาวเกตุคืออะไร, เลข 9 ดาวเกตุ, ความหมายดาวเกตุ, supernumber',
            'lsi_keywords' => 'พระเกตุเลข 9, โหราศาสตร์ไทยดาวเกตุ, พลังขยายของดาวเกตุ, ดาววิญญาณธาตุ, สิ่งศักดิ์สิทธิ์คุ้มครอง, ลางสังหรณ์เลข 9, เลขเก้าก้าวหน้า, คำอวยพรวันที่ 9 เดือน 9, ฤกษ์ดี 09.09, ศาสตร์ตัวเลขไทย',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 9, 9, 9, 9, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<h2>สวัสดีวันดี วันที่ 9 เดือน 9 คำอวยพรจาก Supernumber</h2>
<p>วันนี้วันดี วันที่ 9 เดือน 9 <strong>Supernumber</strong> ขอให้ทุกท่านที่ผ่านเข้ามาอ่านบทความนี้พบแต่ <strong>ความเจริญก้าวหน้ายิ่งๆ ขึ้นไป มีความสุข ร่ำรวย โชคดี คิดทำสิ่งใดก็ประสบความสำเร็จและสมหวังในทุกๆ เรื่องตลอดไป</strong></p>
<p>ในโอกาสวันมงคลที่เลข 9 มาบรรจบกันทั้งวันและเดือน ชวนมาทำความรู้จักความหมายที่แท้จริงของ <strong>เลข 9</strong> ในศาสตร์โหราศาสตร์ไทย ซึ่งมีชื่อเรียกสำคัญว่า <strong>"ดาวเกตุ" (พระเกตุ)</strong> หลายคนอาจเคยได้ยินชื่อนี้แต่ยังไม่แน่ใจว่า <strong>ดาวเกตุคืออะไร</strong> มีลักษณะพลังงานอย่างไร และเหตุใดจึงมีบทบาทพิเศษแตกต่างจากดาวดวงอื่น บทความนี้สรุปไว้ให้เข้าใจง่ายครบถ้วนครับ</p>

<h2>เลข 9 คือ ดาวเกตุ — ดาวเกตุคืออะไรในโหราศาสตร์ไทย?</h2>
<p>ในระบบโหราศาสตร์ไทยและศาสตร์ตัวเลข <strong>เลข 9 แทนสัญลักษณ์ของ "ดาวเกตุ" (๙)</strong> หรือ <strong>พระเกตุ</strong> ซึ่งเป็น <strong>ดาวอากาศธาตุ / วิญญาณธาตุ</strong> ไม่ใช่ดาวเคราะห์ที่มีตัวตนเป็นมวลสารอย่างดาวอาทิตย์หรือดาวจันทร์ แต่เป็น <strong>จุดคราส (จุดตัดทางโคจร)</strong> ที่เชื่อมโยงกับพลังเหนือธรรมชาติ สิ่งศักดิ์สิทธิ์ จิตวิญญาณ และคลื่นพลังงานที่มองไม่เห็น</p>
<p>ตามคติโหราศาสตร์ไทยโบราณเปรียบว่า <strong>"ดาวเกตุไม่มีเรือนเกษตรเป็นของตัวเอง"</strong> จึงมีลักษณะอิสระ เดินทางไปได้ทั่วทุกภพเรือน และมีคุณสมบัติสำคัญที่สุดคือการทำหน้าที่เป็น <strong>"ตัวขยายพลัง" (Amplifier)</strong> เมื่อดาวเกตุไปสถิตหรือเชื่อมโยงกับเรื่องใดหรือดาวดวงใด ก็จะช่วยกระตุ้นและขยายพลังของสิ่งนั้นให้โดดเด่นและส่งผลชัดเจนยิ่งขึ้น</p>

<h2>5 ความหมายและอิทธิพลเด่นของดาวเกตุ (เลข 9)</h2>

<h3>1. สิ่งศักดิ์สิทธิ์คุ้มครองและแคล้วคลาด</h3>
<p>ดาวเกตุเป็นตัวแทนของบุญเก่า ครูบาอาจารย์ และสิ่งศักดิ์สิทธิ์ที่คอยปกปักรักษา ผู้ที่ได้รับอิทธิพลดีของดาวเกตุมักมีเหตุให้รอดพ้นจากอุปสรรคหรือปัญหาคับขันได้อย่างน่าอัศจรรย์ และมักมีความศรัทธาสนใจในธรรมะ สมาธิ หรือศาสตร์แห่งจิตวิญญาณ</p>

<h3>2. ลางสังหรณ์แม่นยำและไหวพริบเฉียบคม</h3>
<p>ด้วยความเป็นดาวแห่งคลื่นพลังงานและญาณหยั่งรู้ ดาวเกตุจึงส่งเสริมเรื่อง <strong>ซิกเซนส์ (Sixth Sense)</strong> ความคิดแวบแรกที่แม่นยำ และการมองเห็นจังหวะโอกาสได้ไวกว่าผู้อื่น ช่วยให้ตัดสินใจในเรื่องสำคัญได้อย่างเฉียบขาด</p>

<h3>3. ความล้ำสมัย เทคโนโลยี และต่างประเทศ</h3>
<p>อีกหนึ่งความหมายสำคัญของดาวเกตุในยุคปัจจุบันคือ <strong>ความทันสมัย นวัตกรรม ออนไลน์ และสิ่งที่อยู่ไกลตัว</strong> จึงเชื่อมโยงกับเทคโนโลยี ธุรกิจดิจิทัล ภาษาต่างประเทศ การเดินทางไกล และการติดต่อสื่อสารข้ามวัฒนธรรม</p>

<h3>4. โชคลาภแบบไม่คาดฝันและโอกาสใหม่ๆ</h3>
<p>ดาวเกตุมีจังหวะพลังงานที่เคลื่อนไหวรวดเร็วและไม่ยึดติดกรอบเดิม จึงมักนำพา <strong>โอกาสที่คาดไม่ถึง</strong> ความช่วยเหลือจากบุคคลภายนอก หรือความสำเร็จแบบก้าวกระโดดเมื่อถึงจังหวะที่เหมาะสม</p>

<h3>5. พลังแห่งการ "ขยายผล" (ข้อควรรู้สำคัญของดาวเกตุ)</h3>
<p>ความพิเศษของเลข 9 หรือดาวเกตุคือเป็น <strong>พลังขยายที่เป็นกลาง</strong> หากอยู่ร่วมกับพลังงานด้านดี (เช่น ความขยัน ปัญญา เมตตา หรือจังหวะที่ดี) ดาวเกตุจะยิ่งหนุนให้เจริญก้าวหน้าทวีคูณ แต่หากอยู่กับความประมาทหรือพลังด้านลบ ก็อาจขยายความวุ่นวายให้มากขึ้นได้เช่นกัน ดังนั้นการมีสติและวางรากฐานชีวิตที่ดีจึงเป็นหัวใจสำคัญของการใช้พลังดาวเกตุ</p>

<h2>ตารางสรุปคุณสมบัติเด่นของดาวเกตุ (เลข 9)</h2>
<table>
  <thead>
    <tr>
      <th>หัวข้อ</th>
      <th>ความหมายและลักษณะของดาวเกตุ (เลข 9)</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>ธาตุและธรรมชาติ</strong></td>
      <td>วิญญาณธาตุ / อากาศธาตุ คลื่นพลังงานที่เคลื่อนไหวเร็วและเป็นอิสระ</td>
    </tr>
    <tr>
      <td><strong>บทบาทหลักในดวงชะตา</strong></td>
      <td>ตัวขยายพลัง กระตุ้นให้เรื่องที่เกี่ยวข้องเด่นชัดและเห็นผลไวขึ้น</td>
    </tr>
    <tr>
      <td><strong>จุดเด่นด้านชีวิต</strong></td>
      <td>สิ่งศักดิ์สิทธิ์คุ้มครอง แคล้วคลาด ลางสังหรณ์แม่นยำ โอกาสไม่คาดฝัน</td>
    </tr>
    <tr>
      <td><strong>สายงานและบริบทที่เด่น</strong></td>
      <td>เทคโนโลยี ออนไลน์ ต่างประเทศ งานสร้างสรรค์ วัตถุมงคล งานที่ปรึกษา</td>
    </tr>
    <tr>
      <td><strong>ข้อควรรู้</strong></td>
      <td>เป็นพลังขยายสองด้าน จึงควรตั้งมั่นในสติ คุณธรรม และการวางแผนรอบคอบ</td>
    </tr>
  </tbody>
</table>

<h2>การเสริมพลังดีของดาวเกตุในวันดี วันที่ 9 เดือน 9</h2>
<p>ในวันที่ 9 เดือน 9 ซึ่งมีพลังของเลข 9 ซ้อนกันอย่างลงตัว หลายท่านนิยมทำกิจกรรมที่สอดคล้องกับธรรมชาติของดาวเกตุเพื่อเปิดรับความเจริญก้าวหน้า เช่น:</p>
<ul>
  <li><strong>ไหว้พระ สวดมนต์ และนั่งสมาธิ:</strong> เพื่อปรับคลื่นจิตให้สงบนิ่ง สอดรับกับพลังวิญญาณธาตุของดาวเกตุ</li>
  <li><strong>ทำบุญอุทิศส่วนกุศลและระลึกถึงครูบาอาจารย์:</strong> เสริมแรงหนุนด้านเมตตาและการคุ้มครองแคล้วคลาด</li>
  <li><strong>เริ่มต้นเรียนรู้เทคโนโลยีหรือวางแผนงานใหม่:</strong> ใช้พลังความก้าวหน้าและทันสมัยของดาวเกตุเป็นจุดสตาร์ทที่ดีในเวลา 09.09 น.</li>
</ul>

<h2>เปลี่ยนเบอร์เปลี่ยนชีวิตกับ Supernumber</h2>
<p>ในวันดี วันที่ 9 เดือน 9 นี้ หากท่านใดสนใจศึกษาศาสตร์ตัวเลข อยากทดลองตรวจเช็คเบอร์ปัจจุบันที่ใช้อยู่ฟรี หรือต้องการคำแนะนำเรื่องการเลือกเบอร์มงคล สามารถเข้าชมและติดต่อทีมงาน <strong>Supernumber</strong> ได้ตลอดเวลาครับ</p>

<ul>
  <li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
  <li><strong>โทรศัพท์:</strong> 096-323-2656, 096-323-2665</li>
  <li><strong>LINE Official:</strong> @supernumber</li>
</ul>
HTML;
    }
}
