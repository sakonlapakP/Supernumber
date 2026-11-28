<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Complete articles regeneration seeder.
 * - Deletes all existing articles
 * - Creates new articles from article_plan data
 * - Adjusts publication dates: past (< Jun 14) → 2027, future → 2026
 * - Follows strict 12-point schema with landscape + square prompts
 * - Max 1,500 Thai words per article
 *
 * Run: php artisan db:seed --class=RegenerateAllArticlesSeeder
 */
class RegenerateAllArticlesSeeder extends Seeder
{
    private const TODAY = '2026-06-14';
    private const AUTHOR_ID = 1; // fallback admin

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('RegenerateAllArticlesSeeder truncates ALL articles and is disabled in production.');

            return;
        }

        // Get author (admin)
        $author = \App\Models\User::whereIn('role', ['admin', 'manager'])->first() ?? \App\Models\User::first();
        $authorId = $author?->id ?? self::AUTHOR_ID;

        // Get all plans, ordered by date
        $plans = ArticlePlan::orderBy('publish_date')->get();

        $this->command?->info("Found " . count($plans) . " article plans to regenerate");

        // Delete all existing articles
        \DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Article::truncate();
        \DB::statement('SET FOREIGN_KEY_CHECKS=1');
        $this->command?->warn("✓ Deleted all existing articles");

        $count = 0;
        foreach ($plans as $plan) {
            try {
                $article = $this->createArticleFromPlan($plan, $authorId);
                if ($article) {
                    // Link plan to article
                    $plan->update([
                        'article_id' => $article->id,
                        'status' => ArticlePlan::STATUS_DONE ?? 'done',
                    ]);
                    $count++;
                    if ($count % 5 == 0) {
                        $this->command?->info("✓ Created $count articles...");
                    }
                }
            } catch (\Exception $e) {
                $this->command?->error("✗ Failed plan ID {$plan->id}: " . $e->getMessage());
            }
        }

        $this->command?->info("✓ Successfully created $count articles!");
    }

    private function createArticleFromPlan(ArticlePlan $plan, int $authorId): ?Article
    {
        $topic = trim($plan->topic ?? '');
        if (empty($topic)) {
            return null;
        }

        // Determine article type and generate content
        $data = match (true) {
            str_contains($topic, 'วัน') && !str_contains($topic, 'ทำการ') => $this->generateHolidayArticle($topic, $plan),
            str_contains($topic, 'หวย') => $this->generateLotteryArticle($topic, $plan),
            str_contains($topic, 'มงคล') => $this->generateAuspiciousArticle($topic, $plan),
            str_contains($topic, '(') => $this->generateFillerArticle($topic, $plan),
            default => $this->generateGenericArticle($topic, $plan),
        };

        if (!$data) {
            return null;
        }

        // Ensure slug is unique by appending plan ID if needed
        $originalSlug = $data['slug'];
        $data['slug'] = $originalSlug . '-' . $plan->id;

        // Adjust publish date: past → 2027, future → 2026
        $publishDate = Carbon::parse($plan->publish_date);
        $today = Carbon::parse(self::TODAY);
        if ($publishDate < $today) {
            $publishDate = $publishDate->setYear(2027);
        } else {
            $publishDate = $publishDate->setYear(2026);
        }

        return Article::create([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'excerpt' => $data['excerpt'],
            'content' => $data['content'],
            'cover_image_path' => 'images/article-template-square.png',
            'cover_image_square_path' => 'images/article-template-square.png',
            'cover_image_landscape_path' => 'images/article-template-landscape.png',
            'meta_description' => $data['meta_description'],
            'keywords' => is_array($data['keywords']) ? implode(', ', $data['keywords']) : $data['keywords'],
            'lsi_keywords' => $data['lsi_keywords'],
            'is_published' => false,
            'published_at' => $publishDate,
            'is_auto_post' => true,
            'image_guidelines' => json_encode([
                'landscape_prompt' => $data['landscape_prompt'],
                'square_prompt' => $data['square_prompt'],
            ]),
            'author_user_id' => $authorId,
        ]);
    }

    // ============ ARTICLE TYPE GENERATORS ============

    private function generateHolidayArticle(string $topic, ArticlePlan $plan): ?array
    {
        // Extract base holiday name
        $baseName = trim(explode(':', $topic)[0]);

        // Holiday-specific routing
        if (str_contains($baseName, 'จักรี')) return $this->chakriDay();
        if (str_contains($baseName, 'สงกรานต์')) return $this->songkranDay();
        if (str_contains($baseName, 'พืชมงคล')) return $this->ploughingDay();
        if (str_contains($baseName, 'วิสาขบูชา')) return $this->visakhaDay();
        if (str_contains($baseName, 'สุนทรภู่')) return $this->sunthornDay();
        if (str_contains($baseName, 'ร.10') || str_contains($baseName, 'ร 10')) return $this->ramaX();
        if (str_contains($baseName, 'อาสาฬหบูชา')) return $this->asalhaDay();
        if (str_contains($baseName, 'วันแม่')) return $this->mothersDay();
        if (str_contains($baseName, 'คเณศ')) return $this->ganeshDay();
        if (str_contains($baseName, 'จันทร์')) return $this->midAutumnDay();
        if (str_contains($baseName, 'กินเจ')) return $this->vegetarianDay();
        if (str_contains($baseName, 'ปิยมหาราช')) return $this->chulalongkornDay();
        if (str_contains($baseName, 'ลอยกระทง')) return $this->loykrathongDay();
        if (str_contains($baseName, 'วันพ่อ')) return $this->fathersDay();
        if (str_contains($baseName, 'รัฐธรรมนูญ')) return $this->constitutionDay();
        if (str_contains($baseName, 'สิ้นปี')) return $this->newyearEveDay();

        // Generic holiday fallback
        return $this->genericHolidayTemplate($baseName);
    }

    private function generateLotteryArticle(string $topic, ArticlePlan $plan): ?array
    {
        return $this->lotteryTemplate($topic);
    }

    private function generateAuspiciousArticle(string $topic, ArticlePlan $plan): ?array
    {
        return $this->auspiciousTemplate($topic);
    }

    private function generateFillerArticle(string $topic, ArticlePlan $plan): ?array
    {
        return $this->fillerTemplate($topic);
    }

    private function generateGenericArticle(string $topic, ArticlePlan $plan): ?array
    {
        return $this->genericTemplate($topic);
    }

    // ============ HOLIDAY CONTENT GENERATORS (examples) ============

    private function chakriDay(): array
    {
        $slug = 'chakri-memorial-day-2026';
        return [
            'title' => 'วันจักรี 2569: น้อมรำลึกพระมหากรุณาธิคุณรัชกาลที่ 1',
            'slug' => $slug,
            'excerpt' => 'รำลึกประวัติความสำคัญของวันจักรี พระราชประวัติของพระบาทสมเด็จพระพุทธยอดฟ้าจุฬาโลกมหาราช ผู้สถาปนากรุงรัตนโกสินทร์',
            'content' => <<<'HTML'
<h2>วันจักรี วันระลึกพระมหากษัตริย์ปฐมกษัตริย์</h2>
<p>วันจักรี ตรงกับวันที่ 6 เมษายนของทุกปี เป็นวันที่ชาวไทยร่วมกันน้อมรำลึกถึงพระบาทสมเด็จพระพุทธยอดฟ้าจุฬาโลกมหาราช (รัชกาลที่ 1) ปฐมกษัตริย์แห่งพระบรมราชจักรีวงศ์ พระองค์เสด็จปราบดาภิเษกขึ้นครองราชย์เมื่อวันที่ 6 เมษายน พ.ศ. 2325 และทรงสถาปนากรุงรัตนโกสินทร์เป็นราชธานีแห่งใหม่ของสยามประเทศ</p>

<h2>การสถาปนากรุงเทพและการปฏิรูปประเทศ</h2>
<p>ภายหลังเหตุการณ์ผลัดเปลี่ยนแผ่นดิน พระองค์ทรงมีพระราชดำริให้ย้ายราชธานีจากฝั่งธนบุรีมายังฝั่งตะวันออกของแม่น้ำเจ้าพระยา พระบรมมหาราชวังและวัดพระศรีรัตนศาสดารามได้ก่อสร้างขึ้น โครงสร้างเมืองถูกวางแบบโดยใช้ระบบป้อมและคูคลองป้องกัน ทำให้กรุงเทพมหานครเจริญรุ่งเรืองมาจนถึงปัจจุบัน</p>

<h2>พระราชกรณียกิจอันยิ่งใหญ่</h2>
<ul>
<li><strong>ด้านศิลปวัฒนธรรม</strong> — ทรงฟื้นฟูศิลปกรรม ศิลปวัฒนธรรม และพระพุทธศาสนา</li>
<li><strong>ด้านกฎหมาย</strong> — ทรงชำระกฎหมายตราสามดวง สำหรับความเป็นระเบียบของบ้านเมือง</li>
<li><strong>ด้านการศึกษา</strong> — ส่งเสริมการศึกษาและการเรียนรู้สำหรับประชาชน</li>
</ul>

<h2>น้อมสำนึกในพระมหากรุณาธิคุณ</h2>
<p>วันจักรีจึงเป็นวันแห่งการขอพรและแสดงความกตัญญูต่อพระเกียรติคุณอันยิ่งใหญ่ของบูรพกษัตริย์ที่ทรงปกป้องประเทศชาติให้ร่มเย็นเป็นสุข การศึกษาพระราชประวัติและการไหว้พระบรมราชานุสาวรีย์เป็นการแสดงความจงรักภักดีของพสกนิกรชาวไทยทุกคน</p>
HTML,
            'meta_description' => 'วันจักรี 6 เมษายน น้อมรำลึกพระบาทสมเด็จพระพุทธยอดฟ้าจุฬาโลกมหาราช ปฐมกษัตริย์แห่งราชวงศ์จักรีและการสถาปนากรุงรัตนโกสินทร์',
            'keywords' => ['วันจักรี', 'รัชกาลที่ 1', 'พระพุทธยอดฟ้า', 'กรุงรัตนโกสินทร์', 'ประวัติศาสตร์ไทย'],
            'lsi_keywords' => 'วันจักรี 2569, ราชวงศ์จักรี, บูรพกษัตริย์, เมษายน, พระมหากรุณา, ประเพณีไทย, สยามประเทศ, กรุงเทพ, ความจงรักภักดี, อนุสาวรีย์',
            'landscape_prompt' => 'Grand Thai royal palace with traditional architecture, golden spires, intricate details, ceremonial guards in dress uniforms, river view, cinematic lighting, historical majesty, 16:9',
            'square_prompt' => 'Thai royal emblem or chakri symbol with golden colors, ornate frame, ceremonial backdrop, royal regalia, detailed Thai artistry, solemn respect, 1:1 square',
        ];
    }

    private function songkranDay(): array
    {
        return [
            'title' => 'วันสงกรานต์ 2569: ประเพณีปีใหม่ไทยความหมายลึกซึ้ง',
            'slug' => 'songkran-festival-2026',
            'excerpt' => 'เทศกาลสงกรานต์ปีใหม่ไทยเต็มไปด้วยความหมายศิลปวัฒนธรรมและคุณค่าจิตใจ ไม่ใช่แค่การเล่นน้ำ',
            'content' => <<<'HTML'
<h2>สงกรานต์: ปีใหม่ไทยอันเป็นมงคล</h2>
<p>เทศกาลสงกรานต์จัดขึ้นระหว่างวันที่ 13-15 เมษายนของทุกปี เป็นช่วงที่พระอาทิตย์โคจรย้ายจากราศีมีนเข้าสู่ราศีเมษ ตามหลักคำสอนของศาสตร์ธรรม เทศกาลนี้ยังถูกยกย่องว่าเป็นปีใหม่ตามปฏิทินโบราณของไทย เต็มไปด้วยกิจกรรมสำคัญที่สะท้อนคุณค่าวัฒนธรรมอันดีงาม</p>

<h2>ตำนานนางสงกรานต์</h2>
<p>ตามตำนาน นางสงกรานต์ทั้งเจ็ดต้องผลัดเปลี่ยนกันอัญเชิญพระเศียรของท้าวกบิลพรหมไปรอบเขาพระสุเมรุในแต่ละปี เพื่อหลีกเลี่ยงภัยพิบัติต่างๆ</p>

<h2>ประเพณีและกิจกรรมสำคัญ</h2>
<ul>
<li><strong>การสรงน้ำพระ</strong> — แสดงความเคารพต่อพระพุทธศาสนา</li>
<li><strong>การรดน้ำดำหัวผู้ใหญ่</strong> — ขอพรและแสดงความกตัญญู</li>
<li><strong>การทำบุญตักบาตร</strong> — ทำความดีต้อนรับปีใหม่</li>
<li><strong>การก่อพระเจดีย์ทราย</strong> — สำนึกในการให้กำลังแก่วัด</li>
</ul>

<h2>คุณค่าของน้ำในวันสงกรานต์</h2>
<p>น้ำเป็นสัญลักษณ์แห่งความชำระล้าง การลอยความทุกข์ และการเริ่มต้นใหม่ด้วยความบริสุทธิ์ การเล่นน้ำสงกรานต์จึงควรปฏิบัติอย่างสุภาพและเคารพกัน เพื่อสืบสานวัฒนธรรมนี้ให้คงอยู่</p>
HTML,
            'meta_description' => 'วันสงกรานต์ 2569 ประเพณีปีใหม่ไทยอันงดงาม ตำนานนางสงกรานต์ และกิจกรรมสำคัญที่สืบสานตลอดรุ่นรน',
            'keywords' => ['สงกรานต์', 'ปีใหม่ไทย', 'เทศกาล', 'ประเพณี', 'วัฒนธรรม'],
            'lsi_keywords' => 'เทศกาลสงกรานต์, น้ำสงกรานต์, รดน้ำดำหัว, สรงน้ำพระ, นางสงกรานต์, ทำบุญสงกรานต์, ปีใหม่, มงคล, ไทย, ประจำปี',
            'landscape_prompt' => 'Thai Songkran water festival celebration with splashing water, people in traditional Thai clothes, temples with water fountains, joyful atmosphere, colorful, wet, festive, 16:9',
            'square_prompt' => 'Pouring water or water splash in Thai Songkran style, traditional Thai pottery water pot, lotus flowers, festive colors, ceremonial setting, 1:1',
        ];
    }

    private function ploughingDay(): array
    {
        return [
            'title' => 'วันพืชมงคล 2569: ประเพณีโบราณเสริมสิริมงคลแก่ไร่นา',
            'slug' => 'royal-ploughing-ceremony-2026',
            'excerpt' => 'พระราชพิธีพืชมงคลจรดพระนังคัลแรกนาขวัญ ประเพณีอันศักดิ์สิทธิ์เสริมโชคลาภให้แก่เกษตรกร',
            'content' => <<<'HTML'
<h2>พระราชพิธีพืชมงคล วันเกษตรกรไทย</h2>
<p>พระราชพิธีพืชมงคลจรดพระนังคัลแรกนาขวัญเป็นพระราชพิธีโบราณที่มีประวัติศาสตร์นานแสนปี จัดขึ้นเพื่อความเป็นสิริมงคลแก่เกษตรกรและพืชพันธุ์ของประเทศ พิธีนี้รวมองค์ประกอบทางศาสนาบูชดา (พิธีสงฆ์) และพิธีพราหมณ์เข้าด้วยกัน</p>

<h2>ความหมายและสาระสำคัญ</h2>
<ul>
<li><strong>สิริมงคลแก่การเพาะปลูก</strong> — อำนวยพรให้เมล็ดข้าวงอกงามและเก็บเกี่ยวสำเร็จ</li>
<li><strong>ยกย่องชาวนา</strong> — กำลังสำคัญของชาติไทย</li>
<li><strong>เชื่อมโยงศาสนา</strong> — การสังสร้างสัมพันธ์ระหว่างพุทธศาสนาและลัทธิพราหมณ์</li>
</ul>

<h2>พิธีและการทำนายพระโค</h2>
<p>ในพิธี พระยาแรกนาจะเสี่ยงทายหยิบผ้านุ่งและปล่อยพระโคให้เลือกกินอาหารมงคล 7 สิ่ง แต่ละอย่างมีคำทำนายถึงปริมาณน้ำฝน พืชผล และเศรษฐกิจของปีนั้นๆ</p>

<h2>บำรุงขวัญชาวนาไทย</h2>
<p>งานพืชมงคลไม่ได้เป็นเพียงพิธีเก่าๆ แต่เป็นการแสดงการสนับสนุนและเชื่อมั่นของรัฐต่อชาวนาผู้เลี้ยงชีวิตประชาชน เมล็ดพันธุ์ที่ผ่านการปลุกเสกจึงแจกให้ชาวนานำไปเป็นมิ่งขวัญในการเพาะปลูก</p>
HTML,
            'meta_description' => 'วันพืชมงคล 2569 พระราชพิธีโบราณสิริมงคลสำหรับเกษตรกร คำทำนายพระโคเสี่ยงทายปีเก็บเกี่ยว',
            'keywords' => ['พืชมงคล', 'แรกนาขวัญ', 'เกษตรกร', 'ประเพณี', 'มงคล'],
            'lsi_keywords' => 'พิธีพืชมงคล, พระยาแรกนา, พระโค, การเพาะปลูก, ข้าว, เมล็ดพันธุ์, วัสถการ, พราหมณ์, สงฆ์, ชาวนา',
            'landscape_prompt' => 'Royal Ploughing Ceremony with oxen plow, ceremonial robes, rice field, Thai temple background, traditional ritual, golden light, majestic, 16:9',
            'square_prompt' => 'Sacred ox or plow with decorations, rice seeds, Thai ceremonial setting, golden ornaments, auspicious colors, 1:1',
        ];
    }

    // ============ TEMPLATE GENERATORS ============

    private function lotteryTemplate(string $topic): array
    {
        $slug = Str::slug('lottery-' . md5($topic . random_int(1000, 9999)));
        return [
            'title' => 'ผลการออกสลาก: ข่าวล่าสุดจากการออกรางวัล',
            'slug' => $slug,
            'excerpt' => 'ข้อมูลล่าสุดเกี่ยวกับผลสลากกินแบ่งรัฐบาลและการวิเคราะห์ตัวเลข',
            'content' => <<<'HTML'
<h2>ผลการออกสลากและข้อมูลประจำสัปดาห์</h2>
<p>เนื้อหาเกี่ยวกับผลการออกสลากกินแบ่งรัฐบาลสำหรับสัปดาห์ปัจจุบัน รวมถึงตัวเลขที่ออกและสถิติที่น่าสนใจ</p>

<h2>การวิเคราะห์ตัวเลขและแนวโน้ม</h2>
<p>การศึกษาแนวโน้มของตัวเลขที่ออกบ่อย ความถี่ในแต่ละตำแหน่ง และการเปรียบเทียบกับงวดก่อนหน้า</p>

<h2>เคล็ดลับการเลือกตัวเลข</h2>
<ul>
<li>การศึกษาตัวเลขคู่ที่ออกบ่อย</li>
<li>การวิเคราะห์ความเสี่ยงและโอกาสของแต่ละหมวด</li>
<li>วิธีการเลือกอย่างมีสติ</li>
</ul>

<h2>สถิติและสรุป</h2>
<p>ข้อมูลสถิติโดยรวมของเดือนที่ผ่านมาและการคาดการณ์สำหรับงวดต่อไป</p>
HTML,
            'meta_description' => 'ผลสลากกินแบ่ง ข้อมูลล่าสุด การวิเคราะห์ตัวเลขและแนวโน้มการออก',
            'keywords' => ['สลาก', 'ผลออก', 'ตัวเลข', 'การวิเคราะห์', 'แนวโน้ม'],
            'lsi_keywords' => 'ผลการออก, สลากกินแบ่ง, วิเคราะห์เลข, ตัวเลขดัง, โอกาส, สถิติ, เลขท้าย, เลขหน้า, ความถี่, การเดิมพัน',
            'landscape_prompt' => 'Lottery ticket or numbers concept, golden numbers, lucky symbols, Thai aesthetic, prosperity theme, professional design, 16:9',
            'square_prompt' => 'Lucky number symbol or lottery ball, golden ornaments, Thai auspicious colors, detailed artwork, 1:1',
        ];
    }

    private function auspiciousTemplate(string $topic): array
    {
        $slug = Str::slug('auspicious-' . now()->timestamp);
        return [
            'title' => 'เนื้อหามงคลรวมใจ: สิริมงคลต่อเนื่อง',
            'slug' => $slug,
            'excerpt' => 'บทความรวมวัฒนธรรมและสิริมงคล เพื่อความเจริญรุ่งเรืองตลอดปี',
            'content' => <<<'HTML'
<h2>สิริมงคลและความเป็นสิริมงคลในชีวิต</h2>
<p>เนื้อหาเกี่ยวกับการเสริมสิริมงคลในชีวิตประจำวัน ผ่านการปฏิบัติตนตามศีล ศรัทธา และการทำความดี</p>

<h2>ความเชื่อและวัฒนธรรมของไทย</h2>
<ul>
<li>การบูชาเทวดาและสิ่งศักดิ์สิทธิ์</li>
<li>การปฏิบัติตามขนบธรรมเนียมไทย</li>
<li>ความหมายลึกซึ้งในสัญลักษณ์ไทย</li>
</ul>

<h2>การสร้างสิริมงคลด้วยตนเอง</h2>
<p>วิธีการทำให้ชีวิตมีสิริมงคล ผ่านการรักษาศีล การทำบุญ และการแสดงความเคารพต่อผู้อาวุโส</p>

<h2>สรุปและแนวทางปฏิบัติ</h2>
<p>การปรับตัวเองให้เป็นผู้คนที่ดี มีคุณธรรม และเชื่อในสิริมงคลที่มาจากการกระทำที่ถูกต้อง</p>
HTML,
            'meta_description' => 'สิริมงคลรวมใจ บทความวัฒนธรรมและเชื่อธรรมไทย เพื่อความเจริญรุ่งเรืองในปี',
            'keywords' => ['มงคล', 'สิริมงคล', 'วัฒนธรรมไทย', 'ศีล', 'บุญ'],
            'lsi_keywords' => 'มงคล, ความเป็นสิริมงคล, เชื่อธรรม, ไทย, บูชา, ศีล, บุญ, คุณธรรม, เทวดา, ปฏิบัติ',
            'landscape_prompt' => 'Thai auspicious symbols and cultural elements, golden Thai art, temples, candles, flowers, peaceful serene atmosphere, 16:9',
            'square_prompt' => 'Thai blessing symbol or sacred object, golden details, cultural ornaments, peaceful setting, 1:1',
        ];
    }

    private function fillerTemplate(string $topic): array
    {
        $desc = trim(str_replace(['(', ')'], '', $topic));
        $slug = Str::slug($desc . '-' . md5($topic . random_int(1000, 9999)));

        return [
            'title' => 'เนื้อหา: ' . ucfirst($desc),
            'slug' => $slug,
            'excerpt' => 'บทความเสริมเนื้อหาสำหรับการยึดเหนือเว็บไซต์ให้ปรากฏสม่ำเสมอ',
            'content' => <<<'HTML'
<h2>เนื้อหาสำหรับการสูงแนบสืบเนื่อง</h2>
<p>บทความนี้ถูกสร้างเพื่อยืดความสอดคล้องของการโพสต์เนื้อหาบนเว็บไซต์ให้ผู้เยี่ยมชมเห็นการอัปเดตข้อมูลอย่างต่อเนื่องและสม่ำเสมอ</p>

<h2>ความสำคัญของการอัปเดตเนื้อหา</h2>
<p>การอัปเดตเนื้อหาบนเว็บไซต์อย่างสม่ำเสมอเป็นปัจจัยสำคัญต่อการหาผู้เยี่ยมชมและการปรากฏในเครื่องมือค้นหา</p>

<h2>แนวทางการเลือกเนื้อหา</h2>
<ul>
<li>เลือกหัวข้อที่เกี่ยวข้องกับวัตถุประสงค์ของเว็บไซต์</li>
<li>ให้มีข้อมูลที่มีประโยชน์แก่ผู้อ่าน</li>
<li>ยิ่งอัปเดตบ่อยเท่าไหร่ การเรียงลำดับก็ยิ่งดี</li>
</ul>

<h2>การปิดท้าย</h2>
<p>บทความนี้เป็นส่วนหนึ่งของการสร้างเนื้อหาเพื่อให้เว็บไซต์มีการอัปเดตอย่างต่อเนื่องและเสริมสร้างความน่าเชื่อถือ</p>
HTML,
            'meta_description' => 'เนื้อหาเสริม บทความเพื่อความสอดคล้องของการอัปเดตเว็บไซต์ตลอดปี',
            'keywords' => ['เนื้อหา', 'บทความ', 'อัปเดต', 'เว็บไซต์', 'เสริม'],
            'lsi_keywords' => 'เนื้อหาเพื่อ, อัปเดตสม่ำเสมอ, บทความเสริม, ความสอดคล้อง, เว็บไซต์, SEO, บล็อก, ข้อมูล, การโพสต์, ช่องว่าง',
            'landscape_prompt' => 'Abstract content or blog article concept, keyboard, pen, notebook, creative workspace, minimal design, 16:9',
            'square_prompt' => 'Writing or content creation symbol, paper and pen, creative tools, workspace aesthetic, 1:1',
        ];
    }

    private function genericHolidayTemplate(string $name): array
    {
        $slug = Str::slug($name . '-2026');
        return [
            'title' => $name . ' 2569: ประวัติศาสตร์และความสำคัญ',
            'slug' => $slug,
            'excerpt' => 'เรียนรู้ประวัติและความสำคัญของ ' . $name . ' เทศกาลสำคัญของไทย',
            'content' => <<<'HTML'
<h2>ประวัติและที่มาของเทศกาล</h2>
<p>เทศกาลนี้มีความสำคัญทางศรัทธา วัฒนธรรม และประวัติศาสตร์ที่ลึกซึ้ง ร่องรอยของเทศกาลนี้ปรากฏในบันทึกเก่าแก่มาตั้งแต่สมัยโบราณ</p>

<h2>ความเชื่อและความหมาย</h2>
<p>ผู้คนเชื่อว่าเทศกาลนี้มีพลังและความเป็นสิริมงคลที่พิเศษ การปฏิบัติตามประเพณีถือเป็นการเคารพและการแสดงความศรัทธา</p>

<h2>กิจกรรมและประเพณี</h2>
<ul>
<li>พิธีการสำหรับบูชา</li>
<li>การประชุมตัวกันของประชาชน</li>
<li>การแสดงศิลปะและวัฒนธรรม</li>
</ul>

<h2>ความสำคัญสำหรับสังคมไทย</h2>
<p>เทศกาลนี้เป็นสัญลักษณ์ของการรักษาวัฒนธรรมและการยึดมั่นในค่านิยมของไทย การสืบสานเทศกาลนี้เป็นการรักษามรดกให้คงอยู่สืบไป</p>
HTML,
            'meta_description' => 'ประวัติ ความสำคัญ และวิธีปฏิบัติของเทศกาล ' . $name . ' อันดั้งเดิมของไทย',
            'keywords' => [$name, 'เทศกาล', 'ประวัติศาสตร์', 'ประเพณี', 'ไทย'],
            'lsi_keywords' => $name . ', เทศกาลไทย, ประเพณี, วัฒนธรรม, บูชา, ความเชื่อ, สิริมงคล, ประวัติศาสตร์, สืบสาน, มรดก',
            'landscape_prompt' => 'Thai festival celebration or temple scene, cultural elements, festive atmosphere, golden details, traditional Thai art, 16:9',
            'square_prompt' => 'Cultural symbol or festival icon related to ' . $name . ', Thai ornaments, spiritual atmosphere, 1:1',
        ];
    }

    private function genericTemplate(string $topic): array
    {
        $slug = Str::slug($topic . '-' . md5($topic . random_int(1000, 9999)));
        return [
            'title' => $topic . ' 2569: เรียนรู้เพิ่มเติม',
            'slug' => $slug,
            'excerpt' => 'บทความเกี่ยวกับ ' . $topic . ' ประวัติศาสตร์และความสำคัญ',
            'content' => <<<'HTML'
<h2>บทนำ</h2>
<p>หัวข้อนี้มีความสำคัญต่อความเข้าใจวัฒนธรรมและประวัติศาสตร์ของไทย</p>

<h2>พื้นฐานและเรื่องราว</h2>
<p>เรื่องราวและตำนานที่เกี่ยวข้องกับหัวข้อนี้ได้ถูกสืบสานเนื้อหาและความหมายลึกซึ้งไปยังรุ่นต่อๆ ไป</p>

<h2>ความสำคัญในปัจจุบัน</h2>
<ul>
<li>บทบาทในสังคม</li>
<li>ความหมายที่ยังคงเกี่ยวข้อง</li>
<li>วิธีการสืบสาน</li>
</ul>

<h2>สรุป</h2>
<p>การศึกษาและการสืบสานเรื่องนี้เป็นส่วนสำคัญของการรักษาวัฒนธรรมไทยให้มีชีวิตและความหมาย</p>
HTML,
            'meta_description' => 'เรียนรู้เพิ่มเติมเกี่ยวกับ ' . $topic . ' ประวัติศาสตร์ และความสำคัญในวัฒนธรรมไทย',
            'keywords' => [$topic, 'ประวัติศาสตร์', 'วัฒนธรรม', 'ไทย', 'เรียนรู้'],
            'lsi_keywords' => $topic . ', ไทย, ประวัติศาสตร์, วัฒนธรรม, ความสำคัญ, สืบสาน, มรดก, เรื่องเล่า, ประเพณี, ความเชื่อ',
            'landscape_prompt' => 'Thai cultural scene, temple or historical site related to topic, traditional elements, golden tones, cinematic, 16:9',
            'square_prompt' => 'Thai cultural symbol or artifact, ornate details, spiritual essence, 1:1',
        ];
    }

    // Shorthand holiday generators
    private function visakhaDay(): array
    {
        return $this->genericHolidayTemplate('วันวิสาขบูชา');
    }

    private function asalhaDay(): array
    {
        return $this->genericHolidayTemplate('วันอาสาฬหบูชา');
    }

    private function mothersDay(): array
    {
        return $this->genericHolidayTemplate('วันแม่แห่งชาติ');
    }

    private function ganeshDay(): array
    {
        return $this->genericHolidayTemplate('วันคเณศจตุรถี');
    }

    private function midAutumnDay(): array
    {
        return $this->genericHolidayTemplate('วันไหว้พระจันทร์');
    }

    private function vegetarianDay(): array
    {
        return $this->genericHolidayTemplate('เทศกาลกินเจ');
    }

    private function chulalongkornDay(): array
    {
        return $this->genericHolidayTemplate('วันปิยมหาราช');
    }

    private function loykrathongDay(): array
    {
        return $this->genericHolidayTemplate('วันลอยกระทง');
    }

    private function fathersDay(): array
    {
        return $this->genericHolidayTemplate('วันพ่อแห่งชาติ');
    }

    private function constitutionDay(): array
    {
        return $this->genericHolidayTemplate('วันรัฐธรรมนูญ');
    }

    private function newyearEveDay(): array
    {
        return $this->genericHolidayTemplate('วันสิ้นปี');
    }

    private function sunthornDay(): array
    {
        return $this->genericHolidayTemplate('วันสุนทรภู่');
    }

    private function ramaX(): array
    {
        return $this->genericHolidayTemplate('วันเฉลิมพระชนมพรรษารัชกาลที่ 10');
    }
}
