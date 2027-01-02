<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class SongkranWashAwayBadNumbersArticleSeeder extends Seeder
{
    public const SLUG = 'songkran-wash-away-bad-numbers';

    public const COVER_LANDSCAPE_PATH = 'articles/2027/songkran-wash-away-bad-numbers/songkran-wash-away-bad-numbers_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2027/songkran-wash-away-bad-numbers/songkran-wash-away-bad-numbers.png';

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
            'title' => 'สงกรานต์นี้ มาสาดส่งคู่เลขเสียออกจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทย',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_STANDARD,
            'excerpt' => 'ใกล้จะวันสงกรานต์แล้ว แม้ไม่ได้หยุดหรือไม่ได้ไปสาดน้ำที่ไหน แต่เรามาสาดส่งคู่เลขเสียที่อยู่ในเบอร์ให้ออกไปจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทยกันครับ มาเช็คดูกันว่ามีเลขไม่ดีอยู่ในเบอร์คุณหรือไม่',
            'fb_post_message' => "ใกล้จะวันสงกรานต์แล้ว ปีนี้ไม่ได้หยุด ไม่ได้สาดน้ำที่ไหน... แต่เรามาสาดส่งคู่เลขเสียที่อยู่ในเบอร์ให้ออกไปจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทยกันครับ\n\nใครที่มีคู่เลขเหล่านี้ถ้าเปลี่ยนเบอร์ได้จะดีต่อชีวิตมากๆ มาเช็คดูกันครับว่ามีเลขไม่ดีอยู่ในเบอร์คุณหรือไม่?\n\n• คู่เลขเครียด 07 70 — คิดมาก อมทุกข์ เครียด อุปสรรคปัญหารุมเร้ามากมาย มีความกดดันในชีวิตสูง\n• คู่เลขเงินรั่ว 27 72 — ใช้เงินเกินตัว ถูกยืมเงินบ่อย ค่าใช้จ่ายสูง ได้มาก็ใช้หมด หนี้สินเยอะ เก็บเงินไม่เป็น\n• คู่เลขถูกเท 67 76 — ความรักมักไม่สมหวัง ทุ่มให้เท่าไหร่ก็ไม่ได้ผลตอบแทน มีอุปสรรคด้านความรัก พลัดพราก แยกจาก หรืออยู่ไกลห่าง\n\nอ่านรายละเอียดเพิ่มเติมได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "สงกรานต์นี้ มาสาดส่งคู่เลขเสียออกจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทย!\nเช็คด่วนในเบอร์คุณมีคู่เลขเครียด 07 70, คู่เลขเงินรั่ว 27 72 หรือคู่เลขถูกเท 67 76 หรือไม่\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "สงกรานต์นี้ มาสาดส่งคู่เลขเสียออกจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทยกันครับ\n\n• คู่เลขเครียด 07 70 — คิดมาก อมทุกข์ เครียด อุปสรรคปัญหารุมเร้า กดดันสูง\n• คู่เลขเงินรั่ว 27 72 — ใช้เงินเกินตัว ถูกยืมเงินบ่อย ค่าใช้จ่ายสูง หนี้สินเยอะ\n• คู่เลขถูกเท 67 76 — ความรักไม่สมหวัง พลัดพราก แยกจาก หรืออยู่ไกลห่าง\n\nเช็คเบอร์ที่ใช้อยู่ได้เลยที่ www.supernumber.co.th หรือปรึกษา LINE @supernumber\n\n#สงกรานต์ #ปีใหม่ไทย #สาดส่งคู่เลขเสีย #เช็คเบอร์มือถือ #เลขเสีย #Supernumber",
            'content' => self::articleHtml(),
            'cover_image_path' => self::COVER_SQUARE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury Thai Songkran festival editorial photography in deep midnight-navy, luminous crystal-aqua water droplets, and warm champagne-gold tones. Confined strictly to the lower 44% of the frame, an ornate antique gold Thai ceremonial water bowl (khan) sits on dark polished teak wood gently splashing gleaming translucent crystal-clear water arcs, floating white jasmine blossoms, and golden marigold petals catching warm candlelight bokeh and shimmering gold stardust. The entire upper 54% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal faint bokeh, leaving generous room for centered Thai typography overlay. Dramatic warm golden rim lighting, crisp water-splash motion frozen in mid-air, ultra-detailed metallic carvings and petal textures, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no watermark.',
                'square_prompt' => 'Luxury Thai Songkran festival editorial photography in deep midnight-navy, luminous crystal-aqua water droplets, and warm champagne-gold tones. Strictly confined to the lower 46% of the frame, an ornate antique gold Thai ceremonial water bowl (khan) rests on dark polished teak wood sending up delicate frozen crystal-clear water splashes, floating white jasmine blossoms, and golden marigold petals softly lit by warm champagne-gold rim lighting and faint bokeh stardust. The entire upper 52% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space for centered Thai typography overlay. Rich metallic engraving, water refraction, and floral textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no watermark.',
            ],
            'meta_description' => 'ใกล้จะวันสงกรานต์แล้ว ชวนมาสาดส่งคู่เลขเสียที่อยู่ในเบอร์ให้ออกไปจากชีวิต เช็คเลยว่าเบอร์ของคุณมีคู่เลขเครียด 07 70 คู่เลขเงินรั่ว 27 72 หรือคู่เลขถูกเท 67 76 หรือไม่',
            'keywords' => 'วันสงกรานต์, ปีใหม่ไทย, สาดส่งคู่เลขเสีย, คู่เลขเสีย, 07 70, 27 72, 67 76, เช็คเบอร์มือถือ, Supernumber',
            'lsi_keywords' => 'คู่เลขเครียด 07 70, คู่เลขเงินรั่ว 27 72, คู่เลขถูกเท 67 76, เปลี่ยนเบอร์รับปีใหม่ไทย, ตรวจเช็คเลขไม่ดีในเบอร์โทรศัพท์, เลขเสียที่ควรเลี่ยง',
            'recommended_numbers_heading' => null,
            'recommended_number_groups' => null,
            'author_user_id' => $authorId,
            'is_published' => false,
            'is_auto_post' => false,
            'is_auto_line_broadcast' => false,
            'is_auto_ig_post' => false,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => null,
            'notified_at' => null,
        ];
    }

    public static function articleHtml(): string
    {
        return <<<'HTML'
<blockquote>
<p><strong>ใกล้จะวันสงกรานต์แล้ว</strong> ปีนี้ไม่ได้หยุด ไม่ได้สาดน้ำที่ไหน... แต่เรามาสาดส่งคู่เลขเสียที่อยู่ในเบอร์ให้ออกไปจากชีวิต เปิดรับสิ่งดีๆ รับปีใหม่ไทยกันครับ ใครที่มีคู่เลขเหล่านี้ถ้าเปลี่ยนเบอร์ได้จะดีต่อชีวิตมากๆ มาเช็คดูกันครับว่ามีเลขไม่ดีอยู่ในเบอร์คุณหรือไม่?</p>
</blockquote>

<p>เทศกาลสงกรานต์หรือปีใหม่ไทยถือเป็นช่วงเวลาแห่งการชำระล้างสิ่งเก่าที่ไม่เป็นมงคล และเริ่มต้นชีวิตใหม่ด้วยความสดใส เช่นเดียวกับตัวเลขในเบอร์โทรศัพท์ที่เราใช้งานอยู่ทุกวัน หากมี <strong>คู่เลขเสีย</strong> แฝงอยู่ในตำแหน่งสำคัญ ก็อาจคอยฉุดรั้งพลังใจ การเงิน หรือความรักโดยที่เราไม่รู้ตัว ลองเช็ค 3 คู่เลขที่ควรระวังและสาดส่งออกไปจากชีวิตกันครับ</p>

<h2>1. คู่เลขเครียด 07 70</h2>
<p>ใครที่มีคู่เลข <strong>07 70</strong> อยู่ในเบอร์ ส่วนใหญ่จะเป็นคนคิดมาก อมทุกข์ เครียด อุปสรรคปัญหารุมเร้ามากมาย มีความกดดันในชีวิตสูง ทำให้ใจไม่ค่อยเบาสบาย แม้เรื่องเล็กน้อยก็อาจเก็บมาคิดวนซ้ำจนเหนื่อยทั้งกายและใจได้ครับ</p>

<h2>2. คู่เลขเงินรั่ว 27 72</h2>
<p>คู่เลข <strong>27 72</strong> มักจะใช้เงินเกินตัว ถูกยืมเงินบ่อย และค่าใช้จ่ายสูง ได้มาก็ใช้หมด หนี้สินเยอะ เก็บเงินไม่เป็น ทำให้หามาได้มากเท่าไหร่ก็ยังมีเรื่องให้ต้องควักจ่ายออกไปอยู่เสมอ จนสร้างความหนักใจในระยะยาว</p>

<h2>3. คู่เลขถูกเท 67 76</h2>
<p>สำหรับคนที่เบอร์มีคู่เลข <strong>67 76</strong> ความรักมักไม่สมหวัง ทุ่มให้เท่าไหร่ก็ไม่ได้ผลตอบแทน มีอุปสรรคด้านความรัก พลัดพราก แยกจาก หรืออยู่ไกลห่าง ทำให้ความสัมพันธ์ต้องเผชิญบททดสอบและความน้อยใจอยู่บ่อยครั้ง</p>

<h2>ตารางสรุป 3 คู่เลขเสียที่ควรสาดส่งรับปีใหม่ไทย</h2>
<table>
<thead>
<tr>
<th>กลุ่มคู่เลขเสีย</th>
<th>คู่เลข</th>
<th>ผลกระทบที่มักพบ</th>
</tr>
</thead>
<tbody>
<tr>
<td><strong>คู่เลขเครียด</strong></td>
<td><strong>07 70</strong></td>
<td>คิดมาก อมทุกข์ เครียด อุปสรรคปัญหารุมเร้า มีความกดดันในชีวิตสูง</td>
</tr>
<tr>
<td><strong>คู่เลขเงินรั่ว</strong></td>
<td><strong>27 72</strong></td>
<td>ใช้เงินเกินตัว ถูกยืมเงินบ่อย ค่าใช้จ่ายสูง ได้มาใช้หมด หนี้สินเยอะ เก็บเงินไม่เป็น</td>
</tr>
<tr>
<td><strong>คู่เลขถูกเท</strong></td>
<td><strong>67 76</strong></td>
<td>ความรักไม่สมหวัง ทุ่มให้ไม่ได้ผลตอบแทน มีอุปสรรค พลัดพราก แยกจาก อยู่ไกลห่าง</td>
</tr>
</tbody>
</table>

<h2>บทสรุป: เริ่มต้นปีใหม่ไทยด้วยพลังใจที่เบาสบาย</h2>
<p>สงกรานต์นี้หากไม่ได้เดินทางไปสาดน้ำที่ไหน ลองใช้เวลาว่างหยิบเบอร์ที่ใช้อยู่ขึ้นมาตรวจเช็คกันสักนิดครับ หากพบคู่เลขเหล่านี้อยู่ในเบอร์ และมีโอกาสปรับเปลี่ยนได้ ก็ถือเป็นจังหวะดีในการสาดส่งพลังเก่าออกไป และเปิดรับสิ่งดีๆ เข้ามาสู่ชีวิตในวันปีใหม่ไทยนี้</p>
<p>สามารถตรวจเช็คและวิเคราะห์เบอร์ที่ใช้อยู่ได้ด้วยตัวเองที่ <strong>www.supernumber.co.th</strong> หรือสอบถามทีมงานได้ที่ LINE <strong>@supernumber</strong> ครับ</p>
HTML;
    }
}
