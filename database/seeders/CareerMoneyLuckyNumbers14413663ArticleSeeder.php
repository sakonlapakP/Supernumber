<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class CareerMoneyLuckyNumbers14413663ArticleSeeder extends Seeder
{
    public const SLUG = 'career-money-lucky-numbers-14-41-36-63';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/career-money-lucky-numbers-14-41-36-63/career-money-lucky-numbers-14-41-36-63_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/career-money-lucky-numbers-14-41-36-63/career-money-lucky-numbers-14-41-36-63.png';

    public const CARD_14_41_PATH = 'articles/2026/career-money-lucky-numbers-14-41-36-63/card_14_41.png';

    public const CARD_36_63_PATH = 'articles/2026/career-money-lucky-numbers-14-41-36-63/card_36_63.png';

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
            'card_sections',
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
     * @return array<int, array<string, mixed>>
     */
    public static function cardSections(): array
    {
        return [
            [
                'id' => 'pair-14-41',
                'pair_badge' => '14 41',
                'title' => '14 41 การงานรุ่ง เข้าถึงผู้หลักผู้ใหญ่และเจ้านายได้ดี',
                'tagline' => 'คำพูดมีหลักการ น่าเชื่อถือ พรีเซนต์งานมั่นใจ การงานราบรื่น',
                'summary' => 'คู่เลข 14 และ 41 มีผลช่วยให้เข้าถึงผู้หลักผู้ใหญ่หรือเจ้านายได้ดีเยี่ยม คำพูดมีหลักการ มีเหตุผล และน่าเชื่อถือ ส่งผลให้การงานเดินหน้าอย่างราบรื่น ใครที่ยังพรีเซนต์งานต่อหน้าผู้ใหญ่หรือเจ้านายไม่เก่ง ลองใช้คู่เลขนี้เสริมเรื่องการงานดูสิครับ',
                'highlights' => [
                    'เข้าถึงผู้หลักผู้ใหญ่และเจ้านายได้ดี มีผู้ใหญ่คอยเมตตาสนับสนุน',
                    'คำพูดมีหลักการ น่าเชื่อถือ เสริมความมั่นใจเวลาพรีเซนต์งานสำคัญ',
                    'การงานดีราบรื่น เปิดโอกาสสู่การเลื่อนขั้น เลื่อนตำแหน่ง และการเติบโตในสายอาชีพ',
                ],
                'suitable_for' => 'หนุ่มสาววัยทำงาน พนักงานออฟฟิศ ผู้ที่ต้องพรีเซนต์งานต่อหน้าผู้ใหญ่หรือเจ้านาย และคนที่อยากเติบโตหรือเลื่อนตำแหน่ง',
                'image_path' => self::CARD_14_41_PATH,
                'numbers' => ['14', '41'],
                'excluded_numbers' => ['0', '7'],
            ],
            [
                'id' => 'pair-36-63',
                'pair_badge' => '36 63',
                'title' => '36 63 การเงินแรง ให้ทั้งเงิน ให้ทั้งโชค ต่อยอดธุรกิจได้ทุกด้าน',
                'tagline' => 'เงินราบรื่นจากการงาน หนุนการสร้างธุรกิจ มีเงินติดกระเป๋าตลอด',
                'summary' => 'คู่เลข 36 และ 63 ให้ทั้งเงินและโชค ยิ่งเป็นเรื่องโชคลาภและเรื่องเงินๆ ทองๆ คู่เลขนี้ส่งผลดีเป็นพิเศษ ช่วยให้การเงินราบรื่นจากการงาน ส่งเสริมการสร้างธุรกิจทุกด้านได้เป็นอย่างดี และมีเงินติดกระเป๋าตลอด นับว่าดีใช่เล่นนะครับคู่เลขนี้',
                'highlights' => [
                    'เสริมทั้งเงินและโชคลาภ ดึงดูดโอกาสเรื่องเงินๆ ทองๆ เข้ามาไม่ขาด',
                    'การเงินคล่องตัว ราบรื่นจากการงานประจำและรายได้เสริม',
                    'ส่งเสริมการสร้างและขยายธุรกิจทุกด้าน ให้มีเงินติดกระเป๋าตลอดเวลา',
                ],
                'suitable_for' => 'วัยทำงานที่อยากเสริมการเงินและโชคลาภ เจ้าของธุรกิจ ผู้ที่กำลังเริ่มกิจการ และคนที่ต้องการมีเงินหมุนเวียนติดกระเป๋าตลอด',
                'image_path' => self::CARD_36_63_PATH,
                'numbers' => ['36', '63'],
                'excluded_numbers' => ['0', '7'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        $excerpt = 'จะหนุ่มสาววัยทำงานหรือใครที่ทำงานมานานแล้ว ก็ล้วนอยากเติบโตทั้งด้านการงาน การเงิน และการเลื่อนตำแหน่ง ปีใหม่นี้ลองมารู้จักคู่เลขมงคลตัวช่วยชีวิตที่เด่นเรื่องงานและเงินอย่าง 14 41 และ 36 63 พร้อมข้อคิดดีๆ เพื่อให้สำเร็จยิ่งขึ้นควบคู่กับความหมั่นเพียรครับ';
        $sections = self::cardSections();

        $content = Article::buildFallbackContentFromCardSections($sections, $excerpt)
            . "\n<h2>บทสรุป: เสริมพลังมงคลควบคู่ความหมั่นเพียร</h2>"
            . "\n<p>สุดท้ายแล้ว คู่เลขมงคลนั้นเป็นตัวช่วยเสริมมงคลให้ชีวิตดีขึ้น แต่จะดีที่สุดก็เมื่อเราเปลี่ยนการใช้ชีวิต ให้มีความหมั่นเพียรในหน้าที่การงาน และตั้งใจลงมือทำให้เต็มที่ควบคู่ไปด้วยนะครับ</p>";

        return [
            'title' => 'การงานรุ่ง การเงินแรง เสริมความก้าวหน้ารับปีใหม่ด้วยคู่เลขมงคล',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => $excerpt,
            'content' => $content,
            'card_sections' => $sections,
            'cover_image_path' => self::COVER_LANDSCAPE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'cover_image_square_path' => self::COVER_SQUARE_PATH,
            'image_guidelines' => [
                'frame_style' => 'minimal',
                'landscape_prompt' => 'Luxury editorial photography with a deep midnight-navy and warm champagne-gold palette depicting career growth and financial success. Positioned strictly in the lower half near the bottom-center-right, a refined young Thai executive in a tailored dark navy suit stands gracefully from the waist up with head well below the vertical midpoint, looking slightly upward with quiet confidence toward warm golden city bokeh lights along the lower skyline. Delicate geometric constellation lines and rising champagne-gold light dust shimmer softly near the bottom corners. The entire upper 45% of the frame is clean, dark, uncluttered midnight-navy atmospheric headroom with subtle soft bokeh only, providing generous negative space for text overlay. Warm golden rim lighting, rich fabric and glass textures, ultra-detailed, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no watermark.',
                'square_prompt' => 'Luxury editorial portrait background photography in a deep midnight-navy and warm champagne-gold palette representing career promotion and financial abundance. In the lower 45% of the frame, a poised confident young Thai business professional in a sharp dark navy blazer stands slightly off-center with head comfortably below the horizontal midpoint, illuminated by warm amber rim light against softly glowing golden skyscrapers and delicate rising light particles at the bottom edge. The upper 50% of the frame is a smooth, deep midnight-navy sky with minimal soft out-of-focus bokeh, completely clean and uncluttered as negative space for typography. Rich tailored wool textures, cinematic lighting, ultra-detailed, shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no watermark.',
                'card_14_41_prompt' => 'Luxury corporate editorial photography in deep slate-navy, dark walnut, and warm bronze-gold tones evoking persuasive communication, leadership respect, and smooth career advancement. Strictly confined to the lower 42% of the frame, a poised Asian young professional sits calmly at a polished dark walnut meeting table having a warm, encouraging conversation with a distinguished senior executive who listens attentively and nods, framed from the back-side angle with soft amber desk-lamp glow and distant blurred city lights low behind them. The entire upper 55% of the frame is clean, dark moody architectural navy-charcoal negative space with soft subtle light gradation and zero faces or distracting objects, leaving ample room for centered typography overlay. Rich wood grain, tailored suit textures, cinematic warm rim light, ultra-detailed, 1:1 square aspect ratio, no text, no letters, no numbers, no watermark.',
                'card_36_63_prompt' => 'Luxury editorial still-life photography in deep midnight-navy, dark obsidian, and warm champagne-gold tones symbolizing thriving business, effortless wealth flow, and financial fortune. Arranged strictly across the lower 40% of the frame on a dark polished black marble desk are gleaming sculptural gold bullion bars, scattered warm gold coins, a sleek matte-black and gold fountain pen, and a finely stitched dark leather portfolio illuminated by soft glowing amber light streaks and delicate golden bokeh particles drifting low along the horizon. The entire upper 55% of the frame is a smooth, deep midnight-navy and charcoal-gold atmospheric gradient with sparse subtle bokeh and completely clear negative space for centered text overlay. Ultra-detailed metallic reflections, rich leather and marble textures, dramatic warm studio rim lighting, 1:1 square aspect ratio, no text, no letters, no numbers, no currency symbols, no watermark.',
            ],
            'fb_post_message' => "การงานรุ่ง การเงินแรง เสริมความก้าวหน้ารับปีใหม่ด้วยคู่เลขมงคล\n\nจะหนุ่มสาววัยทำงานหรือใครที่ทำงานมานานแล้ว ก็ล้วนอยากเติบโตทั้งด้านการงาน การเงิน และการเลื่อนตำแหน่ง ปีใหม่นี้ลองดู 2 คู่เลขมงคลที่ช่วยเสริมพลังชีวิตด้านงานและเงินครับ\n\n• 14 41 — เข้าถึงผู้หลักผู้ใหญ่และเจ้านายได้ดี คำพูดมีหลักการ น่าเชื่อถือ พรีเซนต์งานราบรื่น\n• 36 63 — ให้ทั้งเงิน ให้ทั้งโชค การเงินราบรื่นจากการงาน หนุนสร้างธุรกิจทุกด้าน มีเงินติดกระเป๋าตลอด\n\nสุดท้ายแล้ว คู่เลขเป็นตัวช่วยเสริมมงคล แต่จะดีที่สุดก็เมื่อเราหมั่นเพียรในหน้าที่การงานและตั้งใจให้เต็มที่ควบคู่กันครับ\n\nเลือกชมเบอร์มงคลว่างจริงได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "การงานรุ่ง การเงินแรง! เปิด 2 คู่เลขมงคลเสริมวัยทำงาน 14 41 (ผู้ใหญ่เมตตา พรีเซนต์ปัง) และ 36 63 (เงินราบรื่น โชคเด่น หนุนธุรกิจ)\n\nอ่านเพิ่มเติม: {article_url}",
            'ig_post_message' => "การงานรุ่ง การเงินแรง รับปีใหม่ด้วยคู่เลขมงคล\n\n• 14 41 — เข้าถึงผู้หลักผู้ใหญ่หรือเจ้านายได้ดี คำพูดมีหลักการ น่าเชื่อถือ การงานดีราบรื่น\n• 36 63 — ให้ทั้งเงินและโชค การเงินราบรื่นจากการงาน หนุนสร้างธุรกิจทุกด้าน มีเงินติดกระเป๋าตลอด\n\nคู่เลขเป็นตัวช่วยเสริมมงคล แต่จะดีที่สุดก็เมื่อเราหมั่นเพียรในหน้าที่การงานและตั้งใจให้เต็มที่ควบคู่ไปด้วยครับ\n\nเลือกชมเบอร์มงคลว่างจริงได้ที่ www.supernumber.co.th\n\n#การงานรุ่งการเงินแรง #เบอร์มงคล #1441 #3663 #เบอร์เสริมการงาน #Supernumber",
            'recommended_numbers_heading' => 'เลือกชมเบอร์มงคลเสริมการงานและการเงิน (14 41 และ 36 63)',
            'recommended_number_groups' => null,
            'meta_description' => 'รวมคู่เลขมงคลเสริมการงานและการเงินรับปีใหม่ 14 41 เข้าถึงผู้ใหญ่ คำพูดน่าเชื่อถือ และ 36 63 เงินราบรื่น โชคเด่น หนุนธุรกิจ พร้อมเบอร์ว่างจริงจาก Supernumber',
            'keywords' => 'การงานรุ่ง การเงินแรง, คู่เลข 14 41, คู่เลข 36 63, เบอร์มงคลการงาน, เบอร์มงคลการเงิน, เบอร์เลื่อนตำแหน่ง, เบอร์มงคลรับปีใหม่, Supernumber',
            'lsi_keywords' => 'ความหมายเลข 14 41, ความหมายเลข 36 63, เบอร์พรีเซนต์งานเก่ง, เบอร์ผู้ใหญ่เมตตา, เบอร์เสริมธุรกิจ, เบอร์วัยทำงาน, เปลี่ยนเบอร์รับปีใหม่',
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
}
