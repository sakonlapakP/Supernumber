<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LeaveOldLoveBehindCharmNumbers2026ArticleSeeder extends Seeder
{
    public const SLUG = 'leave-old-love-behind-charm-numbers-2026';

    public const PUBLISH_DATE = '2026-12-30';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/leave-old-love-behind-charm-numbers-2026/leave-old-love-behind-charm-numbers-2026_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/leave-old-love-behind-charm-numbers-2026/leave-old-love-behind-charm-numbers-2026.png';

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
                'type' => 'Seasonal',
                'topic' => 'ทิ้งคนเก่าไว้กับปีเก่า เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => '09:09',
                'type' => 'Seasonal',
                'topic' => 'ทิ้งคนเก่าไว้กับปีเก่า เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์',
                'is_lottery' => false,
                'status' => ArticlePlan::STATUS_DONE,
                'article_id' => $article->id,
            ]);
        }
    }

    public function syncCoverImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/holidays/leave_old_love_behind_charm_numbers_2026_landscape.png'),
            self::COVER_SQUARE_PATH => public_path('images/holidays/leave_old_love_behind_charm_numbers_2026_square.png'),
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
            'title' => 'ทิ้งคนเก่าไว้กับปีเก่า เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์',
            'slug' => self::SLUG,
            'excerpt' => 'เริ่มต้นปีใหม่ด้วยหัวใจที่สดใส ทิ้งเรื่องราวความรักเดิมๆ ไว้กับปีเก่า แล้วเปิดรับความสัมพันธ์ครั้งใหม่ด้วย 4 คู่เลขเสน่ห์ยอดนิยม 23/32, 24/42, 36/63 และ 46/64 จาก Supernumber',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'landscape_prompt' => 'Ultra-detailed 16:9 luxury New Year celebration editorial photograph, romantic midnight navy and deep burgundy night sky illuminated by soft golden champagne fireworks and delicate sparkling bokeh, two crystal champagne flutes clinking gently with golden effervescence in the lower half, surrounded by subtle velvet rose petals and warm fairy lights, generous clean dark atmospheric negative space in the upper half for headline placement, cinematic studio lighting, rich textures, shallow depth of field, warm gold and rose-gold color palette, no text, no letters, no watermark.',
                'square_prompt' => 'Ultra-detailed 1:1 luxury New Year celebration editorial photograph, romantic midnight navy and deep burgundy night sky illuminated by soft golden champagne fireworks and delicate sparkling bokeh, two crystal champagne flutes clinking gently with golden effervescence in the lower half, surrounded by subtle velvet rose petals and warm fairy lights, generous clean dark atmospheric negative space in the upper half for headline placement, cinematic studio lighting, rich textures, shallow depth of field, warm gold and rose-gold color palette, no text, no letters, no watermark.',
            ],
            'meta_description' => 'ทิ้งคนเก่าไว้กับปีเก่า เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์ 23/32, 24/42, 36/63 และ 46/64 เสริมเสน่ห์เมตตา ดึงดูดความรักดีๆ รับปีใหม่โดย Supernumber',
            'keywords' => 'กลุ่มเลขเสน่ห์, เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่, เบอร์มงคลความรัก, คู่เลข 23 32, คู่เลข 24 42, คู่เลข 36 63, คู่เลข 46 64, เบอร์มงคล supernumber',
            'lsi_keywords' => 'ทิ้งคนเก่าไว้กับปีเก่า, เปลี่ยนเบอร์รับปีใหม่, เลขเสน่ห์เมตตามหานิยม, เบอร์เสริมดวงความรัก, คู่เลขดึงดูดความรัก, จัดวางเบอร์มงคล, วิเคราะห์เบอร์มือถือฟรี, เบอร์มงคลคนโสด, ศาสตร์ตัวเลขความรัก',
            'author_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2026, 12, 30, 9, 9, 0, 'Asia/Bangkok')->timestamp,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<h2>ทิ้งคนเก่าไว้กับปีเก่า เปิดรับพลังงานความรักครั้งใหม่รับปีใหม่</h2>
<p>ช่วงเวลาส่งท้ายปีเก่าต้อนรับปีใหม่ คือจังหวะที่ดีที่สุดในการปล่อยวางความทรงจำที่ทำให้เหนื่อยใจ ทิ้งความสัมพันธ์ที่ไม่ชัดเจนไว้ข้างหลัง และเริ่มต้นบทใหม่ของชีวิตด้วยความมั่นใจมากขึ้น ในทางศาสตร์ตัวเลขมงคล เบอร์โทรศัพท์มือถือที่เราใช้ติดต่อสื่อสารอยู่ทุกวันเปรียบเสมือนคลื่นพลังงานที่ดึงดูดผู้คนและโอกาสเข้ามาในชีวิต การปรับเปลี่ยนมาใช้ <strong>กลุ่มเลขเสน่ห์</strong> จึงเป็นอีกหนึ่งวิธีที่ช่วยรีเซ็ตบรรยากาศความรัก เปิดทางให้ได้พบเจอคนใหม่ๆ ที่จริงใจและเข้ากันได้ดี</p>
<p>บทความนี้ <strong>Supernumber</strong> คัดสรร <strong>4 คู่เลขเสน่ห์ยอดนิยม (23/32, 24/42, 36/63 และ 46/64)</strong> พร้อมตารางเปรียบเทียบจุดเด่น หลักการจัดวางในเลข 7 หลักท้าย และคำแนะนำสำหรับคนโสดที่อยากเริ่มต้นความรักดีๆ ในปีใหม่นี้</p>

<h2>เจาะลึก 4 คู่เลขเสน่ห์ เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่</h2>

<h3>1. คู่เลข 23 / 32 — เสน่ห์แรง ดึงดูดใจตั้งแต่แรกพบ</h3>
<p><strong>23 และ 32</strong> คือคู่เลขแห่งแรงดึงดูดและความน่าค้นหา ผสานความอ่อนโยนของเลข 2 เข้ากับพลังความมั่นใจของเลข 3 ทำให้ผู้ใช้งานดูมีเสน่ห์โดดเด่น เป็นที่สะดุดตา และดึงดูดคนรอบข้างหรือเพศตรงข้ามเข้ามาทำความรู้จักได้ง่าย</p>
<ul>
  <li><strong>จุดเด่น:</strong> เสริมบุคลิกให้ดูมั่นใจ มีเสน่ห์ดึงดูดสูง มีโอกาสได้เจอคนใหม่ๆ เข้ามาสนใจอย่างต่อเนื่อง</li>
  <li><strong>เหมาะกับใคร:</strong> คนโสดที่อยากเปิดโอกาสให้มีคนเข้ามาจีบ หรือคนที่ต้องการเพิ่มความมั่นใจและแรงดึงดูดในตัวเอง</li>
</ul>

<h3>2. คู่เลข 24 / 42 — เสน่ห์เมตตามหานิยม อ่อนหวาน เป็นที่รักของทุกคน</h3>
<p><strong>24 และ 42</strong> เป็นคู่เลขแห่งความน่ารัก อ่อนโยน และความเป็นมิตร ช่วยให้การพูดคุยเป็นธรรมชาติ ชวนให้คนรอบข้างรู้สึกสบายใจเมื่ออยู่ใกล้ เกิดความเอ็นดูเมตตา และต่อยอดจากมิตรภาพสู่ความสัมพันธ์ที่อบอุ่นได้ง่าย</p>
<ul>
  <li><strong>จุดเด่น:</strong> พูดจาอ่อนหวาน เข้ากับคนง่าย มีคนคอยช่วยเหลือและเอ็นดู ดึงดูดความสัมพันธ์ที่นุ่มนวล</li>
  <li><strong>เหมาะกับใคร:</strong> ผู้ที่ต้องการความรักแบบอบอุ่น สบายใจ ไม่มีดราม่า และต้องการเสริมเสน่ห์ในการเข้าสังคม</li>
</ul>

<h3>3. คู่เลข 36 / 63 — เสน่ห์ความรักสดใส โรแมนติก และดึงดูดโชคลาภ</h3>
<p><strong>36 และ 63</strong> คือคู่เลขที่เต็มไปด้วยความมีชีวิตชีวา ความกระตือรือร้น และเสน่ห์ด้านความรัก ช่วยปลุกพลังความสดใสให้หัวใจกลับมาชุ่มชื่นอีกครั้ง ดึงดูดทั้งความรักที่โรแมนติกและโอกาสดีๆ ด้านการเงินไปพร้อมกัน</p>
<ul>
  <li><strong>จุดเด่น:</strong> ความรักสดใส มีสีสัน ดึงดูดคนที่เอาใจใส่ พร้อมเสริมพลังด้านการงานและการเงินควบคู่กัน</li>
  <li><strong>เหมาะกับใคร:</strong> คนที่อยากมูฟออนจากความเศร้าเดิมๆ แล้วกลับมาสดใส มีพลังดึงดูดทั้งความรักและความสำเร็จ</li>
</ul>

<h3>4. คู่เลข 46 / 64 — เสน่ห์วาจาอ่อนโยน ช่างเอาใจ สานสัมพันธ์ราบรื่น</h3>
<p><strong>46 และ 64</strong> เป็นคู่เลขที่โดดเด่นเรื่องการสื่อสารที่นุ่มนวลและเปี่ยมด้วยความใส่ใจ ทำให้พูดคุยสนุก เข้าใจความรู้สึกของอีกฝ่ายได้ดี สร้างบรรยากาศที่อบอุ่นและน่าจดจำ ช่วยให้ความสัมพันธ์พัฒนาไปได้อย่างราบรื่นและยืนยาว</p>
<ul>
  <li><strong>จุดเด่น:</strong> คุยเก่ง พูดจาน่าฟัง ช่างเอาใจ ลดความขัดแย้ง และสร้างความประทับใจในทุกบทสนทนา</li>
  <li><strong>เหมาะกับใคร:</strong> คนที่อยากให้ความสัมพันธ์ครั้งใหม่สื่อสารกันเข้าใจง่าย คุยกันได้ทุกเรื่อง และคบกันได้ยาวนาน</li>
</ul>

<h2>ตารางเปรียบเทียบกลุ่มเลขเสน่ห์ เลือกให้ตรงกับสไตล์ความรักของคุณ</h2>
<table>
  <thead>
    <tr>
      <th>คู่เลขเสน่ห์</th>
      <th>พลังเด่นด้านความรักและเสน่ห์</th>
      <th>สไตล์ความสัมพันธ์ที่เหมาะ</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><strong>23 / 32</strong></td>
      <td>เสน่ห์แรง น่าค้นหา ดึงดูดใจตั้งแต่แรกพบ</td>
      <td>อยากเปิดทางให้มีคนเข้ามาทำความรู้จักและสนใจมากขึ้น</td>
    </tr>
    <tr>
      <td><strong>24 / 42</strong></td>
      <td>เมตตามหานิยม อ่อนหวาน สบายใจเมื่ออยู่ใกล้</td>
      <td>ความรักอบอุ่น เป็นมิตร นุ่มนวล และจริงใจ</td>
    </tr>
    <tr>
      <td><strong>36 / 63</strong></td>
      <td>สดใส โรแมนติก มีชีวิตชีวา เสน่ห์พร้อมทรัพย์</td>
      <td>มูฟออนรับพลังบวก อยากได้ทั้งความรักดีและงานปัง</td>
    </tr>
    <tr>
      <td><strong>46 / 64</strong></td>
      <td>วาจาอ่อนโยน ช่างเอาใจ สื่อสารเข้าใจกันง่าย</td>
      <td>ความสัมพันธ์ที่คุยกันรู้เรื่อง ราบรื่น และยืนยาว</td>
    </tr>
  </tbody>
</table>

<h2>หลักการจัดวางกลุ่มเลขเสน่ห์ในเลข 7 หลักท้าย ให้ลงตัวและสมดุล</h2>
<p>เพื่อให้กลุ่มเลขเสน่ห์ช่วยส่งเสริมความรักได้อย่างมั่นคงและไม่ดึงดูดความสัมพันธ์ที่วุ่นวาย ควรพิจารณาการจัดวางภาพรวมของ <strong>เลข 7 หลักท้าย</strong> ดังนี้:</p>
<ul>
  <li><strong>ตำแหน่งต้นเบอร์ (หลักที่ 4–5):</strong> เหมาะสำหรับวางคู่เลขเปิดเสน่ห์แรกพบ เช่น <code>24</code>, <code>36</code> หรือ <code>46</code> เพื่อสร้างความประทับใจตั้งแต่เริ่มพูดคุย</li>
  <li><strong>ตำแหน่งกลางเบอร์ (หลักที่ 6–7):</strong> เหมาะสำหรับคู่เลขที่ช่วยสานสัมพันธ์และสร้างแรงดึงดูดต่อเนื่อง เช่น <code>23</code>, <code>42</code> หรือ <code>64</code></li>
  <li><strong>ตำแหน่งท้ายเบอร์ (หลักที่ 8–10):</strong> แนะนำให้ปิดท้ายด้วยคู่เลขที่เสริมสติและความมั่นคง เช่น <code>45</code>, <code>56</code> หรือ <code>65</code> เพื่อให้ได้ความรักที่จริงจังและมีเหตุผลรองรับ</li>
  <li><strong>คู่เลขที่ควรเลี่ยงหากอยากมูฟออนจากรักเดิมที่ช้ำใจ:</strong> ควรหลีกเลี่ยงคู่เลขที่มักกระตุ้นความผิดหวัง ความระแวง หรือความรักที่ไม่ชัดเจน เช่น <code>02/20</code>, <code>06/60</code>, <code>27/72</code> หรือ <code>67/76</code></li>
</ul>

<h2>คำถามที่พบบ่อยเกี่ยวกับกลุ่มเลขเสน่ห์ (FAQ)</h2>

<h3>สามารถใช้คู่เลขเสน่ห์หลายคู่ในเบอร์เดียวกันได้ไหม?</h3>
<p>สามารถร้อยเรียงร่วมกันได้ครับ เช่น <code>246</code> หรือ <code>364</code> เพื่อให้ได้ทั้งความอ่อนหวานและความสดใส แต่ควรมีคู่เลขแห่งสติอย่าง <code>45/54</code> หรือ <code>56/65</code> ประกบอยู่ด้วย เพื่อให้ความรักมีความมั่นคงและคัดกรองคนที่จริงใจเข้ามา</p>

<h3>คู่เลข 23 / 32 ใช้แล้วจะทำให้เจ้าชู้หรือไม่?</h3>
<p>คู่เลข 23 และ 32 ช่วยเสริมแรงดึงดูดและเสน่ห์ให้มีคนเข้ามาสนใจมากขึ้น หากวางคู่กับเลขที่มีสติและเหตุผล เช่น <code>5</code> จะช่วยให้ควบคุมเสน่ห์ได้ดี เลือกคบคนที่เหมาะสม และไม่เกิดปัญหาความสัมพันธ์ซ้อนครับ</p>

<h3>อยากเช็กว่าเบอร์ที่ใช้อยู่ตอนนี้มีเลขฉุดดวงความรักหรือไม่ ต้องทำอย่างไร?</h3>
<p>สามารถนำเบอร์โทรศัพท์ที่ใช้อยู่มาตรวจวิเคราะห์ความหมายรายคู่เลขได้ฟรีผ่านระบบวิเคราะห์เบอร์บนเว็บไซต์ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> เพื่อดูว่ามีคู่เลขใดที่อาจส่งผลต่อความสัมพันธ์หรือไม่ครับ</p>

<h2>เริ่มต้นปีใหม่ด้วยเบอร์มงคลเสริมเสน่ห์กับ Supernumber</h2>
<p>พร้อมทิ้งเรื่องราวเก่าๆ ไว้กับปีเก่า แล้วต้อนรับคนใหม่และความสัมพันธ์ดีๆ ในปีใหม่นี้แล้วหรือยังครับ สามารถเลือกชมเบอร์มงคลกลุ่มเลขเสน่ห์ <strong>23, 32, 24, 42, 36, 63, 46, 64</strong> หรือปรึกษาการคัดเลือกเบอร์ที่เหมาะกับตัวคุณได้ฟรีที่ <a href="https://www.supernumber.co.th">www.supernumber.co.th</a> ทีมงาน Supernumber ยินดีให้คำแนะนำอย่างใกล้ชิดครับ</p>

<ul>
  <li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
  <li><strong>โทรศัพท์:</strong> 096-323-2656, 096-323-2665</li>
  <li><strong>LINE Official:</strong> @supernumber</li>
</ul>
HTML;
    }
}
