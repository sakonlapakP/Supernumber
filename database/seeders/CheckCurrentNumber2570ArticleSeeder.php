<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CheckCurrentNumber2570ArticleSeeder extends Seeder
{
    public const SLUG = 'check-current-number-supernumber-2570';

    public const PUBLISH_DATE = '2027-01-23';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/check-current-number-supernumber-2570/check-current-number-supernumber-2570_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/check-current-number-supernumber-2570/check-current-number-supernumber-2570.png';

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
                'topic' => 'ตรวจเช็คเบอร์ปัจจุบัน รู้ทันความก้าวหน้าของอนาคต',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:09',
                'type' => 'Evergreen',
                'topic' => 'ตรวจเช็คเบอร์ปัจจุบัน รู้ทันความก้าวหน้าของอนาคต',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/check_current_number_2570_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/check_current_number_2570_square.png'),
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
            'title' => 'ตรวจเช็คเบอร์ปัจจุบัน รู้ทันความก้าวหน้าของอนาคต',
            'slug' => self::SLUG,
            'excerpt' => 'วิเคราะห์เบอร์ฟรีด้วยตัวเองที่ www.supernumber.co.th แม่นยำโดย อ.พี่จิมมี่',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Luxury editorial studio photograph of a sleek champagne-gold-accented tablet and smartphone on a warm sunlit travertine marble desk with soft golden bokeh and clean champagne-cream negative space, subtle gold hairline frame and Kanit typography for Supernumber (1582x994).',
                'square_prompt' => 'Luxury editorial studio photograph of a sleek champagne-gold-accented tablet and smartphone on a warm sunlit travertine marble desk with soft golden bokeh and clean champagne-cream negative space, subtle gold hairline frame and Kanit typography for Supernumber (1254x1254).',
            ],
            'meta_description' => 'ตรวจเช็คเบอร์ปัจจุบันที่ใช้อยู่ฟรีที่ www.supernumber.co.th ระบบวิเคราะห์เบอร์แม่นยำโดย อ.พี่จิมมี่ พร้อมเลือกดูเบอร์มงคลที่เหมาะกับอาชีพและอนาคตของคุณ',
            'keywords' => 'เช็คเบอร์ปัจจุบัน, วิเคราะห์เบอร์มงคล, เว็บเบอร์มงคล, อ.พี่จิมมี่, supernumber',
            'lsi_keywords' => 'วิเคราะห์เบอร์มือถือฟรี, ตรวจเบอร์มงคล, เปลี่ยนเบอร์มงคล, จัดวางเบอร์ตามอาชีพ, เลือกเบอร์มงคลด้วยตัวเอง, ทำนายเบอร์โทรศัพท์, เลข 7 หลักท้าย, เบอร์ดีเสริมอนาคต, ศาสตร์ตัวเลข, ปรึกษาเปลี่ยนเบอร์',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 1, 23, 9, 9, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<h2>ตรวจเช็คเบอร์ปัจจุบันที่ใช้อยู่ จะได้รู้ถึงความก้าวหน้าของอนาคต</h2>
<p>เคยสงสัยไหมครับว่าเบอร์โทรศัพท์มือถือที่เราใช้งานอยู่ทุกวัน ส่งผลต่อจังหวะชีวิต การงาน การเงิน และความสัมพันธ์อย่างไรบ้าง? ในยุคที่มือถือเป็นเครื่องมือหลักในการติดต่อสื่อสารและทำธุรกิจ การ <strong>ตรวจเช็คเบอร์ปัจจุบัน</strong> จึงเป็นจุดเริ่มต้นสำคัญที่จะช่วยให้คุณมองเห็นจุดแข็ง จุดอ่อน และทิศทางความก้าวหน้าของอนาคตได้ชัดเจนยิ่งขึ้น</p>
<p>ที่เว็บไซต์ <a href="https://www.supernumber.co.th"><strong>www.supernumber.co.th</strong></a> คุณสามารถใช้บริการ <strong>วิเคราะห์เบอร์ได้ง่ายๆ ด้วยตัวคุณเองฟรี</strong> พร้อมเลือกดูเบอร์มงคลที่คัดสรรมาอย่างพิถีพิถันได้ทันที ด้วยระบบวิเคราะห์ที่แม่นยำซึ่งพัฒนาจากองค์ความรู้ของ <strong>อ.พี่จิมมี่</strong> ผู้เชี่ยวชาญด้านศาสตร์ตัวเลขที่มีประสบการณ์เปลี่ยนเบอร์ให้ผู้คนมากมายประสบความสำเร็จมาแล้ว</p>

<h2>ทำไมควรตรวจเช็คเบอร์มือถือปัจจุบันก่อนวางแผนอนาคต?</h2>
<ul>
  <li><strong>รู้จุดแข็งที่ซ่อนอยู่ในเบอร์เดิม:</strong> ค้นพบว่าเลข 7 หลักท้ายของคุณเด่นด้านใด เช่น การเจรจา เสน่ห์เมตตา สติปัญญา หรือการเงิน เพื่อต่อยอดให้ตรงจุด</li>
  <li><strong>มองเห็นจุดรั่วไหลที่ควรระวัง:</strong> ตรวจสอบว่ามีคู่เลขที่ทำให้เหนื่อยฟรี เงินเก็บไม่อยู่ หรือสื่อสารติดขัดแฝงอยู่หรือไม่</li>
  <li><strong>วางแผนเลือกเบอร์ใหม่ได้แม่นยำขึ้น:</strong> เมื่อเข้าใจโครงสร้างเบอร์เดิมแล้ว จะช่วยให้จัดวางเบอร์ใหม่ให้สอดคล้องกับอาชีพและเป้าหมายชีวิตได้ลงตัวยิ่งขึ้น</li>
</ul>

<h2>ฟีเจอร์เด่นบนเว็บไซต์ www.supernumber.co.th ที่ใช้งานได้ทันที</h2>
<p>เว็บไซต์ Supernumber ออกแบบมาให้ใช้งานง่าย รวดเร็ว และครบจบในที่เดียว ทั้งสำหรับมือใหม่ที่อยากเช็คเบอร์ตัวเอง และผู้ที่กำลังมองหาเบอร์มงคลชุดใหม่</p>

<h3>1. ระบบวิเคราะห์เบอร์มือถือฟรีด้วยตัวเอง</h3>
<p>เพียงกรอกเบอร์โทรศัพท์ 10 หลัก ระบบจะประมวลผลความหมายของ <strong>คู่เลข 7 หลักท้าย</strong> แยกให้เห็นชัดเจนทั้งด้านการงาน การเงิน ความรัก สุขภาพ และสติปัญญา พร้อมสรุปคะแนนภาพรวมให้อ่านเข้าใจง่ายในไม่กี่วินาที</p>

<h3>2. ค้นหาและเลือกดูเบอร์มงคลได้ตามต้องการ</h3>
<p>สามารถเลือกกรองเบอร์มงคลตามหมวดหมู่ที่ต้องการ เช่น เสริมการเงิน การงาน ค้าขาย ความรัก หรือระบุคู่เลขที่ชอบและเลขที่ไม่ต้องการได้ทันที โดยทุกเบอร์ผ่านการคัดกรองเบื้องต้นมาแล้ว</p>

<h3>3. บริการจัดวางเบอร์เฉพาะบุคคลโดย อ.พี่จิมมี่</h3>
<p>หากต้องการความละเอียดระดับเฉพาะบุคคล เช่น จัดวางเบอร์ให้เข้ากับอาชีพ ตำแหน่งงาน หรือเป้าหมายทางการเงิน สามารถแอด LINE <strong>@supernumber</strong> เพื่อปรึกษาและรับคำแนะนำโดยตรงได้ทันที</p>

<h2>ตารางเปรียบเทียบบริการบน Supernumber เลือกใช้ให้ตรงความต้องการ</h2>
<table>
  <thead>
    <tr>
      <th>บริการ</th>
      <th>จุดเด่น</th>
      <th>เหมาะกับใคร</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>วิเคราะห์เบอร์ฟรีบนเว็บ</strong></td>
      <td>รู้ผลทันที อ่านง่าย แยกคะแนนครบทุกด้าน</td>
      <td>ผู้ที่อยากเช็คเบอร์ปัจจุบันก่อนตัดสินใจ</td>
    </tr>
    <tr>
      <td><strong>เลือกดูเบอร์มงคลด้วยตัวเอง</strong></td>
      <td>กรองตามหมวดหมู่ คู่เลข และงบประมาณได้อิสระ</td>
      <td>ผู้ที่มีคู่เลขในใจและต้องการเปรียบเทียบหลายเบอร์</td>
    </tr>
    <tr>
      <td><strong>ปรึกษาจัดวางเบอร์กับ อ.พี่จิมมี่</strong></td>
      <td>วิเคราะห์เจาะจงตามอาชีพและเป้าหมายรายบุคคล</td>
      <td>ผู้บริหาร เจ้าของกิจการ หรือผู้ที่ต้องการเบอร์เฉพาะทาง</td>
    </tr>
  </tbody>
</table>

<h2>3 ขั้นตอนง่ายๆ ในการตรวจเช็คเบอร์ปัจจุบัน</h2>
<ol>
  <li><strong>เข้าเว็บไซต์:</strong> ไปที่ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> ผ่านมือถือหรือคอมพิวเตอร์</li>
  <li><strong>กรอกเบอร์โทรศัพท์ 10 หลัก:</strong> พิมพ์เบอร์ปัจจุบันที่ใช้อยู่ลงในช่องวิเคราะห์เบอร์แล้วกดปุ่มวิเคราะห์</li>
  <li><strong>อ่านผลวิเคราะห์และวางแผนต่อ:</strong> ตรวจสอบความหมายของแต่ละคู่เลข หากพบคู่เลขที่ควรปรับ สามารถเลือกดูเบอร์ใหม่ในเว็บหรือทักปรึกษาทีมงานได้ทันที</li>
</ol>

<h2>คำถามที่พบบ่อยเกี่ยวกับการเช็คเบอร์ปัจจุบัน (FAQ)</h2>

<h3>วิเคราะห์เบอร์บนเว็บไซต์ www.supernumber.co.th มีค่าใช้จ่ายไหม?</h3>
<p>ใช้งานได้ฟรีไม่มีค่าใช้จ่ายครับ สามารถกรอกเบอร์เพื่อตรวจเช็คความหมายและคะแนนภาพรวมได้ตลอด 24 ชั่วโมง</p>

<h3>จำเป็นต้องเปลี่ยนเบอร์ใหม่ทันทีหลังเช็คเบอร์หรือไม่?</h3>
<p>ไม่จำเป็นครับ หากผลวิเคราะห์ออกมาสมดุลและส่งเสริมอาชีพที่ทำอยู่แล้วก็สามารถใช้ต่อได้อย่างมั่นใจ แต่หากพบคู่เลขเสียที่ส่งผลต่อการเงินหรือการงาน การวางแผนเปลี่ยนเบอร์ที่เหมาะสมจะช่วยเสริมความราบรื่นได้มากขึ้น</p>

<h3>หากไม่แน่ใจว่าอาชีพของตัวเองเหมาะกับเลขคู่ไหน ทำอย่างไรดี?</h3>
<p>สามารถแอด LINE <strong>@supernumber</strong> แจ้งอาชีพและเป้าหมายที่ต้องการเสริม เพื่อให้ อ.พี่จิมมี่ และทีมงานช่วยคัดเลือกและจัดวางเบอร์ที่เหมาะกับคุณโดยเฉพาะครับ</p>

<h2>สนใจตรวจเช็คเบอร์หรือเปลี่ยนเบอร์กับ Supernumber</h2>
<p>เริ่มต้นตรวจเช็คเบอร์ปัจจุบันของคุณวันนี้ เพื่อเปิดรับความก้าวหน้าและโอกาสใหม่ๆ ที่ดีกว่าเดิมได้ที่ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> หรือปรึกษาทีมงานของเราได้โดยตรงครับ</p>

<ul>
  <li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
  <li><strong>โทรศัพท์:</strong> 096-323-2656, 096-323-2665</li>
  <li><strong>LINE Official:</strong> <a href="http://bit.ly/2MqISpp">@supernumber</a></li>
</ul>
HTML;
    }
}
