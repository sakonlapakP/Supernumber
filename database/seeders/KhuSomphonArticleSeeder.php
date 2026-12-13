<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class KhuSomphonArticleSeeder extends Seeder
{
    public const SLUG = 'khu-somphon-power-number-pairs';

    public const COVER_LANDSCAPE_PATH = 'articles/2026/khu-somphon-power-number-pairs/khu-somphon-power-number-pairs_cover.png';

    public const CARD_35_53_PATH = 'articles/2026/khu-somphon-power-number-pairs/card_35_53.png';

    public const CARD_16_61_PATH = 'articles/2026/khu-somphon-power-number-pairs/card_16_61.png';

    public const CARD_28_82_PATH = 'articles/2026/khu-somphon-power-number-pairs/card_28_82.png';

    public const CARD_47_74_PATH = 'articles/2026/khu-somphon-power-number-pairs/card_47_74.png';

    public function run(): void
    {
        $this->syncImagesToPublicDisk();

        if (! Schema::hasTable('articles') || ! Schema::hasColumn('articles', 'layout_type')) {
            return;
        }

        $author = User::query()->whereIn('role', [User::ROLE_MANAGER, User::ROLE_ADMIN])->first()
            ?? User::query()->first();

        $payload = self::articlePayload($author?->id);
        $existing = Article::query()->where('slug', self::SLUG)->first();

        if ($existing) {
            unset($payload['layout_type'], $payload['is_published'], $payload['is_auto_post'], $payload['is_pinned'], $payload['is_line_broadcasted']);
            $existing->update($payload);
        } else {
            Article::query()->create($payload);
        }
    }

    public function syncImagesToPublicDisk(): void
    {
        $files = [
            self::COVER_LANDSCAPE_PATH => public_path('images/articles/khu-somphon-power-number-pairs/khu-somphon-power-number-pairs_cover.png'),
            self::CARD_35_53_PATH => public_path('images/articles/khu-somphon-power-number-pairs/card_35_53.png'),
            self::CARD_16_61_PATH => public_path('images/articles/khu-somphon-power-number-pairs/card_16_61.png'),
            self::CARD_28_82_PATH => public_path('images/articles/khu-somphon-power-number-pairs/card_28_82.png'),
            self::CARD_47_74_PATH => public_path('images/articles/khu-somphon-power-number-pairs/card_47_74.png'),
        ];

        $disk = Storage::disk('public');

        foreach ($files as $target => $source) {
            if (! is_file($source)) {
                continue;
            }

            $contents = file_get_contents($source);
            if ($contents === false) {
                continue;
            }

            $disk->put($target, $contents);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function cardSections(): array
    {
        return [
            [
                'id' => 'pair-35-53',
                'pair_badge' => '35 / 53',
                'title' => '35 / 53 คู่สมพลในเรื่องการคุมคน ลูกน้องให้ความเคารพนับถือ',
                'tagline' => 'ผสานพลังความกล้าตัดสินใจของดาวอังคาร (3) กับปัญญาบารมีของดาวพฤหัสบดี (5)',
                'summary' => 'คู่เลข 35 และ 53 เป็นคู่สมพลที่โดดเด่นด้านอำนาจบารมีและการบริหารคนอย่างมีเหตุผล ทำให้ผู้ใช้งานมีความเด็ดขาด น่าเกรงขามแต่น่าเคารพ ผู้ใหญ่ให้การสนับสนุน และลูกน้องหรือทีมงานพร้อมเชื่อฟังและร่วมมืออย่างเต็มใจ',
                'highlights' => [
                    'เสริมภาวะผู้นำและอำนาจบารมี ปกครองลูกน้องหรือบริหารทีมใหญ่ได้อย่างอยู่หมัด',
                    'กล้าคิดกล้าตัดสินใจบนพื้นฐานของหลักการและเหตุผล ได้รับความไว้วางใจจากผู้ใหญ่',
                    'ส่งเสริมการเลื่อนขั้น ตำแหน่งงาน และความก้าวหน้าในสายบริหารหรือราชการ',
                ],
                'suitable_for' => 'ผู้บริหาร หัวหน้างาน เจ้าของกิจการที่มีลูกน้อง ข้าราชการระดับบังคับบัญชา หรือคนที่ต้องการเสริมบารมีให้น่าเชื่อถือ',
                'image_path' => self::CARD_35_53_PATH,
                'numbers' => ['35', '53'],
                'excluded_numbers' => ['0', '7'],
            ],
            [
                'id' => 'pair-16-61',
                'pair_badge' => '16 / 61',
                'title' => '16 / 61 เหมาะกับคนที่เก็บเงินไม่อยู่ ช่วยเสริมให้เก็บเงินได้ง่าย',
                'tagline' => 'ผสานความมีระบบและเป้าหมายของดาวอาทิตย์ (1) กับพลังทรัพย์ของดาวศุกร์ (6)',
                'summary' => 'คู่เลข 16 และ 61 เป็นคู่สมพลด้านการวางแผนและจัดระเบียบการเงิน ช่วยเปลี่ยนนิสัยใช้จ่ายตามอารมณ์ให้รู้จักคิดวิเคราะห์ก่อนจ่าย มีวินัยในการออม และค่อยๆ สร้างฐานะให้มั่นคงในระยะยาวได้อย่างเป็นรูปธรรม',
                'highlights' => [
                    'ช่วยควบคุมรายจ่าย ลดการรั่วไหลทางการเงิน เหมาะมากกับคนที่หาเงินเก่งแต่เก็บไม่ค่อยอยู่',
                    'เสริมความรอบคอบในการวางแผนการเงิน การออม และการลงทุนระยะยาว',
                    'สร้างความมั่นคงทางฐานะและทรัพย์สิน ค่อยๆ เติบโตอย่างมีแบบแผน',
                ],
                'suitable_for' => 'คนที่เก็บเงินไม่อยู่ คนทำงานประจำที่อยากสร้างเงินเก็บ หรือเจ้าของธุรกิจที่ต้องการคุมงบประมาณและกระแสเงินสดให้รัดกุม',
                'image_path' => self::CARD_16_61_PATH,
                'numbers' => ['16', '61'],
                'excluded_numbers' => ['0', '7'],
            ],
            [
                'id' => 'pair-28-82',
                'pair_badge' => '28 / 82',
                'title' => '28 / 82 คู่สมพลเงินก้อนใหญ่ ใจกว้าง กล้าลงทุน ขยายธุรกิจระดับสูง',
                'tagline' => 'ผสานเสน่ห์เมตตาของดาวจันทร์ (2) กับพลังเงินหมุนและคอนเนกชันของดาวราหู (8)',
                'summary' => 'คู่เลข 28 และ 82 เป็นคู่สมพลสายธุรกิจใหญ่และการหมุนเวียนเงินก้อนโต โดดเด่นเรื่องความใจกว้าง มีเพื่อนฝูงและเครือข่ายกว้างขวาง กล้าคิดการใหญ่ กล้าลงทุน และมักมีโชคหรือโอกาสจากโปรเจกต์มูลค่าสูงเข้ามาอยู่เสมอ',
                'highlights' => [
                    'ดึงดูดโอกาสทางการเงินก้อนใหญ่ การปิดดีลมูลค่าสูง และกระแสเงินหมุนเวียนขนาดใหญ่',
                    'เสริมเสน่ห์ความใจกว้าง เข้าสังคมเก่ง มีคอนเนกชันระดับสูงคอยต่อยอดธุรกิจ',
                    'เหมาะกับการขยายกิจการ การค้าขายออนไลน์ อสังหาริมทรัพย์ หรือธุรกิจนำเข้า-ส่งออก',
                ],
                'suitable_for' => 'เจ้าของธุรกิจ นักลงทุน นายหน้าอสังหาริมทรัพย์ สายค้าขายออนไลน์ หรือผู้ที่ต้องการจับเงินก้อนใหญ่และขยายเครือข่ายธุรกิจ',
                'image_path' => self::CARD_28_82_PATH,
                'numbers' => ['28', '82'],
                'excluded_numbers' => ['0', '7'],
            ],
            [
                'id' => 'pair-47-74',
                'pair_badge' => '47 / 74',
                'title' => '47 / 74 คู่สมพลความอดทนและวาจาหนักแน่น พูดจริงทำจริง ลุยงานใหญ่จนสำเร็จ',
                'tagline' => 'ผสานทักษะการสื่อสารของดาวพุธ (4) กับความอึดอดทนและความรับผิดชอบของดาวเสาร์ (7)',
                'summary' => 'คู่เลข 47 และ 74 เป็นคู่สมพลของนักปฏิบัติตัวจริงที่พูดคำไหนคำนั้น วาจาหนักแน่นน่าเชื่อถือ มีความขยัน อดทน และกัดไม่ปล่อยเมื่อต้องรับผิดชอบงานใหญ่หรือโครงการระยะยาว จึงมักปิดงานสำคัญได้สำเร็จและสร้างความน่าเชื่อถือสูง',
                'highlights' => [
                    'เสริมคำพูดให้หนักแน่น จริงจัง และมีน้ำหนัก เหมาะกับการเจรจาธุรกิจหรือทำสัญญาสำคัญ',
                    'เพิ่มความอึด อดทน และความมุ่งมั่น สามารถรับมือแรงกดดันและงานโครงการใหญ่ได้ดี',
                    'ช่วยให้ลุยงานระยะยาวจนเห็นผลลัพธ์เป็นชิ้นเป็นอัน สร้างผลงานที่คนยอมรับ',
                ],
                'suitable_for' => 'วิศวกร ผู้รับเหมา นักกฎหมาย ฝ่ายจัดซื้อ ผู้บริหารโครงการ หรือคนที่ต้องการความขยันอดทนและวาจาที่น่าเชื่อถือในการปิดงานใหญ่',
                'image_path' => self::CARD_47_74_PATH,
                'numbers' => ['47', '74'],
                'excluded_numbers' => ['0'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function articlePayload(?int $authorId = null): array
    {
        $excerpt = 'เจาะลึก 4 คู่เลขคู่สมพลยอดนิยม 35/53, 16/61, 28/82 และ 47/74 เลขที่จับคู่กันแล้วเกิดพลังทวีคูณ ส่งเสริมทั้งบารมีคุมคน การเก็บเงิน ธุรกิจเงินก้อนใหญ่ และความสำเร็จจากความมุ่งมั่น พร้อมคัดเบอร์ว่างจริงให้เลือกจองด้านล่าง';
        $sections = self::cardSections();

        return [
            'title' => 'คู่เลข คู่สมพล เลขที่คู่กันแล้วมีพลัง ช่วยส่งเสริมด้านต่างๆ ได้ดี',
            'slug' => self::SLUG,
            'layout_type' => Article::LAYOUT_MULTI_CARD,
            'excerpt' => $excerpt,
            'content' => Article::buildFallbackContentFromCardSections($sections, $excerpt),
            'card_sections' => $sections,
            'cover_image_path' => self::COVER_LANDSCAPE_PATH,
            'cover_image_landscape_path' => self::COVER_LANDSCAPE_PATH,
            'cover_image_square_path' => null,
            'recommended_numbers_heading' => 'เบอร์มงคลคู่สมพลพร้อมจองทั้งหมด',
            'recommended_number_groups' => null,
            'meta_description' => 'รู้จัก 4 คู่เลขคู่สมพลทรงพลัง 35/53 คุมคน, 16/61 เก็บเงินอยู่, 28/82 เงินก้อนใหญ่ และ 47/74 วาจาหนักแน่นลุยงานใหญ่ พร้อมเลือกดูเบอร์มงคลคู่สมพลที่ยังว่างจาก Supernumber',
            'keywords' => 'คู่เลขคู่สมพล, เลขคู่สมพล, 35 53, 16 61, 28 82, 47 74, เบอร์มงคล, supernumber',
            'lsi_keywords' => 'ความหมายเลขคู่สมพล, เลขคุมคน, เลขเก็บเงินอยู่, เลขเงินก้อนใหญ่, เลขวาจาหนักแน่น, จัดวางเบอร์มงคล, เปลี่ยนเบอร์เสริมดวง',
            'author_user_id' => $authorId,
            'is_published' => true,
            'is_auto_post' => true,
            'is_pinned' => false,
            'is_line_broadcasted' => false,
            'published_at' => Carbon::create(2026, 12, 13, 10, 0, 0, 'Asia/Bangkok')->setTimezone(config('app.timezone')),
        ];
    }
}
