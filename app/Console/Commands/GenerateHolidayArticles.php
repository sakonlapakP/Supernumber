<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\ArticlePlan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateHolidayArticles extends Command
{
    protected $signature = 'articles:generate-holidays {--force : Overwrite existing articles} {--model= : Inferstack model id to use (overrides INFERSTACK_MODEL)}';
    protected $description = 'Generate 20 holiday articles using Gemini API without phone numbers/lucky numbers';

    /**
     * Placeholder covers live on the public disk (served via /storage/...), with
     * space-free names so asset() URLs stay valid for OG/social crawlers.
     * ensurePlaceholderCovers() copies them from public/images on first use.
     */
    private const SQUARE_TEMPLATE_PATH = 'images/article-template-square.png';
    private const LANDSCAPE_TEMPLATE_PATH = 'images/article-template-landscape.png';

    private const REQUIRED_RESPONSE_KEYS = ['title', 'excerpt', 'content', 'meta_description', 'keywords', 'lsi_keywords'];

    public function handle(): void
    {
        $apiKey = trim((string) config('services.inferstack.api_key', ''));
        $model = trim((string) ($this->option('model') ?: config('services.inferstack.model', 'claude-3-5-haiku')));

        if ($model === '') {
            $model = 'claude-3-5-haiku';
        }

        $this->info("Using model: {$model}");

        if (empty($apiKey)) {
            $this->error('INFERSTACK_API_KEY is not configured in .env');
            return;
        }

        $author = User::whereIn('role', ['admin', 'manager'])->first() ?? User::first();
        $authorId = $author ? $author->id : null;

        $this->ensurePlaceholderCovers();

        $plansData = [
            '2026-01-01' => [
                'slug' => 'new-year-blessings-2569',
                'type' => 'blessing',
                'prompt' => 'เขียนคำอวยพรต้อนรับวันขึ้นปีใหม่ พ.ศ. 2569 (ค.ศ. 2026) โดยรวบรวมข้อความอวยพรอันอบอุ่นและซาบซึ้งสำหรับมอบให้ครอบครัว เพื่อน และคนรัก และแนบกลอนอวยพรวันขึ้นปีใหม่อันไพเราะลงไปด้วย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์ใดๆ เด็ดขาด เขียนในสไตล์บทความทางการและเป็นสิริมงคล',
            ],
            '2026-01-09' => [
                'slug' => 'national-children-day-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติความเป็นมาและเรื่องราวความสำคัญของวันเด็กแห่งชาติของประเทศไทย จุดประสงค์ของการจัดงาน และการส่งเสริมเด็กและเยาวชน ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-02-06' => [
                'slug' => 'chinese-new-year-traditions-2569',
                'type' => 'history',
                'prompt' => 'เล่าประวัติและตำนานความเป็นมาของวันตรุษจีน (เทศกาลฤดูใบไม้ผลิ) ตำนานสัตว์ร้ายเหนียน (Nian) ที่มาของการจุดประทัด แขวนโคมไฟแดง และประเพณีการปฏิบัติตนในวันจ่าย วันไหว้ วันเที่ยว รวมถึงความสำคัญของการรวมตัวของครอบครัวและการมอบอั่งเปา ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-02-14' => [
                'slug' => 'valentine-day-story',
                'type' => 'history',
                'prompt' => 'เล่าประวัติของนักบุญวาเลนไทน์ (St. Valentine) และประวัติศาสตร์เรื่องเล่าความเป็นมาของวันแห่งความรักในระดับสากล ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-02-21' => [
                'slug' => 'magha-bucha-day-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติความเป็นมาของวันมาฆบูชา เหตุการณ์สำคัญทางพระพุทธศาสนา (การจาตุรงคสันนิบาต และการแสดงโอวาทปาติโมกข์) รวมถึงข้อคิดหลักธรรมคำสอนในการดำเนินชีวิต ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-04-06' => [
                'slug' => 'chakri-memorial-day-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติความสำคัญของวันจักรี พระราชกรณียกิจของพระบาทสมเด็จพระพุทธยอดฟ้าจุฬาโลกมหาราช (รัชกาลที่ 1) และการสถาปนากรุงเทพมหานครเป็นราชธานี ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-04-13' => [
                'slug' => 'songkran-festival-legend',
                'type' => 'history',
                'prompt' => 'เล่าประเพณีวันสงกรานต์ปีใหม่ไทย ตำนานนางสงกรานต์ทั้งเจ็ด และเรื่องราวประเพณีการสรงน้ำพระ การรดน้ำดำหัวผู้ใหญ่ ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-05-11' => [
                'slug' => 'royal-ploughing-ceremony-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติและความสำคัญของพระราชพิธีพืชมงคลจรดพระนังคัลแรกนาขวัญ ความเป็นมาของพิธี ความหมายของคำทำนายพระโค และการยกย่องวันชาวนาไทย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-05-31' => [
                'slug' => 'visakha-bucha-day-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติวันวิสาขบูชา วันสำคัญสากลของโลก (วันประสูติ ตรัสรู้ และปรินิพพานของพระพุทธเจ้า) และการปฏิบัติตนของพุทธศาสนิกชน ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-06-26' => [
                'slug' => 'sunthorn-phu-day-biography',
                'type' => 'history',
                'prompt' => 'เล่าชีวประวัติของท่านสุนทรภู่ กวีเอกของไทยและกวีสำคัญของโลก ผลงานวรรณคดีชิ้นสำคัญ เช่น พระอภัยมณี สุดสาคร นิราศภูเขาทอง และข้อคิดสอนใจจากบทประพันธ์ ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-07-28' => [
                'slug' => 'king-rama-10-tribute',
                'type' => 'history',
                'prompt' => 'เขียนบทความเฉลิมพระเกียรติเนื่องในวันเฉลิมพระชนมพรรษาพระบาทสมเด็จพระวชิรเกล้าเจ้าอยู่หัว (รัชกาลที่ 10) เล่าพระราชกรณียกิจที่สำคัญเพื่อประโยชน์สุขของปวงชนชาวไทย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-07-29' => [
                'slug' => 'asanha-bucha-day-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติและความสำคัญของวันอาสาฬหบูชา เหตุการณ์สำคัญทางพระพุทธศาสนา (การแสดงปฐมเทศนา ธัมมจักกัปปวัตตนสูตร และการมีพระรัตนตรัยครบองค์สาม) ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-08-12' => [
                'slug' => 'national-mothers-day-blessings',
                'type' => 'blessing',
                'prompt' => 'เขียนบทอวยพรวันแม่แห่งชาติ (12 สิงหาคม) รวบรวมข้อความบอกรักแม่ คำอวยพรซาบซึ้งกินใจสำหรับมอบให้แม่ และกลอนวันแม่อันอบอุ่นเพื่อแสดงความกตัญญู ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-08-15' => [
                'slug' => 'ganesha-chaturthi-legend',
                'type' => 'history',
                'prompt' => 'เล่าตำนานวันคเณศจตุรถี วันกำเนิดของพระพิฆเนศ มหาเทพแห่งปัญญาและความสำเร็จ และความเป็นมาของพิธีการบูชาเพื่อขจัดอุปสรรค ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-09-25' => [
                'slug' => 'mid-autumn-moon-festival-legend',
                'type' => 'history',
                'prompt' => 'เล่าตำนานวันไหว้พระจันทร์ (เทศกาลกลางฤดูใบไม้ร่วง) เรื่องราวของนางฉางเอ๋อเหินสู่ดวงจันทร์ และความสำคัญของการไหว้พระจันทร์เพื่อความกลมเกลียวในครอบครัว ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-10-20' => [
                'slug' => 'vegetarian-festival-history',
                'type' => 'history',
                'prompt' => 'เล่าประวัติความเป็นมาของเทศกาลกินเจ (ถือศีลกินผัก) ความหมายของธงเจ พิธีกรรม และคุณประโยชน์ของการชำระล้างจิตใจและร่างกาย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-10-23' => [
                'slug' => 'chulalongkorn-day-piya-maharaj',
                'type' => 'history',
                'prompt' => 'เล่าประวัติความสำคัญของวันปิยมหาราช พระราชกรณียกิจอันเป็นอเนกอนันต์ของพระบาทสมเด็จพระจุลจอมเกล้าเจ้าอยู่หัว (รัชกาลที่ 5) โดยเน้นเรื่องการเลิกทาสและการพัฒนาประเทศในด้านต่างๆ ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-11-24' => [
                'slug' => 'loy-krathong-festival-legend',
                'type' => 'history',
                'prompt' => 'เล่าประวัติประเพณีลอยกระทง ประวัติความเป็นมาของพิธีขอขมาพระแม่คงคา ตำนานท้าวศรีจุฬาลักษณ์ (นางนพมาศ) และคุณค่าทางวัฒนธรรมไทย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-12-05' => [
                'slug' => 'national-fathers-day-blessings',
                'type' => 'blessing',
                'prompt' => 'เขียนบทอวยพรวันพ่อแห่งชาติ (5 ธันวาคม) รวบรวมข้อความบอกรักพ่อ คำอวยพรซาบซึ้งกินใจสำหรับมอบให้พ่อ และกลอนวันพ่ออันอบอุ่นเพื่อแสดงความกตัญญู ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-12-10' => [
                'slug' => 'constitution-day-history-thailand',
                'type' => 'history',
                'prompt' => 'เล่าประวัติและความเป็นมาของวันรัฐธรรมนูญของประเทศไทย พระราชทานรัฐธรรมนูญฉบับแรกของพระบาทสมเด็จพระปกเกล้าเจ้าอยู่หัว (รัชกาลที่ 7) เพื่อส่งเสริมความรู้ความเข้าใจเรื่องระบอบประชาธิปไตย ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
            '2026-12-31' => [
                'slug' => 'new-year-eve-wishes-2569',
                'type' => 'blessing',
                'prompt' => 'เขียนคำอวยพรส่งท้ายปีเก่าต้อนรับปีใหม่ (พ.ศ. 2569 สู่ พ.ศ. 2570) โดยรวบรวมคำอวยพรความหมายดีๆ เพื่อความก้าวหน้า ความร่ำรวย ความสุข และสุขภาพแข็งแรงสำหรับเริ่มต้นปีใหม่ ห้ามเขียนเรื่องตัวเลขมงคล เบอร์มงคล หรือเบอร์โทรศัพท์เด็ดขาด',
            ],
        ];

        foreach ($plansData as $dateStr => $meta) {
            $slug = $meta['slug'];

            // Check if plan exists for this date
            $plan = ArticlePlan::where('publish_date', $dateStr)->first();
            if (!$plan) {
                $this->info("Skipped date $dateStr (no plan row found in DB)");
                continue;
            }

            // Extract the base holiday name by stripping out the colon suffix (e.g., "วันแม่: เลขมงคลสุขภาพ" -> "วันแม่")
            $rawTopic = $plan->topic ?? $slug;
            $baseTopic = trim(explode(':', $rawTopic)[0]);
            
            $taskDescription = "เขียนเกี่ยวกับประวัติศาสตร์หรือความเป็นมาของ {$baseTopic} โดยไม่ต้องนำเบอร์มงคลหรือตัวเลขเข้ามาเขียนเด็ดขาด";

            $promptText = <<<EOT
คุณคือผู้เชี่ยวชาญด้าน Content Marketing และ SEO Copywriter ที่มีประสบการณ์สูง หน้าที่ของคุณคือเขียนบทความคุณภาพสูงที่เป็นประโยชน์ต่อผู้อ่าน ถูกหลัก SEO 100% และส่งคำตอบกลับมาในรูปแบบ "JSON" เท่านั้น ห้ามเขียนคำเกริ่นนำ คำลงท้าย หรือข้อความอื่นใดนอกเหนือจากโครงสร้าง JSON ที่กำหนดให้เด็ดขาด

[รายละเอียดเนื้อหาที่ต้องเขียน]
หัวข้อบทความ: {$baseTopic}
คำสั่งเพิ่มเติม: {$taskDescription} โดยเนื้อหาจะต้องมีความยาว 500-1500 คำภาษาไทย
EOT;

            // Check if article already exists
            $existing = Article::where('slug', $slug)->first();
            if ($existing && !$this->option('force')) {
                $this->info("Article for slug '$slug' already exists. Use --force to overwrite. Linking plan...");
                $plan->update([
                    'article_id' => $existing->id,
                    'status' => ArticlePlan::STATUS_DONE
                ]);
                continue;
            }

            $this->info("Generating article for: {$plan->topic} ($dateStr)...");

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->timeout(120)
                ->post('https://api.inferstack.net/v1/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'คุณคือ AI Assistant ที่ต้องตอบกลับเป็น JSON เท่านั้น'
                        ],
                        [
                            'role' => 'user',
                            'content' => $promptText
                        ]
                    ],
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => [
                                'type' => 'string',
                                'description' => 'พาดหัวบทความที่ดึงดูดใจ กระตุ้นให้คลิก (สามารถใส่ปี พ.ศ. ปัจจุบันเข้าไปได้)'
                            ],
                            'slug' => [
                                'type' => 'string',
                                'description' => 'URL Slug เป็นภาษาอังกฤษ (ใช้เครื่องหมาย - คั่นระหว่างคำ) และ "ห้ามใส่ปี พ.ศ. หรือ ค.ศ." เด็ดขาด'
                            ],
                            'excerpt' => [
                                'type' => 'string',
                                'description' => 'คำเกริ่นนำหรือเรื่องย่อของบทความสั้นๆ น่าติดตาม'
                            ],
                            'content' => [
                                'type' => 'string',
                                'description' => 'เนื้อหาบทความตัวเต็ม เขียนในรูปแบบ HTML เท่านั้น โดยให้ใช้เฉพาะ Tag เหล่านี้: <h2>, <h3>, <p>, <ul>, <li> ในการจัดโครงสร้าง ห้ามใช้ <h1> ความยาวควรอยู่ระหว่าง 500-1500 ตัวอักษรภาษาไทย ให้พิจารณาว่าเรื่องนี้ควรยาวหรือสั้น แล้วเขียนตามความเหมาะสม เนื้อหาต้องครบถ้วน มีประโยชน์ ห้ามเขียนเรื่องตัวเลขนำโชคหรือเบอร์มงคลเด็ดขาด'
                            ],
                            'meta_description' => [
                                'type' => 'string',
                                'description' => 'สรุปเนื้อหาสำหรับทำ SEO บน Google Search ความยาวระว่าง 120-155 ตัวอักษร (รวมช่องว่าง)'
                            ],
                            'keywords' => [
                                'type' => 'array',
                                'description' => 'ใส่ Focus Keyword หลัก จำนวน 5 คำ',
                                'items' => [
                                    'type' => 'string'
                                ]
                            ],
                            'lsi_keywords' => [
                                'type' => 'string',
                                'description' => 'ใส่ LSI Keywords จำนวน 10 คำ คั่นด้วยเครื่องหมายจุลภาค (,)'
                            ],
                            'image_guidelines' => [
                                'type' => 'object',
                                'properties' => [
                                    'landscape_prompt' => [
                                        'type' => 'string',
                                        'description' => 'เขียน Prompt ภาษาอังกฤษแบบละเอียดสูง (ความยาว 60-100 คำ) สำหรับสร้างรูปภาพอัตราส่วน 16:9 ที่เกี่ยวข้องกับเนื้อหา ต้องระบุตัวแบบหลัก องค์ประกอบฉากหน้า/ฉากหลัง แสงเงาและบรรยากาศ พื้นผิวที่ละเอียดคมชัด (ultra-detailed, rich textures, cinematic lighting) และลงท้ายด้วย no text, no letters, no watermark'
                                    ],
                                    'square_prompt' => [
                                        'type' => 'string',
                                        'description' => 'เขียน Prompt ภาษาอังกฤษแบบละเอียดสูง (ความยาว 60-100 คำ) สำหรับสร้างรูปภาพอัตราส่วน 1:1 (square) ที่เกี่ยวข้องกับเนื้อหา ต้องระบุตัวแบบหลักตรงกลาง องค์ประกอบเสริมรอบข้าง แสงเงาและบรรยากาศ พื้นผิวที่ละเอียดคมชัด (ultra-detailed, rich textures, soft bokeh) และลงท้ายด้วย no text, no letters, no watermark'
                                    ]
                                ]
                            ]
                        ],
                        'required' => ['title', 'slug', 'excerpt', 'content', 'meta_description', 'keywords', 'lsi_keywords', 'image_guidelines'],
                    ],
                ]);

                if ($response->failed()) {
                    $this->error("API request failed for $dateStr: " . ($response->json('error.message') ?? $response->body()));
                    continue;
                }

                $result = $response->json();
                $contentStr = $result['choices'][0]['message']['content'] 
                    ?? $result['candidates'][0]['content']['parts'][0]['text'] 
                    ?? null;

                if (!$contentStr) {
                    $this->error("No content in response for $dateStr");
                    continue;
                }

                $data = json_decode($contentStr, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    if (preg_match('/\{.*\}/s', $contentStr, $matches)) {
                        $data = json_decode($matches[0], true);
                    }
                }

                if (!$data || json_last_error() !== JSON_ERROR_NONE) {
                    $this->error("Response for $dateStr is not valid JSON.");
                    continue;
                }

                $missingKeys = array_filter(
                    self::REQUIRED_RESPONSE_KEYS,
                    fn (string $key) => ! isset($data[$key]) || $data[$key] === '' || $data[$key] === []
                );

                if ($missingKeys !== []) {
                    $this->error("Response for $dateStr is missing keys: " . implode(', ', $missingKeys));
                    continue;
                }

                // Default placeholder template paths
                $landscapePath = self::LANDSCAPE_TEMPLATE_PATH;
                $squarePath = self::SQUARE_TEMPLATE_PATH;

                $articleData = [
                    'title' => $data['title'],
                    // Keep the plan-defined slug so the duplicate check above and
                    // updateOrCreate below always target the same row across runs.
                    'slug' => $slug,
                    'excerpt' => $data['excerpt'] ?: Str::limit(strip_tags($data['content']), 160),
                    'content' => $data['content'],
                    'cover_image_path' => $squarePath,
                    'cover_image_square_path' => $squarePath,
                    'cover_image_landscape_path' => $landscapePath,
                    'meta_description' => $data['meta_description'],
                    'keywords' => is_array($data['keywords']) ? implode(', ', $data['keywords']) : (string)$data['keywords'],
                    'lsi_keywords' => $data['lsi_keywords'],
                    // Fixed values by design: articles start as drafts and the
                    // publish-scheduled cron flips them live at published_at.
                    'is_published' => false,
                    'is_auto_post' => true,
                    'image_guidelines' => $data['image_guidelines'] ?? null,
                    'published_at' => Carbon::parse($dateStr . ' 09:00:00', 'Asia/Bangkok'),
                    'author_user_id' => $authorId,
                ];

                $article = Article::updateOrCreate(
                    ['slug' => $slug],
                    $articleData
                );

                // Update the plan with the created article ID and status Done
                $plan->update([
                    'article_id' => $article->id,
                    'status' => ArticlePlan::STATUS_DONE
                ]);

                $this->info("SUCCESS: Generated article '{$article->title}' (ID: {$article->id})");

            } catch (\Throwable $e) {
                $this->error("Error processing $dateStr: " . $e->getMessage());
            }
        }
    }

    /**
     * Articles reference covers as public-disk paths rendered via
     * asset('storage/...'), but the template PNGs ship in public/images/.
     * Copy them onto the public disk once so those URLs actually resolve.
     */
    private function ensurePlaceholderCovers(): void
    {
        $sources = [
            self::SQUARE_TEMPLATE_PATH => public_path('images/squae article template.PNG'),
            self::LANDSCAPE_TEMPLATE_PATH => public_path('images/landscape article template.PNG'),
        ];

        foreach ($sources as $target => $source) {
            if (Storage::disk('public')->exists($target)) {
                continue;
            }

            if (! is_file($source)) {
                $this->warn("Placeholder cover source missing: {$source}");
                continue;
            }

            Storage::disk('public')->put($target, (string) file_get_contents($source));
            $this->info("Copied placeholder cover to public disk: {$target}");
        }
    }
}
