<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class WhyChangePhoneNumberArticleSeeder extends Seeder
{
    public const SLUG = 'why-change-phone-number';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/why-change-phone-number/why-change-phone-number_cover.png';

    public const COVER_SQUARE_PATH = 'articles/2026/why-change-phone-number/why-change-phone-number.png';

    public const CARD_LOVE_PATH = 'articles/2026/why-change-phone-number/card_love_24_42.png';

    public const CARD_MONEY_PATH = 'articles/2026/why-change-phone-number/card_money_56_65.png';

    public const CARD_HEALTH_PATH = 'articles/2026/why-change-phone-number/card_health_64_46.png';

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
                'id' => 'escape-bad-people',
                'pair_badge' => '24 42',
                'title' => 'หนีคนไม่รักดี',
                'tagline' => 'เลขร้ายที่ควรเลี่ยง 18 81 | เลขดีที่แนะนำ 24 42',
                'summary' => 'เปลี่ยนเพื่อหลีกหนีจากคนไม่ดี ทั้งคนรักและคนรอบข้าง พลังของตัวเลขมีส่วนช่วยให้ผู้ใช้มีพลังด้านความรักที่ดี คนรอบข้างรักใคร่ เพื่อนฝูงเพื่อนร่วมงานจะมีแต่คนที่ดี รวมถึงคนรักที่เข้ามาจะมีแต่คนที่จริงใจ โดยรวมแล้วอะไรที่เคยร้ายจากบุคคลนั้น ๆ จะเบาลงไปในทางที่ดีขึ้น ส่วนที่ดีแล้วจะดีสมบูรณ์',
                'highlights' => [
                    'คู่เลขร้ายที่ควรหลีกเลี่ยง: 18 81',
                    'คู่เลขดีที่แนะนำ: 24 42 เสริมพลังด้านความรักและเมตตา',
                    'คนรอบข้างรักใคร่ เพื่อนฝูงและเพื่อนร่วมงานดี คนรักจริงใจ',
                ],
                'suitable_for' => 'ผู้ที่อยากหลีกหนีจากความสัมพันธ์ที่บั่นทอน คนไม่จริงใจ และต้องการเสริมความรักและมิตรภาพที่ดีรอบตัว',
                'image_path' => self::CARD_LOVE_PATH,
                'numbers' => ['24', '42'],
                'excluded_numbers' => ['18', '81', '27', '72', '07', '70'],
            ],
            [
                'id' => 'escape-poverty',
                'pair_badge' => '56 65',
                'title' => 'หนีความจน',
                'tagline' => 'เลขร้ายที่ควรเลี่ยง 27 72 | เลขดีที่แนะนำ 56 65',
                'summary' => 'เปลี่ยนเบอร์เพื่อหนีความจน เบอร์มงคลเป็นส่วนหนึ่งที่ช่วยทำให้ชีวิตได้รับพลังด้านดี บวกกับความพยายามมากน้อยของแต่ละคนทำให้ส่งผลพร้อมกันและได้ผลอย่างเห็นได้ชัด ซึ่งคู่เลขดีจะช่วยได้มากในทางการเงินและการงาน',
                'highlights' => [
                    'คู่เลขร้ายที่ควรหลีกเลี่ยง: 27 72',
                    'คู่เลขดีที่แนะนำ: 56 65 เสริมการเงินและการงานอย่างลงตัว',
                    'รับพลังด้านดีควบคู่กับความพยายาม เพื่อให้เห็นผลลัพธ์อย่างชัดเจน',
                ],
                'suitable_for' => 'ผู้ที่ต้องการพลิกฟื้นสถานการณ์การเงิน สร้างความมั่นคงทางการงาน และปลดล็อกโอกาสสร้างรายได้ใหม่ๆ',
                'image_path' => self::CARD_MONEY_PATH,
                'numbers' => ['56', '65'],
                'excluded_numbers' => ['18', '81', '27', '72', '07', '70'],
            ],
            [
                'id' => 'escape-illness',
                'pair_badge' => '64 46',
                'title' => 'หนีโรคภัยที่มี',
                'tagline' => 'เลขร้ายที่ควรเลี่ยง 07 70 | เลขดีที่แนะนำ 64 46',
                'summary' => 'บางคนแม้ว่าจะแข็งแรง แต่ก็ยังป่วยไม่ทางกายก็ทางใจ เพราะบางทีอาจมีตัวเลขร้ายในเบอร์ของคุณ ที่ส่งผลเหมือนปลิงคอยดูดพลังชีวิต ทำให้คุณไม่ค่อยสดใส ทางที่ดีควรตรวจเช็คเลขร้ายไว้ก่อนนะครับ',
                'highlights' => [
                    'คู่เลขร้ายที่ควรหลีกเลี่ยง: 07 70',
                    'คู่เลขดีที่แนะนำ: 64 46 เสริมพลังความสดใสและสมดุลชีวิต',
                    'ลดพลังบั่นทอนที่คอยดูดพลังกายและพลังใจ ควรตรวจเช็คเลขร้ายล่วงหน้า',
                ],
                'suitable_for' => 'ผู้ที่รู้สึกอ่อนล้าไม่สดใส เจ็บป่วยบ่อยทั้งกายและใจ หรืออยากตรวจเช็คเพื่อหลีกเลี่ยงเลขร้ายในเบอร์ที่ใช้อยู่',
                'image_path' => self::CARD_HEALTH_PATH,
                'numbers' => ['64', '46'],
                'excluded_numbers' => ['18', '81', '27', '72', '07', '70'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        $excerpt = 'ความต้องการของคนที่เปลี่ยนเบอร์นั้นไม่เหมือนกัน แต่มีจุดที่เหมือนกันตรงที่ได้เบอร์ใหม่แล้วส่งผลให้ชีวิตดีขึ้นตามความหมายของพลังตัวเลข แล้วคุณล่ะเปลี่ยนเบอร์เพื่ออะไร มาเช็คดูกันครับว่ามีเลขร้ายอยู่ในเบอร์คุณหรือไม่';
        $sections = self::cardSections();

        $content = Article::buildFallbackContentFromCardSections($sections, $excerpt)
            . "\n<h2>สนใจนัดคิวปรึกษาเปลี่ยนเบอร์</h2>"
            . "\n<p>สนใจนัดคิวปรึกษาเปลี่ยนเบอร์กับอาจารย์ จิมมี่ โทร. 0963232656, 0963232665 หรือ Line : @supernumber</p>"
            . "\n<h2>มาเลือกเบอร์ดี ที่ Supernumber</h2>"
            . "\n<p>เว็บไซต์รวมเบอร์ดี ที่มีให้คุณเลือกมากมายตามความต้องการ ไม่ว่าจะหนีอะไรรับรองว่าเบอร์มงคลเหล่านี้เราได้คัดสรรมาเพื่อตอบโจทย์ชีวิตและปัญหาที่สอดคล้องกับตัวคุณ สามารถสอบถามเพิ่มเติมหรือปรึกษาเปลี่ยนเบอร์ได้ที่ไลน์ @supernumber (มี @ ด้วยนะครับ) หรือเข้าวิเคราะห์เบอร์ที่ใช้อยู่และเลือกซื้อเบอร์มงคลด้วยตัวเองที่ www.supernumber.co.th</p>";

        return [
            'title' => 'คุณเปลี่ยนเบอร์เพื่อหนีอะไร?',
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
                'landscape_prompt' => 'Luxury editorial photography in a deep midnight-navy, dark charcoal, and warm champagne-gold palette depicting choosing a better life path through a new phone number. Strictly confined to the lower 44% of the frame, a poised Thai person hands hold a sleek dark glass smartphone whose subtle warm golden screen glow illuminates soft drifting champagne-gold stardust particles and delicate translucent geometric constellation lines hovering low above a dark walnut desk, with faint distant golden city bokeh along the very bottom horizon. The entire upper 54% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal faint bokeh, leaving generous room for centered headline typography overlay. Warm golden rim lighting on the hands and metallic phone frame, ultra-detailed skin and glass textures, cinematic shallow depth of field, 16:9 widescreen aspect ratio, no text, no letters, no numbers, no digits, no screen UI, no logos, no watermark.',
                'square_prompt' => 'Luxury editorial photography in a deep midnight-navy, obsidian, and warm champagne-gold palette representing leaving bad energy behind and choosing a better phone number. Strictly confined to the lower 45% of the frame, an elegant hand emerging from a tailored dark charcoal sleeve holds a minimalist matte-black smartphone angled gently upward, radiating subtle soft champagne-gold light rays, fine dust particles, and delicate translucent geometric constellation lines along the lower third against dark blurred city night bokeh at the bottom edge. The entire upper 52% of the frame is clean, smooth, uncluttered deep midnight-navy atmospheric negative space with sparse faint bokeh for centered typography overlay. Warm golden rim lighting, ultra-detailed skin, wool cuff, and brushed-metal textures, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no digits, no screen UI, no logos, no watermark.',
                'card_love_prompt' => 'Luxury moody editorial photography in deep midnight-navy, dark slate, and subtle warm champagne-gold tones depicting relationship tension and longing for sincere love. Strictly confined to the lower 44% of the frame, a young Thai woman in a refined dark knit sweater sits in the foreground facing slightly sideways looking thoughtfully away, her head comfortably well below the horizontal midpoint, while in the soft out-of-focus background behind her on the lower left a man lies looking down at a faintly glowing phone on a dim modern bed. Subtle warm amber rim lighting outlines her hair and shoulder, with delicate drifting gold dust low across the horizon transition. The entire upper 54% of the frame is a smooth, clean, deep midnight-navy atmospheric gradient with minimal soft faint bokeh and zero faces or distracting objects. Rich fabric and skin textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no digits, no logos, no watermark.',
                'card_money_prompt' => 'Luxury moody editorial photography in deep midnight-navy, dark obsidian, and subtle warm champagne-gold tones depicting financial struggle turning toward hope and prosperity. Strictly confined to the lower 44% of the frame, a close-up torso-and-hands shot (no head, no face) of a person wearing a tailored dark charcoal blazer and crisp white shirt holding open a worn dark brown leather wallet that is completely empty, illuminated softly by a warm golden rim light and delicate faint champagne-gold dust particles drifting gently along the low transition horizon. The entire upper 54% of the frame is a clean, smooth, uncluttered deep midnight-navy atmospheric negative space with minimal faint bokeh. Ultra-detailed leather grain, stitching, skin, and fabric textures, dramatic cinematic studio lighting, shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no currency symbols, no logos, no watermark.',
                'card_health_prompt' => 'Luxury calm editorial photography in deep midnight-navy, muted teal-slate, and gentle warm champagne-gold tones evoking fatigue from lingering illness and hope for restored vitality and health. Strictly confined to the lower 44% of the frame, a quiet contemplative older Thai woman in a soft sage-gray cardigan sits on the edge of a neat modern hospital room bed turned slightly sideways looking toward a softly glowing window curtain on the lower left, her head comfortably well below the horizontal midpoint, illuminated by gentle warm morning-gold rim light with delicate serene bokeh particles hovering low along the edge. The entire upper 54% of the frame is a smooth, clean, deep midnight-navy atmospheric negative space with minimal subtle haze and zero faces or distracting objects. Rich linen, cardigan knit, and natural lighting textures, ultra-detailed, cinematic shallow depth of field, 1:1 square aspect ratio, no text, no letters, no numbers, no logos, no watermark.',
            ],
            'fb_post_message' => "คุณเปลี่ยนเบอร์เพื่อหนีอะไร?\n\nความต้องการของคนที่เปลี่ยนเบอร์นั้นไม่เหมือนกัน แต่มีจุดที่เหมือนกันตรงที่ได้เบอร์ใหม่แล้วส่งผลให้ชีวิตดีขึ้นตามความหมายของพลังตัวเลข แล้วคุณล่ะเปลี่ยนเบอร์เพื่ออะไร มาเช็คดูกันครับว่ามีเลขร้ายอยู่ในเบอร์คุณหรือไม่\n\n• หนีคนไม่รักดี — เลขร้าย 18 81 | เลขดี 24 42\n• หนีความจน — เลขร้าย 27 72 | เลขดี 56 65\n• หนีโรคภัยที่มี — เลขร้าย 07 70 | เลขดี 64 46\n\nสนใจนัดคิวปรึกษาเปลี่ยนเบอร์กับอาจารย์ จิมมี่ โทร. 0963232656, 0963232665 หรือ Line : @supernumber\n\nวิเคราะห์เบอร์และเลือกเบอร์มงคลด้วยตัวเองได้ที่: {article_url}",
            'fb_post_type' => Article::FB_POST_TYPE_PHOTO,
            'line_broadcast_message' => "คุณเปลี่ยนเบอร์เพื่อหนีอะไร? เช็คด่วนว่ามีเลขร้ายในเบอร์คุณหรือไม่\n• หนีคนไม่รักดี (เลี่ยง 18 81 ใช้ 24 42)\n• หนีความจน (เลี่ยง 27 72 ใช้ 56 65)\n• หนีโรคภัย (เลี่ยง 07 70 ใช้ 64 46)\n\nอ่านเต็มๆ และเลือกเบอร์ดีเลย: {article_url}",
            'ig_post_message' => "คุณเปลี่ยนเบอร์เพื่อหนีอะไร?\n\n• หนีคนไม่รักดี — เลขร้าย 18 81 | เลขดี 24 42\n• หนีความจน — เลขร้าย 27 72 | เลขดี 56 65\n• หนีโรคภัยที่มี — เลขร้าย 07 70 | เลขดี 64 46\n\nมาเลือกเบอร์ดีที่ Supernumber วิเคราะห์เบอร์และปรึกษาเปลี่ยนเบอร์ได้ที่ Line @supernumber หรือ www.supernumber.co.th\n\n#เปลี่ยนเบอร์มือถือ #คุณเปลี่ยนเบอร์เพื่อหนีอะไร #เบอร์มงคล #เลขร้าย #เลขดี #Supernumber",
            'recommended_numbers_heading' => 'มาเลือกเบอร์ดีที่คัดสรรให้ตอบโจทย์ชีวิตคุณจาก Supernumber',
            'recommended_number_groups' => null,
            'meta_description' => 'คุณเปลี่ยนเบอร์เพื่อหนีอะไร? เช็คคู่เลขร้ายและคู่เลขดีที่ควรเปลี่ยน หนีคนไม่รักดี (18 81 เป็น 24 42) หนีความจน (27 72 เป็น 56 65) หนีโรคภัย (07 70 เป็น 64 46) พร้อมเบอร์มงคลว่างจริงจาก Supernumber',
            'keywords' => 'คุณเปลี่ยนเบอร์เพื่อหนีอะไร, เปลี่ยนเบอร์มงคล, เลขร้าย 18 81, เลขดี 24 42, เลขร้าย 27 72, เลขดี 56 65, เลขร้าย 07 70, เลขดี 64 46, Supernumber',
            'lsi_keywords' => 'หนีคนไม่รักดี, หนีความจน, หนีโรคภัย, ตรวจเช็คเลขร้ายในเบอร์มือถือ, ปรึกษาเปลี่ยนเบอร์ อาจารย์จิมมี่, วิเคราะห์เบอร์มงคล, เบอร์มงคลคัดพิเศษ',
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
