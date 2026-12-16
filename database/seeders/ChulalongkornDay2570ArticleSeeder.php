<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ChulalongkornDay2570ArticleSeeder extends Seeder
{
    public const SLUG = 'chulalongkorn-day-2570';

    public const PUBLISH_DATE = '2027-10-23';

    public const PUBLISH_TIME = '08:00';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/chulalongkorn-day-2570/chulalongkorn-day-2570_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/chulalongkorn-day-2570/chulalongkorn-day-2570.png';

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
                $payload['is_line_broadcasted']
            );
            $existing->update($payload);
            $article = $existing->fresh();
        } else {
            $article = Article::query()->create($payload);
        }

        if (! Schema::hasTable('article_plans')) {
            return;
        }

        $plan = ArticlePlan::query()
            ->whereYear('publish_date', 2027)
            ->where(function ($query): void {
                $query->where('topic', 'like', '%ปิยมหาราช%')
                    ->orWhereDate('publish_date', self::PUBLISH_DATE);
            })
            ->orderByRaw('CASE WHEN publish_date = ? THEN 0 ELSE 1 END', [self::PUBLISH_DATE])
            ->first();

        if ($plan) {
            $plan->update([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => self::PUBLISH_TIME,
                'type' => 'วันสำคัญ',
                'topic' => 'วันปิยมหาราช',
                'article_id' => $article->id,
                'status' => ArticlePlan::STATUS_DONE,
            ]);
        } else {
            ArticlePlan::query()->create([
                'publish_date' => self::PUBLISH_DATE,
                'publish_time' => self::PUBLISH_TIME,
                'type' => 'วันสำคัญ',
                'topic' => 'วันปิยมหาราช',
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
            'title' => '23 ตุลาคม วันปิยมหาราช น้อมรำลึกในพระมหากรุณาธิคุณ รัชกาลที่ 5',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => '23 ตุลาคม วันปิยมหาราช วันคล้ายวันสวรรคตพระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5 ชวนร่วมวางพวงมาลาดอกไม้สักการะและถวายบังคม ณ พระบรมรูปทรงม้า พร้อมทำบุญตักบาตรอุทิศเป็นพระราชกุศลเพื่อน้อมรำลึกในพระมหากรุณาธิคุณ',
            'content' => self::articleHtml(),
            'card_sections' => null,
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'A 16:9 dignified royal memorial tribute cover in soft pastel lavender-rose gradient featuring the authentic portrait of King Chulalongkorn (Rama V) centered with a luminous halo, flanked by soft misted monochrome silhouettes of the Equestrian Statue on the left and Ananta Samakhom Throne Hall on the right, thin Minimal double hairline border, top centered [S] gold emblem, and crisp white Thai Kanit typography reading "23 ตุลาคม 2570 วันปิยมหาราช น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5", ultra-detailed, rich textures, no watermark, no extra text',
                'square_prompt' => 'A 1:1 dignified royal memorial tribute cover in soft pastel lavender-rose gradient featuring the authentic portrait of King Chulalongkorn (Rama V) centered with a luminous halo, flanked by soft misted monochrome silhouettes of the Equestrian Statue on the left and Ananta Samakhom Throne Hall on the right, thin Minimal double hairline border, top centered [S] gold emblem, and crisp white Thai Kanit typography reading "23 ตุลาคม 2570 วันปิยมหาราช น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5", ultra-detailed, rich textures, no watermark, no extra text',
            ],
            'meta_description' => '23 ตุลาคม วันปิยมหาราช วันคล้ายวันสวรรคต รัชกาลที่ 5 ชวนวางพวงมาลา ณ พระบรมรูปทรงม้า และทำบุญตักบาตรอุทิศเป็นพระราชกุศล น้อมรำลึกพระมหากรุณาธิคุณ',
            'keywords' => 'วันปิยมหาราช, 23 ตุลาคม วันปิยมหาราช, รัชกาลที่ 5, พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว, พระบรมรูปทรงม้า, วันปิยมหาราช 2570',
            'lsi_keywords' => 'วันคล้ายวันสวรรคต รัชกาลที่ 5, วางพวงมาลา พระบรมรูปทรงม้า, น้อมรำลึกในพระมหากรุณาธิคุณ, พระราชกรณียกิจ รัชกาลที่ 5, ทำบุญตักบาตร วันปิยมหาราช, ลานพระราชวังดุสิต',
            'recommended_numbers_heading' => null,
            'recommended_number_groups' => null,
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            // ยังไม่กำหนดวันเผยแพร่ (ตั้งเวลาภายหลัง); วันที่ในแผนเก็บที่ article_plans
            'published_at' => null,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>23 ตุลาคม วันปิยมหาราช</strong><br>
<strong>น้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้</strong></p>
<p>วันคล้ายวันสวรรคต พระบาทสมเด็จพระปรมินทรมหาจุฬาลงกรณ์ พระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5 แห่งพระบรมราชจักรีวงศ์</p>
<p>ด้วยสำนึกในพระมหากรุณาธิคุณอย่างหาที่สุดมิได้<br>
คณะผู้บริหาร และพนักงาน บริษัท ซุปเปอร์นัมเบอร์ จำกัด</p>
</blockquote>

<p>วันที่ <strong>23 ตุลาคม</strong> ของทุกปี เป็นวันสำคัญยิ่งของปวงชนชาวไทย คือ <strong>วันปิยมหาราช</strong> ซึ่งเป็นวันคล้ายวันสวรรคตของ <strong>พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5</strong> พระมหากษัตริย์ผู้ทรงเป็นที่รักยิ่งของพสกนิกรไทย ทรงอุทิศพระวรกายและพระปรีชาสามารถในการวางรากฐานความเจริญก้าวหน้าให้แก่ประเทศชาติในทุกด้าน จนประเทศไทยสามารถธำรงเอกราชและพัฒนาสู่ความทันสมัยอย่างมั่นคงสืบมาจนถึงปัจจุบัน</p>

<p>หากมีเวลาในวันสำคัญนี้ อย่าลืมไป<strong>วางพวงมาลาดอกไม้สักการะ และถวายบังคม ณ พระบรมรูปทรงม้า</strong> ลานพระราชวังดุสิต เพื่อเป็นการน้อมรำลึกถึงพระมหากรุณาธิคุณของพระองค์ พร้อมร่วมกัน<strong>ทำบุญตักบาตรอุทิศเป็นพระราชกุศลแด่พระองค์</strong> เพื่อความเป็นสิริมงคลและแสดงความกตัญญูกตเวทีต่อพระมหากษัตริย์ผู้ทรงเปี่ยมด้วยพระเมตตาครับ</p>

<h2>1. ความสำคัญและที่มาของวันปิยมหาราช</h2>
<p><strong>พระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว</strong> เสด็จพระราชสมภพเมื่อวันอังคารที่ 20 กันยายน พ.ศ. 2396 และเสด็จขึ้นครองราชย์เป็นพระมหากษัตริย์รัชกาลที่ 5 แห่งกรุงรัตนโกสินทร์ เมื่อ พ.ศ. 2411 ตลอดระยะเวลา 42 ปีแห่งการครองราชย์ พระองค์ทรงบำเพ็ญพระราชกรณียกิจอันเป็นคุณประโยชน์อย่างใหญ่หลวงแก่แผ่นดินและอาณาราษฎร</p>
<p>ครั้นเมื่อพระองค์เสด็จสวรรคตในวันที่ 23 ตุลาคม พ.ศ. 2453 ปวงชนชาวไทยต่างเศร้าโศกอาลัยอย่างสุดซึ้ง ด้วยความสำนึกในพระมหากรุณาธิคุณ พสกนิกรจึงพร้อมใจกันถวายพระราชสมัญญานามแด่พระองค์ว่า <strong>“พระปิยมหาราช”</strong> อันมีความหมายว่า <strong>“พระมหากษัตริย์ผู้ทรงเป็นที่รักยิ่งของปวงชน”</strong> และรัฐบาลได้ประกาศให้วันที่ 23 ตุลาคมของทุกปีเป็น <strong>วันปิยมหาราช</strong> เพื่อร่วมกันน้อมรำลึกถึงพระมหากรุณาธิคุณตราบจนทุกวันนี้</p>

<h2>2. พระราชกรณียกิจสำคัญที่วางรากฐานสู่ประเทศไทยยุคใหม่</h2>
<p>ตลอดรัชสมัยของพระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว พระองค์ทรงปฏิรูปบ้านเมืองอย่างรอบด้านด้วยพระวิสัยทัศน์อันกว้างไกล โดยมีพระราชกรณียกิจสำคัญที่ส่งผลดีต่อคนไทยทุกยุคสมัย อาทิ</p>
<ul>
<li><strong>การเลิกทาสและระบบไพร่:</strong> ทรงดำเนินการเลิกทาสอย่างค่อยเป็นค่อยไปด้วยสันติวิธีและพระเมตตา จนสำเร็จสมบูรณ์โดยปราศจากการเสียเลือดเนื้อ คืนอิสรภาพและศักดิ์ศรีความเป็นมนุษย์ให้แก่ประชาชนชาวไทย</li>
<li><strong>การปฏิรูประบบราชการและการปกครอง:</strong> ทรงจัดตั้งกระทรวงทบวงกรมตามแบบสากล วางรากฐานระบบศาลยุติธรรม การคลัง และการบริหารราชการแผ่นดินให้มีประสิทธิภาพ</li>
<li><strong>การพัฒนาสาธารณูปโภคและการคมนาคม:</strong> ทรงริเริ่มกิจการรถไฟสายแรกของไทย การไปรษณีย์ โทรเลข โทรศัพท์ การไฟฟ้า และการประปา เพื่อยกระดับคุณภาพชีวิตของราษฎร</li>
<li><strong>การส่งเสริมการศึกษาและการสาธารณสุข:</strong> ทรงจัดตั้งโรงเรียนสำหรับสามัญชน วางรากฐานระบบการศึกษาสมัยใหม่ และทรงจัดตั้งโรงพยาบาลศิริราชเพื่อดูแลรักษาผู้เจ็บป่วย</li>
<li><strong>การเจริญสัมพันธไมตรีกับนานาอารยประเทศ:</strong> ทรงเสด็จประพาสยุโรปและทรงดำเนินวิเทโศบายทางการทูตอย่างชาญฉลาด ช่วยธำรงไว้ซึ่งเอกราชและอธิปไตยของชาติไทย</li>
</ul>

<h2>3. แนวทางปฏิบัติเพื่อร่วมน้อมรำลึกในวันปิยมหาราช 23 ตุลาคม</h2>
<p>ในวันที่ 23 ตุลาคมของทุกปี ปวงชนชาวไทยสามารถร่วมแสดงความจงรักภักดีและน้อมรำลึกในพระมหากรุณาธิคุณได้อย่างเรียบง่ายและสมพระเกียรติ ดังนี้</p>
<ul>
<li><strong>วางพวงมาลาดอกไม้สักการะและถวายบังคม ณ พระบรมรูปทรงม้า:</strong> ร่วมเดินทางไปถวายสักการะ ณ ลานพระราชวังดุสิต กรุงเทพมหานคร หรือ ณ พระบรมราชานุสาวรีย์รัชกาลที่ 5 ประจำจังหวัดทั่วประเทศ โดยนิยมนำดอกกุหลาบสีชมพู ซึ่งเป็นสีประจำวันพระราชสมภพ (วันอังคาร) มาถวายสักการะ</li>
<li><strong>ทำบุญตักบาตรอุทิศเป็นพระราชกุศล:</strong> ร่วมทำบุญตักบาตรพระสงฆ์ในช่วงเช้า สวดมนต์ ปฏิบัติธรรม หรือเจริญจิตตภาวนา เพื่ออุทิศถวายเป็นพระราชกุศลแด่พระองค์</li>
<li><strong>บำเพ็ญสาธารณประโยชน์และทำความดี:</strong> สืบสานพระราชปณิธานแห่งความเมตตาและการช่วยเหลือสังคม เช่น การบริจาคโลหิต การช่วยเหลือกิจการสาธารณกุศล หรือการทำกิจกรรมจิตอาสาเพื่อส่วนรวม</li>
<li><strong>น้อมนำแนวพระราชดำริมาประยุกต์ใช้ในชีวิต:</strong> ศึกษาพระราชประวัติและพระราชกรณียกิจ เพื่อเป็นแรงบันดาลใจในการพัฒนาตนเองด้วยความเพียร ความเสียสละ และความรักสามัคคี</li>
</ul>

<h2>4. น้อมรำลึกในพระมหากรุณาธิคุณตราบนิรันดร์</h2>
<p>เนื่องในโอกาส <strong>วันปิยมหาราช 23 ตุลาคม 2570</strong> คณะผู้บริหารและพนักงาน <strong>บริษัท ซุปเปอร์นัมเบอร์ จำกัด</strong> ขอน้อมรำลึกในพระมหากรุณาธิคุณอันหาที่สุดมิได้ของพระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว รัชกาลที่ 5 และขอเชิญชวนทุกท่านร่วมกันทำบุญตักบาตรอุทิศเป็นพระราชกุศล รวมถึงแวะเวียนไปวางพวงมาลาดอกไม้สักการะและถวายบังคม ณ พระบรมรูปทรงม้า เพื่อแสดงความกตัญญูกตเวทีและสืบสานคุณงามความดีให้คงอยู่คู่แผ่นดินไทยสืบไป</p>
HTML;
    }
}
