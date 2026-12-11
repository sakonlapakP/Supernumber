<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ChildrensDay2570ArticleSeeder extends Seeder
{
    public const SLUG = 'childrens-day-blessings-2570';

    public const PUBLISH_DATE = '2027-01-09';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/childrens-day-blessings-2570/childrens-day-blessings-2570_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/childrens-day-blessings-2570/childrens-day-blessings-2570.png';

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
            // Preserve live publish state if the scheduled publisher already ran.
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
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:00',
                'type' => 'วันสำคัญ',
                'topic' => 'วันเด็ก',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    /**
     * Ensure both cover images exist on the public disk and public/storage mirror.
     */
    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/childrens_day_2570_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/childrens_day_2570_square.png'),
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
            'title' => 'สุขสันต์วันเด็ก กับคู่เลขเสริมสติปัญญาดี เบอร์มงคลเหมาะกับวัยเรียน',
            'slug' => self::SLUG,
            'excerpt' => 'Happy Children\'s Day สุขสันต์วันเด็ก กับคู่เลขเสริมสติปัญญาดี พร้อมแนวทางเลือกเบอร์มงคลที่เหมาะกับวัยเรียน นักเรียน และนักศึกษา จาก Supernumber',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Warm natural-light editorial photograph of a cheerful 10-year-old Thai Asian schoolchild on the right side of a wooden study desk writing homework in an open notebook, soft afternoon sunlight, clean cream wall negative space on the left, subtle gold hairline frame and Kanit typography for Supernumber (1582x994).',
                'square_prompt' => 'Warm natural-light editorial photograph of a cheerful 10-year-old Thai Asian schoolchild on the right side of a wooden study desk writing homework in an open notebook, soft afternoon sunlight, clean cream wall negative space on the left, subtle gold hairline frame and Kanit typography for Supernumber (1254x1254).',
            ],
            'meta_description' => 'สุขสันต์วันเด็ก รวมคู่เลขเสริมสติปัญญาดี 14 41, 15 51, 16 61 เบอร์มงคลเหมาะกับวัยเรียนและนักศึกษา เสริมไหวพริบ สมาธิ และการเรียนราบรื่น',
            'keywords' => 'สุขสันต์วันเด็ก, เบอร์มงคลวัยเรียน, คู่เลขเสริมสติปัญญา, เลขมงคลการเรียน, เบอร์มงคล supernumber',
            'lsi_keywords' => 'คู่เลข 14 41, คู่เลข 15 51, คู่เลข 16 61, เบอร์มงคลนักเรียน, เบอร์มงคลนักศึกษา, เลขเสริมสมาธิการเรียน, เลขเสริมไหวพริบ, วิเคราะห์เบอร์มงคล, วันเด็กแห่งชาติ, ของขวัญวันเด็ก',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2027, 1, 9, 9, 0, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<h2>สุขสันต์วันเด็กแห่งชาติ กับคู่เลขเสริมสติปัญญาดีสำหรับวัยเรียน</h2>
<p>Happy Children's Day สุขสันต์วันเด็กแห่งชาติครับ ในโอกาสพิเศษของน้องๆ เยาวชน <strong>Supernumber</strong> ขอนำสาระดีๆ เกี่ยวกับ <strong>คู่เลขเสริมสติปัญญาดี</strong> และแนวทางการเลือก <strong>เบอร์มงคลที่เหมาะกับ "วัยเรียน"</strong> มาฝากกัน สำหรับคุณพ่อคุณแม่ที่อยากส่งเสริมด้านการเรียนรู้ สมาธิ และไหวพริบให้กับลูกๆ รวมถึงน้องๆ นักเรียนและนักศึกษาที่กำลังมองหาเบอร์ดีไว้ช่วยเสริมความมั่นใจในการเรียน การสอบ และการทำกิจกรรมอย่างรอบด้าน</p>

<h2>เจาะลึก 3 คู่เลขเสริมสติปัญญาดี ที่เหมาะกับวัยเรียน</h2>
<p>ในศาสตร์ตัวเลขมงคล มีคู่เลขโดดเด่น 3 คู่ที่ได้รับความนิยมอย่างมากสำหรับนักเรียนและนักศึกษา เพราะช่วยส่งเสริมทั้งความคิดที่เป็นระบบ ความจำ ไหวพริบ และความรอบคอบในการเรียนและการใช้ชีวิตประจำวัน</p>

<h3>1. คู่เลข 14 / 41 — ดีเด่นด้านสติปัญญา ไหวพริบเป็นเลิศ การเรียนราบรื่น</h3>
<p><strong>14 และ 41</strong> เป็นคู่เลขแห่งสติปัญญาและการสื่อสารที่มีประสิทธิภาพ ช่วยให้ผู้ใช้งานมีไหวพริบปฏิภาณดี จับประเด็นเก่ง เข้าใจเนื้อหาบทเรียนได้อย่างรวดเร็ว กล้าคิด กล้าแสดงออกอย่างมีเหตุผล เหมาะมากสำหรับนักเรียน นักศึกษา ที่ต้องพรีเซนต์งาน สอบสัมภาษณ์ หรือเรียนในสายที่ต้องใช้การวิเคราะห์และการเจรจา</p>
<ul>
  <li><strong>จุดเด่น:</strong> หัวไว จดจำบทเรียนแม่นยำ สื่อสารชัดเจน มีความมั่นใจในห้องเรียน</li>
  <li><strong>เหมาะกับใคร:</strong> นักเรียนประถม-มัธยม นักศึกษาสายบริหาร นิเทศศาสตร์ กฎหมาย และสายภาษา</li>
</ul>

<h3>2. คู่เลข 15 / 51 — เลขแห่งความดีและสติปัญญาเลิศ ฉลาด เรียนดี มีเหตุผล</h3>
<p><strong>15 และ 51</strong> คือคู่เลขที่ผสานพลังของความมุ่งมั่นกับปัญญาและคุณธรรม ส่งเสริมให้เป็นคนใฝ่รู้ มีสมาธิในการอ่านหนังสือ รู้จักคิดวิเคราะห์อย่างเป็นขั้นเป็นตอน อีกทั้งยังเป็นที่รักใคร่เอ็นดูของครูอาจารย์และผู้ใหญ่ จึงช่วยให้เส้นทางการศึกษาราบรื่นและก้าวหน้าอย่างมั่นคง</p>
<ul>
  <li><strong>จุดเด่น:</strong> สมาธิดี มีวินัยในการอ่านหนังสือ ผู้ใหญ่และครูอาจารย์เมตตาให้การสนับสนุน</li>
  <li><strong>เหมาะกับใคร:</strong> น้องๆ ที่กำลังเตรียมสอบแข่งขัน สอบเข้ามหาวิทยาลัย สายวิทย์-คณิต แพทย์ วิศวะ และงานวิจัย</li>
</ul>

<h3>3. คู่เลข 16 / 61 — มีความคิดสร้างสรรค์ รอบคอบ วางแผนเก่ง ไร้อุปสรรค</h3>
<p><strong>16 และ 61</strong> โดดเด่นเรื่องความคิดสร้างสรรค์ควบคู่กับความละเอียดรอบคอบ ช่วยให้วางแผนการเรียนและการจัดการเวลาได้อย่างลงตัว คิดอย่างมีวิสัยทัศน์ ลดความประมาทในการทำข้อสอบหรือทำงานกลุ่ม จึงช่วยให้ผ่านพ้นอุปสรรคทางการเรียนไปได้อย่างราบรื่น</p>
<ul>
  <li><strong>จุดเด่น:</strong> วางแผนเก่ง มีไอเดียสร้างสรรค์ รอบคอบ ไม่สะเพร่าเวลาทำข้อสอบ</li>
  <li><strong>เหมาะกับใคร:</strong> นักเรียนนักศึกษาสายศิลปะ สถาปัตยกรรม ออกแบบ เทคโนโลยี และผู้ที่ทำกิจกรรมควบคู่การเรียน</li>
</ul>

<h2>ตารางเปรียบเทียบคู่เลขเสริมสติปัญญาสำหรับวัยเรียน</h2>
<table>
  <thead>
    <tr>
      <th>คู่เลขมงคล</th>
      <th>พลังเด่นด้านการเรียน</th>
      <th>กลุ่มวัยเรียนที่แนะนำ</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>14 / 41</strong></td>
      <td>สติปัญญาดี ไหวพริบเป็นเลิศ สื่อสารเก่ง</td>
      <td>สายภาษา บริหาร นิเทศฯ และงานพรีเซนต์</td>
    </tr>
    <tr>
      <td><strong>15 / 51</strong></td>
      <td>สมาธิดี ใฝ่รู้ มีเหตุผล ครูอาจารย์เมตตา</td>
      <td>เตรียมสอบแข่งขัน สายวิทย์-คณิต วิชาการ</td>
    </tr>
    <tr>
      <td><strong>16 / 61</strong></td>
      <td>ความคิดสร้างสรรค์ รอบคอบ วางแผนเก่ง</td>
      <td>สายออกแบบ ศิลปะ เทคโนโลยี และกิจกรรม</td>
    </tr>
  </tbody>
</table>

<h2>เคล็ดลับเลือกเบอร์มงคลให้เหมาะกับน้องๆ วัยเรียนและนักศึกษา</h2>
<ul>
  <li><strong>เลือกให้ตรงกับสไตล์การเรียน:</strong> หากเน้นการคิดวิเคราะห์ สอบแข่งขัน หรือสื่อสาร แนะนำให้มีคู่เลข <code>14 / 41</code> หรือ <code>15 / 51</code> แต่หากเน้นงานออกแบบ ความคิดสร้างสรรค์ และการวางแผน คู่เลข <code>16 / 61</code> จะตอบโจทย์ได้ดี</li>
  <li><strong>ดูความสมดุลของเลขทั้ง 7 หลักท้าย:</strong> นอกจากคู่เลขเสริมสติปัญญาแล้ว ควรจัดวางตำแหน่งตัวเลขทั้งเบอร์ให้ร้อยเรียงสอดคล้องกัน เช่น ปิดท้ายด้วย <code>15</code>, <code>51</code> หรือ <code>45</code> เพื่อเสริมความนิ่งและสมาธิ</li>
  <li><strong>หลีกเลี่ยงคู่เลขที่ทำให้ขาดสมาธิ:</strong> สำหรับวัยเรียนควรเลี่ยงคู่เลขที่ส่งผลให้ใจร้อน วอกแวก หรือหงุดหงิดง่าย เช่น <code>03/30</code>, <code>37/73</code> หรือ <code>38/83</code></li>
  <li><strong>ตรวจสอบเบอร์เดิมก่อนเปลี่ยน:</strong> คุณพ่อคุณแม่หรือน้องๆ สามารถนำเบอร์ที่ใช้อยู่ในปัจจุบันมาวิเคราะห์ความหมายก่อน เพื่อดูว่าควรเสริมพลังด้านใดเพิ่มเติม</li>
</ul>

<h2>คำถามที่พบบ่อยเกี่ยวกับเบอร์มงคลวัยเรียน (FAQ)</h2>

<h3>เด็กอายุเท่าไหร่จึงเริ่มใช้เบอร์มงคลวัยเรียนได้?</h3>
<p>สามารถเริ่มใช้ได้ตั้งแต่น้องๆ เริ่มมีโทรศัพท์มือถือส่วนตัวเพื่อใช้ติดต่อผู้ปกครองหรือเรียนออนไลน์ โดยเน้นคู่เลขที่อ่อนโยนและเสริมสมาธิอย่าง <code>14/41</code>, <code>15/51</code> และ <code>45/54</code></p>

<h3>สามารถใส่ทั้ง 14, 15 และ 16 ไว้ในเบอร์เดียวกันได้ไหม?</h3>
<p>สามารถจัดวางร่วมกันได้ เช่น <code>1415</code> หรือ <code>4156</code> เพื่อให้ได้ทั้งไหวพริบ สมาธิ และความรอบคอบ แต่ควรดูภาพรวมของเลข 7 หลักท้ายทั้งหมดให้สมดุลไม่ขัดแย้งกัน</p>

<h3>นักศึกษามหาวิทยาลัยที่กำลังจะเรียนจบ ควรเสริมเลขอะไรเพิ่ม?</h3>
<p>นอกจากคู่เลขสติปัญญา <code>14/41</code> และ <code>15/51</code> แล้ว สามารถเสริมคู่เลขเมตตาและการงาน เช่น <code>45/54</code> หรือ <code>46/64</code> เพื่อช่วยให้สอบสัมภาษณ์งานและเริ่มต้นวัยทำงานได้อย่างราบรื่น</p>

<h2>เลือกดูเบอร์มงคลวัยเรียนและวิเคราะห์เบอร์ฟรีที่ Supernumber</h2>
<p>สำหรับคุณพ่อคุณแม่ที่อยากเสริมเรื่องสติปัญญาและการเรียนให้กับลูกๆ หรือตัวนักเรียน นักศึกษาเองที่สนใจเลือกดูเบอร์มงคลชุดใหม่ สามารถเข้าชมเบอร์ทั้งหมดและใช้งานระบบวิเคราะห์เบอร์ที่ใช้อยู่ได้ฟรีที่เว็บไซต์ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> หรือทักมาปรึกษาทีมงานของเราได้โดยตรงครับ</p>

<ul>
  <li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
  <li><strong>โทรศัพท์:</strong> 096-323-2656, 096-323-2665</li>
  <li><strong>LINE Official:</strong> <a href="http://bit.ly/2MqISpp">@supernumber</a></li>
</ul>
HTML;
    }
}
