<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class AnalyzeNumberAccurate2570ArticleSeeder extends Seeder
{
    public const SLUG = 'analyze-phone-number-accurate-supernumber-2570';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/analyze-phone-number-accurate-supernumber-2570/analyze-phone-number-accurate-supernumber-2570_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/analyze-phone-number-accurate-supernumber-2570/analyze-phone-number-accurate-supernumber-2570.png';

    public function run(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $author = User::query()->whereIn('role', ['manager', 'admin'])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);

        if (! Schema::hasColumn('articles', 'author_user_id')) {
            unset($payload['author_user_id']);
        }
        if (! Schema::hasColumn('articles', 'layout_type')) {
            unset($payload['layout_type']);
        }
        if (! Schema::hasColumn('articles', 'recommended_numbers_heading')) {
            unset($payload['recommended_numbers_heading']);
        }
        if (! Schema::hasColumn('articles', 'recommended_number_groups')) {
            unset($payload['recommended_number_groups']);
        }

        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            unset(
                $payload['layout_type'],
                $payload['is_published'],
                $payload['is_auto_post'],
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
            'title' => 'วิเคราะห์เลย แม่นชัวร์! เช็กความหมายเบอร์โทรศัพท์ฟรี เปรียบเทียบละเอียดที่ Supernumber',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'วิเคราะห์เลย แม่นชัวร์! Supernumber ให้คุณมากกว่าเบอร์มงคล สามารถวิเคราะห์ตัวเลขเบอร์โทรศัพท์ของคุณเบื้องต้น พร้อมเปรียบเทียบอย่างละเอียด ตามหลักศาสตร์พลังของตัวเลข โดยผู้เชี่ยวชาญด้านพลังตัวเลข',
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Modern luxury dark espresso studio desk photography in 16:9 aspect ratio, latest sleek MacBook Pro with notch and latest titanium iPhone 16 Pro with Dynamic Island resting on a dark matte desk, both screens clearly displaying the latest Supernumber.co.th website interface, warm golden rim lighting and soft studio bokeh, clean dark negative space on the left for typography, ultra-detailed, rich textures, no text, no watermark',
                'square_prompt' => 'Modern luxury dark espresso studio desk photography in 1:1 square aspect ratio, latest sleek MacBook Pro with notch and latest titanium iPhone 16 Pro with Dynamic Island resting on a dark matte desk, both screens clearly displaying the latest Supernumber.co.th website interface, warm golden ambient lighting and soft studio bokeh, clean dark negative space in the upper third for typography, ultra-detailed, rich textures, no text, no watermark',
            ],
            'meta_description' => 'วิเคราะห์เลย แม่นชัวร์! วิเคราะห์เบอร์โทรศัพท์เบื้องต้นฟรี เปรียบเทียบละเอียดตามหลักศาสตร์พลังตัวเลข โดยผู้เชี่ยวชาญ Supernumber ปรึกษา LINE @supernumber',
            'keywords' => 'วิเคราะห์เบอร์โทรศัพท์, วิเคราะห์เบอร์มงคล, วิเคราะห์เลย แม่นชัวร์, ศาสตร์พลังตัวเลข, supernumber',
            'lsi_keywords' => 'ทำนายเบอร์มือถือฟรี, เช็กเบอร์โทรศัพท์แม่นๆ, เปรียบเทียบเบอร์มงคล, วิเคราะห์เลข 7 หลักท้าย, เลือกเบอร์ให้เหมาะกับคุณ, คู่เลขมงคล, พลังตัวเลข, เปลี่ยนเบอร์เปลี่ยนชีวิต, ปรึกษาเบอร์มงคล @supernumber, www.supernumber.co.th',
            'recommended_numbers_heading' => 'เบอร์มงคลโครงสร้างดีพร้อมจอง แนะนำจาก Supernumber',
            'recommended_number_groups' => [
                [
                    'title' => 'คู่เลข 45, 54 — สติปัญญาดี คำพูดน่าเชื่อถือ ผู้ใหญ่เมตตา',
                    'numbers' => ['45', '54'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 56, 65 — คู่ทรัพย์คู่ปัญญา การเงินคล่องตัว ชีวิตราบรื่น',
                    'numbers' => ['56', '65'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 36, 63 — เสน่ห์เมตตา การงานโดดเด่น มีคนสนับสนุน',
                    'numbers' => ['36', '63'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
                [
                    'title' => 'คู่เลข 24, 42 — เจรจาเป็นเลิศ มนุษยสัมพันธ์ดี ค้าขายคล่อง',
                    'numbers' => ['24', '42'],
                    'excluded_numbers' => ['0', '7', '13', '31', '38', '83'],
                ],
            ],
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => null,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>วิเคราะห์เลย แม่นชัวร์!</strong></p>
<p><strong>Supernumber</strong> ให้คุณมากกว่าเบอร์มงคล สามารถวิเคราะห์ตัวเลขเบอร์โทรศัพท์ของคุณเบื้องต้น พร้อมเปรียบเทียบอย่างละเอียด ตามหลักศาสตร์พลังของตัวเลข โดยผู้เชี่ยวชาญด้านพลังตัวเลข ที่อัดแน่นข้อมูลมาให้คุณสัมผัสแบบแม่นยำ รอช้าอยู่ทำไม คลิกวิเคราะห์กันเลย หรือปรึกษาเรื่องเบอร์ที่ไลน์ <strong>@supernumber</strong> ครับ</p>
</blockquote>

<p>หลายคนอาจเคยสงสัยว่าเบอร์โทรศัพท์มือถือที่ใช้งานอยู่ทุกวันนี้ ส่งผลต่อการงาน การเงิน ความรัก และสุขภาพอย่างไรบ้าง หรือเวลาจะเลือกเบอร์ใหม่สักเบอร์ควรดูเฉพาะผลรวมหรือต้องดูลึกถึงตำแหน่งคู่เลข <strong>7 หลักท้าย</strong> ระบบวิเคราะห์เบอร์ของ <a href="https://www.supernumber.co.th"><strong>www.supernumber.co.th</strong></a> จึงถูกพัฒนาขึ้นเพื่อช่วยให้คุณตรวจสอบเบอร์ปัจจุบันและเปรียบเทียบเบอร์ที่สนใจได้อย่างเป็นระบบ ชัดเจน และเข้าใจง่ายในไม่กี่วินาที รองรับการใช้งานทั้งบนคอมพิวเตอร์และสมาร์ตโฟนทุกเครื่อง</p>

<h2>1. จุดเด่นของระบบวิเคราะห์เบอร์โทรศัพท์ที่ Supernumber</h2>

<p>การวิเคราะห์เบอร์โทรศัพท์ที่แม่นยำไม่ได้ดูเพียงแค่ตัวเลขตัวเดียวหรือผลรวมอย่างเดียว แต่ต้องอาศัยการถอดรหัสคู่เลขทั้ง <strong>6 คู่หลักใน 7 หลักท้าย</strong> (ไม่นับ 3 หลักหน้าของเครือข่าย) ร่วมกับจังหวะการร้อยเรียงพลังงาน ซึ่งระบบของ Supernumber ออกแบบให้ครอบคลุมมิติสำคัญดังนี้</p>

<ul>
<li><strong>วิเคราะห์เบอร์เบื้องต้นได้ทันทีแบบฟรีๆ:</strong> เพียงกรอกเบอร์โทรศัพท์ 10 หลัก ระบบจะประมวลผลความหมายคู่เลขและภาพรวมจุดเด่น-จุดควรระวังออกมาให้เห็นทันที</li>
<li><strong>เปรียบเทียบพลังงานอย่างละเอียดตามศาสตร์พลังตัวเลข:</strong> แสดงให้เห็นความสมดุลในด้านต่างๆ ทั้งการงาน การเงิน เสน่ห์ความรัก สติปัญญา และความมั่นคง ช่วยให้เปรียบเทียบก่อนตัดสินใจเปลี่ยนเบอร์ได้ง่ายขึ้น</li>
<li><strong>ข้อมูลกลั่นกรองโดยผู้เชี่ยวชาญด้านพลังตัวเลข:</strong> คำทำนายและคำแนะนำทุกคู่เลขเรียบเรียงจากประสบการณ์จริงของการวางโครงสร้างเบอร์มงคล เพื่อให้ได้ข้อมูลที่ตรงจุดและนำไปใช้ได้จริง</li>
<li><strong>ระบบแนะนำเบอร์ที่เหมาะกับคุณเฉพาะบุคคล:</strong> นอกจากเช็กเบอร์เดิมแล้ว ยังสามารถกรอกข้อมูลอาชีพ เป้าหมาย และความต้องการที่หน้า <a href="https://www.supernumber.co.th/estimate">เลือกเบอร์ให้เหมาะกับคุณ</a> เพื่อรับคำแนะนำที่คัดกรองมาเฉพาะตัวคุณ</li>
</ul>

<h2>2. เปรียบเทียบบริการวิเคราะห์เบอร์ด้วยตัวเอง กับการปรึกษาผู้เชี่ยวชาญ</h2>

<table>
<thead>
<tr>
<th scope="col">รูปแบบการวิเคราะห์</th>
<th scope="col">เหมาะสำหรับใคร</th>
<th scope="col">สิ่งที่คุณจะได้รับ</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>วิเคราะห์เบอร์เบื้องต้นบนเว็บไซต์</strong></td>
<td>ผู้ที่ต้องการเช็กเบอร์ปัจจุบันอย่างรวดเร็ว หรือเทียบเบอร์ 2–3 เบอร์ที่เล็งไว้</td>
<td>ผลวิเคราะห์คู่เลข 7 หลักท้าย ภาพรวมพลังงาน จุดแข็ง-จุดอ่อน และคะแนนความสมดุลทันทีตลอด 24 ชั่วโมง</td>
</tr>
<tr>
<td><strong>เลือกเบอร์ให้เหมาะกับคุณ (/estimate)</strong></td>
<td>ผู้ที่กำลังมองหาเบอร์ใหม่ให้ตรงสายงาน การเงิน และเป้าหมายชีวิต</td>
<td>ผลคัดกรองโครงสร้างเบอร์และกลุ่มคู่เลขที่สอดคล้องกับอาชีพและดวงชะตาเฉพาะบุคคล</td>
</tr>
<tr>
<td><strong>ปรึกษาผู้เชี่ยวชาญทาง LINE Official</strong></td>
<td>ผู้ที่ต้องการวางเบอร์แบบเจาะลึก หรืออยากให้ช่วยคัดเบอร์ตามงบประมาณและเครือข่าย</td>
<td>คำแนะนำแบบตัวต่อตัวจากทีมผู้เชี่ยวชาญ พร้อมช่วยคัดเลือกเบอร์ที่ตรงใจที่สุด</td>
</tr>
</tbody>
</table>

<h2>3. วิธีใช้งานระบบวิเคราะห์เบอร์บน www.supernumber.co.th ใน 3 ขั้นตอน</h2>

<h3>ขั้นตอนที่ 1: เตรียมเบอร์โทรศัพท์ที่ต้องการตรวจสอบ</h3>
<p>เลือกเบอร์ที่คุณใช้อยู่เป็นประจำ (เน้นเบอร์หลักที่ใช้ติดต่อเรื่องงาน การเงิน และคนรอบตัว) หรือเตรียมเบอร์ใหม่ที่คุณกำลังพิจารณาจะซื้อ</p>

<h3>ขั้นตอนที่ 2: กรอกเบอร์ 10 หลักที่หน้าแรกแล้วกด “วิเคราะห์”</h3>
<p>เข้าเว็บไซต์ <a href="https://www.supernumber.co.th"><strong>www.supernumber.co.th</strong></a> พิมพ์เบอร์มือถือ 10 หลักลงในช่องวิเคราะห์เบอร์ แล้วกดปุ่ม <strong>วิเคราะห์</strong> ระบบจะสรุปความหมายของทุกคู่เลขใน 7 หลักท้ายให้อ่านอย่างเป็นลำดับ</p>

<h3>ขั้นตอนที่ 3: เปรียบเทียบผลลัพธ์และวางแผนปรับสมดุล</h3>
<p>พิจารณาว่าเบอร์ปัจจุบันมีคู่เลขที่ส่งเสริมเป้าหมายชีวิตของคุณมากน้อยเพียงใด หากพบคู่เลขที่ขัดแย้งกับสายงานหรือสร้างความเหน็ดเหนื่อยสะสม สามารถกดดูเบอร์มงคลที่จัดโครงสร้างใหม่เรียบร้อยแล้ว หรือทักแชทปรึกษาทีมงานได้ทันที</p>

<h2>4. ศาสตร์พลังตัวเลขดูอะไรบ้าง เพื่อให้วิเคราะห์ได้แม่นยำจริง</h2>

<p>หัวใจสำคัญของการวิเคราะห์เบอร์มือถือตามหลักศาสตร์พลังตัวเลข อยู่ที่ความสัมพันธ์ของตัวเลขในตำแหน่งสำคัญ 3 ส่วนหลัก</p>

<ul>
<li><strong>โครงสร้างคู่เลข 7 หลักท้าย (ตำแหน่ง 4–10):</strong> เป็นส่วนที่ส่งอิทธิพลต่อบุคลิกภาพ ความคิด การตัดสินใจ และผลลัพธ์ในชีวิตประจำวันมากที่สุด โดยคู่เลขช่วงกลางจะสะท้อนวิธีการทำงานและนิสัยใจคอ ส่วนคู่เลขท้ายสุดจะสะท้อนบทสรุป การเก็บทรัพย์ และความมั่นคง</li>
<li><strong>ความสอดคล้องกับอาชีพและเป้าหมาย:</strong> ตัวเลขที่ดีสำหรับอาชีพหนึ่งอาจไม่ตอบโจทย์อีกอาชีพหนึ่ง เช่น งานค้าขายและเจรจาเหมาะกับกลุ่มเลขเสน่ห์และการสื่อสารอย่าง <strong>24/42, 36/63, 46/64</strong> ส่วนงานบริหาร ที่ปรึกษา หรือวิชาการเหมาะกับกลุ่มเลขสติปัญญาและบารมีอย่าง <strong>15/51, 45/54, 59/95</strong></li>
<li><strong>การหลีกเลี่ยงคู่เลขเสียและเลขขัดแย้ง:</strong> แม้บางเบอร์จะมีคู่เลขเด่นอยู่บ้าง แต่หากมีคู่เลขเสียแทรกอยู่ใน 7 หลักท้าย เช่น <strong>13/31, 37/73, 38/83</strong> หรือตำแหน่งเลข <strong>0</strong> และ <strong>7</strong> ที่ไม่เหมาะสม ก็อาจลดทอนพลังดีโดยรวมลงได้</li>
</ul>

<h2>5. คำถามที่พบบ่อยเกี่ยวกับการวิเคราะห์เบอร์ที่ Supernumber</h2>

<h3>วิเคราะห์เบอร์โทรศัพท์บนเว็บไซต์ Supernumber มีค่าใช้จ่ายหรือไม่?</h3>
<p>สามารถใช้งานระบบวิเคราะห์เบอร์เบื้องต้นได้<strong>ฟรี ไม่มีค่าใช้จ่าย</strong> และใช้งานได้ทันทีผ่านทั้งมือถือและคอมพิวเตอร์ตลอด 24 ชั่วโมง</p>

<h3>หากวิเคราะห์แล้วพบเลขเสียในเบอร์เดิม จำเป็นต้องเปลี่ยนทันทีหรือไม่?</h3>
<p>ไม่จำเป็นต้องรีบร้อนเปลี่ยนทันที หากยังมีธุรกรรมสำคัญผูกกับเบอร์เดิมอยู่ แนะนำให้ค่อยๆ วางแผนเปลี่ยนไปใช้เบอร์ใหม่ที่โครงสร้างดีควบคู่กัน หรือปรึกษาทีมงานเพื่อวางจังหวะการเปลี่ยนเบอร์ให้ราบรื่นที่สุด</p>

<h3>สามารถให้ผู้เชี่ยวชาญช่วยเทียบเบอร์ที่เล็งไว้หลายๆ เบอร์ได้ไหม?</h3>
<p>ได้ครับ คุณสามารถส่งเบอร์ที่กำลังตัดสินใจเข้ามาปรึกษาทีมงานทาง LINE Official เพื่อช่วยเปรียบเทียบความเหมาะสมกับอาชีพและเป้าหมายชีวิตของคุณได้โดยตรง</p>

<h2>เปลี่ยนเบอร์เปลี่ยนชีวิตกับ Supernumber</h2>

<p>อย่ารอให้โอกาสดีๆ ผ่านไป ลองเช็กเบอร์ที่คุณใช้อยู่ตอนนี้ด้วยตัวคุณเอง หรือเลือกชมเบอร์มงคลที่คัดสรรมาให้ครบทุกด้าน พร้อมคำแนะนำจากผู้เชี่ยวชาญที่พร้อมดูแลคุณทุกขั้นตอน</p>

<ul>
<li><strong>เว็บไซต์:</strong> <a href="https://www.supernumber.co.th">www.supernumber.co.th</a></li>
<li><strong>Tel :</strong> 0963232656, 0963232665</li>
<li><strong>Line :</strong> @supernumber (มี @ ด้วยนะครับ)</li>
</ul>

<p>#supernumber #เบอร์มงคล #วิเคราะห์เลย #แม่นชัวร์</p>
HTML;
    }
}
