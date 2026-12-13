<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ContactMessage;
use App\Models\LotteryResult;
use App\Models\PhoneNumber;
use App\Models\PhoneNumberStatusLog;

use App\Models\CustomerOrder;
use App\Models\EstimateLead;
use App\Models\SalesDocument;
use App\Models\User;
use App\Services\ContactSpamFilter;
use App\Services\CustomerSubmissionRecorder;
use App\Services\LineOrderNotifier;
use App\Services\TurnstileVerifier;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PublicController extends Controller
{
    /**
     * Home page
     */
    public function index()
    {
        $homeNumbersLimitPerType = 80;

        $baseQuery = PhoneNumber::query()
            ->with('package')
            ->available()
            ->supportedNetwork();

        $prepaidNumbers = (clone $baseQuery)
            ->prepaid()
            ->inRandomOrder()
            ->limit($homeNumbersLimitPerType)
            ->get()
            ->values();

        $postpaidNumbers = (clone $baseQuery)
            ->postpaid()
            ->inRandomOrder()
            ->limit($homeNumbersLimitPerType)
            ->get()
            ->values();

        // Data for full filter form
        $search = '';
        $selectedPlan = '';
        $selectedServiceType = '';
        $buildPlanOptions = static fn (array $labels): array => collect($labels)
            ->map(static fn (string $label): array => [
                'value' => $label,
                'label' => $label,
            ])
            ->values()
            ->all();

        $plansByServiceType = [
            'all' => $buildPlanOptions(PhoneNumber::packageLabelsForQuery(
                PhoneNumber::query()
                    ->available()
                    ->supportedNetwork()
            )),
            PhoneNumber::SERVICE_TYPE_POSTPAID => $buildPlanOptions(PhoneNumber::packageLabelsForQuery(
                PhoneNumber::query()
                    ->available()
                    ->supportedNetwork()
                    ->postpaid()
            )),
            PhoneNumber::SERVICE_TYPE_PREPAID => PhoneNumber::prepaidPriceRangeOptions(),
        ];

        $plans = collect($plansByServiceType['all']);

        $homeArticles = Article::query()
            ->published()
            ->orderByDesc('published_at')
            ->limit(6)
            ->get(['id', 'title', 'slug', 'excerpt', 'cover_image_path', 'cover_image_landscape_path', 'published_at']);

        return view('index', compact('prepaidNumbers', 'postpaidNumbers', 'plans', 'plansByServiceType', 'search', 'selectedPlan', 'selectedServiceType', 'homeArticles'));
    }

    /**
     * Numbers catalog
     */
    public function numbers(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $searchDigits = preg_replace('/[^0-9]/', '', $search);
        $selectedPlan = trim((string) $request->input('plan', ''));
        $selectedServiceType = trim((string) $request->input('service_type', ''));
        $selectedNetwork = trim((string) $request->input('network', ''));
        $selectedTopicInput = $request->input('topic', []);
        $selectedTopics = collect(is_array($selectedTopicInput) ? $selectedTopicInput : [$selectedTopicInput])
            ->map(fn ($topic) => trim((string) $topic))
            ->filter(fn (string $topic) => array_key_exists($topic, PhoneNumber::TOPIC_ICON_MAP))
            ->unique()
            ->values()
            ->all();
        $positionPattern = PhoneNumber::buildSearchPattern($request->query());

        if (! in_array($selectedServiceType, [PhoneNumber::SERVICE_TYPE_POSTPAID, PhoneNumber::SERVICE_TYPE_PREPAID], true)) {
            $selectedServiceType = '';
        }

        if (! in_array($selectedNetwork, PhoneNumber::supportedNetworkCodes(), true)) {
            $selectedNetwork = '';
        }

        $baseQuery = PhoneNumber::query()
            ->with('package')
            ->available()
            ->supportedNetwork()
            ->when($selectedServiceType !== '', function ($query) use ($selectedServiceType) {
                $query->ofServiceType($selectedServiceType);
            })
            ->when($selectedNetwork !== '', function ($query) use ($selectedNetwork) {
                $query->where('network_code', $selectedNetwork);
            })
            ->when($selectedTopics !== [], function ($query) use ($selectedTopics) {
                $query->forAnyTopic($selectedTopics);
            });

        $buildPlanOptions = static fn (array $labels): array => collect($labels)
            ->map(static fn (string $label): array => [
                'value' => $label,
                'label' => $label,
            ])
            ->values()
            ->all();

        $planOptionsByServiceType = [
            'all' => $buildPlanOptions(PhoneNumber::packageLabelsForQuery(
                PhoneNumber::query()
                    ->available()
                    ->supportedNetwork()
            )),
            PhoneNumber::SERVICE_TYPE_POSTPAID => $buildPlanOptions(PhoneNumber::packageLabelsForQuery(
                PhoneNumber::query()
                    ->available()
                    ->supportedNetwork()
                    ->postpaid()
            )),
            PhoneNumber::SERVICE_TYPE_PREPAID => PhoneNumber::prepaidPriceRangeOptions(),
        ];

        $planOptionKey = $selectedServiceType !== '' ? $selectedServiceType : 'all';
        $plans = collect($planOptionsByServiceType[$planOptionKey] ?? []);
        $allowedPlanValues = $plans->pluck('value')->all();

        if ($selectedPlan !== '' && ! in_array($selectedPlan, $allowedPlanValues, true)) {
            $selectedPlan = '';
        }

        $selectedPrepaidPriceRange = $selectedServiceType === PhoneNumber::SERVICE_TYPE_PREPAID
            ? PhoneNumber::resolvePrepaidPriceRange($selectedPlan)
            : null;
        [$selectedPlanName, $selectedPlanPrice] = $selectedServiceType === PhoneNumber::SERVICE_TYPE_PREPAID
            ? [null, null]
            : PhoneNumber::parsePackageLabel($selectedPlan);

        // Per-session seed so random ordering stays stable across pagination.
        $randomSeed = (int) $request->session()->get('numbers_random_seed', 0);
        if ($randomSeed === 0) {
            $randomSeed = random_int(1, 2147483647);
            $request->session()->put('numbers_random_seed', $randomSeed);
        }

        $applyCatalogFilters = static function ($query) use ($searchDigits, $positionPattern, $selectedPlan, $selectedServiceType, $selectedPrepaidPriceRange, $selectedPlanName, $selectedPlanPrice, $randomSeed) {
            // The same filter closure is reused for split default lists and normal paginated search.
            return $query
                ->when($searchDigits !== '', function ($builder) use ($searchDigits) {
                    $builder->where('phone_number', 'like', '%' . $searchDigits . '%');
                })
                ->matchingPattern($positionPattern)
                ->when($selectedPlan !== '', function ($builder) use ($selectedServiceType, $selectedPrepaidPriceRange, $selectedPlanName, $selectedPlanPrice) {
                    if ($selectedServiceType === PhoneNumber::SERVICE_TYPE_PREPAID && $selectedPrepaidPriceRange !== null) {
                        $min = $selectedPrepaidPriceRange['min'];
                        $max = $selectedPrepaidPriceRange['max'];

                        if ($min === null && $max !== null) {
                            $builder->whereRaw('COALESCE(initial_payment_price, sale_price) < ?', [$max]);
                            return;
                        }

                        if ($min !== null && $max === null) {
                            $builder->whereRaw('COALESCE(initial_payment_price, sale_price) > ?', [$min]);
                            return;
                        }

                        if ($min !== null && $max !== null) {
                            $builder->whereRaw('COALESCE(initial_payment_price, sale_price) >= ?', [$min])
                                ->whereRaw('COALESCE(initial_payment_price, sale_price) < ?', [$max]);
                        }

                        return;
                    }

                    $builder->where(function ($query) use ($selectedPlanName, $selectedPlanPrice) {
                        if ($selectedPlanName !== null) {
                            $query->where('plan_name', $selectedPlanName)
                                ->orWhereHas('package', fn ($packageQuery) => $packageQuery->where('name', $selectedPlanName));
                        }

                        if ($selectedPlanPrice !== null) {
                            $query->orWhere('sale_price', $selectedPlanPrice)
                                ->orWhereHas('package', fn ($packageQuery) => $packageQuery->where('monthly_price', $selectedPlanPrice));
                        }
                    });
                })
                ->orderByRaw('((id * ?) % 2147483647)', [$randomSeed]);
        };

        $isDefaultSplitLayout = $searchDigits === ''
            && $selectedPlan === ''
            && $selectedServiceType === ''
            && $selectedNetwork === ''
            && $selectedTopics === []
            && $positionPattern === null;

        $defaultPrepaidNumbers = collect();
        $defaultPostpaidNumbers = collect();

        if ($isDefaultSplitLayout) {
            $perColumn = 288;

            // Default catalog loads up to $perColumn of each type for the slider.
            // First section shows "All Numbers", so we do not filter by prepaid().
            $prepaidQuery = $applyCatalogFilters(
                clone $baseQuery
            );
            $postpaidQuery = $applyCatalogFilters(
                (clone $baseQuery)->postpaid()
            );

            $prepaidTotal = (clone $prepaidQuery)->count();
            $postpaidTotal = (clone $postpaidQuery)->count();

            $prepaidNumbers = (clone $prepaidQuery)
                ->limit($perColumn)
                ->get();

            $postpaidNumbers = (clone $postpaidQuery)
                ->limit($perColumn)
                ->get();

            $defaultPrepaidNumbers = $prepaidNumbers->values();
            $defaultPostpaidNumbers = $postpaidNumbers->values();

            $numbers = new LengthAwarePaginator(
                $prepaidNumbers->concat($postpaidNumbers)->unique('phone_number')->values(),
                $prepaidTotal + $postpaidTotal,
                $perColumn * 2,
                1,
                [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]
            );
        } else {
            $numbers = $applyCatalogFilters(clone $baseQuery)
                ->paginate(24)
                ->withQueryString();
        }

        return view('numbers', compact('numbers', 'plans', 'planOptionsByServiceType', 'search', 'selectedPlan', 'selectedServiceType', 'selectedTopics', 'positionPattern', 'isDefaultSplitLayout', 'defaultPrepaidNumbers', 'defaultPostpaidNumbers', 'selectedNetwork'));
    }

    /**
     * Articles index
     */
    public function articles()
    {
        $pinnedArticles = Article::query()->published()
            ->where('is_pinned', true)
            ->orderByRaw('COALESCE(content_updated_at, published_at, created_at) DESC')
            ->get();

        $articlesQuery = Article::query()->published()->where('is_pinned', false);

        if (Schema::hasColumn('articles', 'content_updated_at')) {
            $articlesQuery->orderByRaw('COALESCE(content_updated_at, published_at) DESC');
        } else {
            $articlesQuery->orderByRaw('COALESCE(published_at, created_at) DESC');
        }

        $articles = $articlesQuery
            ->latest('id')
            ->paginate(9);

        return view('articles.index', compact('articles', 'pinnedArticles'));
    }

    /**
     * Show single article
     */
    public function showArticle(string $slug)
    {
        // EMERGENCY CACHE CLEAR BYPASS — admin only.
        // Without the auth gate any visitor could spam ?force_clear=1 to wipe
        // the framework caches on every request (DoS / view recompilation).
        if (request()->query('force_clear') == '1'
            && auth()->check() && auth()->user()->isAtLeastAdmin()) {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            \Illuminate\Support\Facades\Artisan::call('route:clear');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            return "Cache Cleared! Now try the git-sync link.";
        }

        $article = Article::query()
            ->published()
            ->with([
                'approvedComments' => fn ($query) => $query->latest('id'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $article->increment('view_count');

        $lotteryResult = $this->resolveLotteryResultForArticle($article);
        
        // Simulation mode for admin preview only
        if (request()->query('simulate_lottery') == '1' && auth()->check() && auth()->user()->isAtLeastAdmin()) {
            $lotteryResult = \App\Models\LotteryResult::query()
                ->with('prizes')
                ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
                ->orderByDesc('fetched_at')
                ->orderByDesc('id')
                ->first();
        }

        return view('articles.show', compact('article', 'lotteryResult'));
    }

    /**
     * Preview layout prototype (Option 1): Visual section cards + live available numbers per pair.
     */
    public function previewLoveNumberPairs()
    {
        $hero = [
            'kicker' => 'Supernumber Visual Guide',
            'title' => 'จับคู่เลขความรักให้สมหวัง ทั้งเสน่ห์ ความเข้าใจ และการเงินที่มั่นคง',
            'subtitle' => 'ตัวอย่างบทความรูปแบบที่ 1 ที่แยกแต่ละคู่เลขออกเป็นบล็อกภาพประกอบสะอาดตา พร้อมคำอธิบายความหมายและดึงเบอร์ว่างจริงจากระบบมาแสดงใต้แต่ละหัวข้อทันที',
            'image' => asset('storage/articles/preview/love-number-pairs/hero.jpg'),
            'image_alt' => 'จับคู่เลขความรักและการเงินให้สมหวัง',
        ];

        $sectionConfigs = [
            [
                'id' => 'pair-36-24',
                'pair_badge' => '36 + 24',
                'title' => '36 + 24 สมหวังดั่งใจ เสน่ห์แรงและมีคนรักเอ็นดู',
                'tagline' => 'คู่เลขสายโรแมนติก ผสานแรงดึงดูดเข้ากับความอ่อนโยน',
                'summary' => 'เลข 36 เสริมเสน่ห์ที่ชวนหลงใหลและโอกาสดีด้านการเงิน เมื่อจับคู่กับเลข 24 ซึ่งเป็นเลขเมตตามหานิยม พูดจาอ่อนหวานและเข้าใจความรู้สึกคนรอบข้าง จึงช่วยให้ความรักราบรื่น สมหวัง และมีคนคอยสนับสนุนทั้งเรื่องหัวใจและชีวิตประจำวัน',
                'highlights' => [
                    'เพิ่มแรงดึงดูดและเสน่ห์เฉพาะตัว ให้คนรอบข้างรู้สึกประทับใจตั้งแต่แรกพบ',
                    'สื่อสารกันด้วยความอ่อนโยน ลดแรงปะทะ และเปิดใจรับฟังกันมากขึ้น',
                    'ส่งเสริมให้ผู้ใหญ่เอ็นดู ได้รับความช่วยเหลือและโอกาสดีๆ อย่างต่อเนื่อง',
                ],
                'suitable_for' => 'คนโสดที่อยากเปิดรับความรักคุณภาพ หรือคนมีคู่ที่อยากเติมความหวานให้ความสัมพันธ์กลับมาอบอุ่น',
                'image' => asset('storage/articles/preview/love-number-pairs/pair-36-24.jpg'),
                'image_alt' => 'คู่เลขมงคลความรัก 36 และ 24 สมหวังดั่งใจ',
                'primary_pairs' => ['36', '24'],
                'fallback_pairs' => ['36', '63', '24', '42'],
                'more_query' => '36',
            ],
            [
                'id' => 'pair-42-65',
                'pair_badge' => '42 + 65',
                'title' => '42 + 65 ปังแบบตัวแม่ เสน่ห์นำโชค รักดีแถมการเงินเด่น',
                'tagline' => 'คู่เลขยอดนิยมสำหรับสายรักมั่นคงและต้องการความมั่งคั่งควบคู่กัน',
                'summary' => 'เลข 42 เป็นพลังแห่งคำพูดที่เป็นมิตร มีเสน่ห์น่าคบหาและเข้ากับคนง่าย ผสานกับเลข 65 คู่ทรัพย์คู่ปัญญาที่ช่วยจัดสมดุลอารมณ์และการเงินอย่างลงตัว ทำให้ทั้งความรักและการงานเดินหน้าไปพร้อมกันได้อย่างสง่างาม',
                'highlights' => [
                    'เสริมบุคลิกให้น่าเชื่อถือ อ่อนโยนแต่มั่นใจ ดึงดูดคู่ครองที่มีวุฒิภาวะ',
                    'ช่วยเรื่องโชคลาภ การเจรจาค้าขาย และการหมุนเวียนทางการเงินให้คล่องตัว',
                    'สร้างสมดุลระหว่างเหตุผลกับความรู้สึก ทำให้ความสัมพันธ์เติบโตอย่างมั่นคง',
                ],
                'suitable_for' => 'เจ้าของธุรกิจ พนักงานสายเจรจา หรือคนที่อยากได้เบอร์เดียวครบทั้งความรักที่ดีและการเงินที่แข็งแรง',
                'image' => asset('storage/articles/preview/love-number-pairs/pair-42-65.jpg'),
                'image_alt' => 'คู่เลขมงคลความรักและการเงิน 42 และ 65 ปังแบบตัวแม่',
                'primary_pairs' => ['42', '65'],
                'fallback_pairs' => ['42', '24', '65', '56'],
                'more_query' => '65',
            ],
            [
                'id' => 'pair-44-63',
                'pair_badge' => '44 + 63',
                'title' => '44 + 63 ราบรื่นไม่สะดุด คุยกันเข้าใจ รักยืนยาว',
                'tagline' => 'คู่เลขสายสื่อสารละมุน คลายความเข้าใจผิดและเติมพลังบวกให้คู่รัก',
                'summary' => 'เลข 44 เด่นด้านการสื่อสารที่ลื่นไหล ช่างพูดช่างเจรจาและปรับตัวเก่ง เมื่ออยู่ร่วมกับเลข 63 ที่เปี่ยมด้วยเสน่ห์และความมีชีวิตชีวา จึงช่วยเปลี่ยนบรรยากาศความสัมพันธ์ให้สดใส คุยกันรู้เรื่อง และก้าวผ่านเรื่องจุกจิกได้ง่ายขึ้น',
                'highlights' => [
                    'ช่วยให้การพูดคุยกับคนรักเป็นธรรมชาติ เปิดใจเคลียร์กันได้โดยไม่บานปลาย',
                    'เสริมความสดใส มีเสน่ห์ในวงสังคม เข้ากับครอบครัวและเพื่อนของอีกฝ่ายได้ดี',
                    'เหมาะกับงานที่ต้องประสานงานและสร้างสายสัมพันธ์ระยะยาว',
                ],
                'suitable_for' => 'คู่รักที่อยากลดปัญหาการสื่อสาร คนทำงานสายบริการ/คอนเนกชัน หรือคนที่อยากให้ความรักสบายใจและยืนยาว',
                'image' => asset('storage/articles/preview/love-number-pairs/pair-44-63.jpg'),
                'image_alt' => 'คู่เลขมงคลความรัก 44 และ 63 ราบรื่นไม่สะดุด',
                'primary_pairs' => ['44', '63'],
                'fallback_pairs' => ['44', '63', '36'],
                'more_query' => '63',
            ],
        ];

        $usedPhoneIds = [];
        $sections = [];

        foreach ($sectionConfigs as $config) {
            $primaryPairs = $config['primary_pairs'];
            $fallbackPairs = $config['fallback_pairs'];

            $exactQuery = PhoneNumber::query()
                ->with('package')
                ->available()
                ->supportedNetwork()
                ->when($usedPhoneIds !== [], fn ($query) => $query->whereNotIn('id', $usedPhoneIds));

            foreach ($primaryPairs as $pair) {
                $exactQuery->where('phone_number', 'like', '___%' . $pair . '%');
            }

            $matchedNumbers = $exactQuery
                ->inRandomOrder()
                ->limit(4)
                ->get();

            $exactMatchCount = $matchedNumbers->count();

            if ($matchedNumbers->count() < 4) {
                $excludeIds = array_merge($usedPhoneIds, $matchedNumbers->pluck('id')->all());
                $remaining = 4 - $matchedNumbers->count();

                $extraNumbers = PhoneNumber::query()
                    ->with('package')
                    ->available()
                    ->supportedNetwork()
                    ->when($excludeIds !== [], fn ($query) => $query->whereNotIn('id', $excludeIds))
                    ->where(function ($query) use ($fallbackPairs): void {
                        foreach ($fallbackPairs as $pair) {
                            $query->orWhere('phone_number', 'like', '___%' . $pair . '%');
                        }
                    })
                    ->inRandomOrder()
                    ->limit($remaining)
                    ->get();

                $matchedNumbers = $matchedNumbers->concat($extraNumbers)->values();
            }

            $usedPhoneIds = array_merge($usedPhoneIds, $matchedNumbers->pluck('id')->all());

            $sections[] = array_merge($config, [
                'numbers' => $matchedNumbers,
                'exact_match_count' => $exactMatchCount,
            ]);
        }

        return view('articles.preview-love', compact('hero', 'sections'));
    }

    /**
     * Store article comment
     */
    public function storeArticleComment(Request $request, string $slug)
    {
        $article = Article::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        // Honeypot: bots fill the hidden "website" field. Pretend success without storing.
        if (trim((string) $request->input('website', '')) !== '') {
            return redirect()
                ->route('articles.show', $article->slug)
                ->with('comment_status_message', 'ส่งคอมเมนต์แล้ว รอแอดมินอนุมัติก่อนแสดงบนหน้าเว็บ');
        }

        $data = $request->validate([
            'commenter_name' => ['required', 'string', 'max:120'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        ArticleComment::query()->create([
            'article_id' => $article->id,
            'commenter_name' => trim($data['commenter_name']),
            'content' => trim($data['content']),
            'status' => ArticleComment::STATUS_PENDING,
        ]);

        return redirect()
            ->route('articles.show', $article->slug)
            ->with('comment_status_message', 'ส่งคอมเมนต์แล้ว รอแอดมินอนุมัติก่อนแสดงบนหน้าเว็บ');
    }

    /**
     * Number evaluation
     */
    public function evaluate(Request $request, CustomerSubmissionRecorder $submissionRecorder)
    {
        [$redirect, $phone] = $this->resolveAnalysisPhone($request);

        if ($redirect !== null) {
            return $redirect;
        }

        $submissionRecorder->record($request, \App\Models\CustomerSubmission::FORM_EVALUATE, [
            'phone' => $phone,
        ]);

        return view('evaluate', compact('phone'));
    }

    /**
     * Bad number evaluation
     */
    public function evaluateBad(Request $request)
    {
        [$redirect, $phone] = $this->resolveAnalysisPhone($request);

        if ($redirect !== null) {
            return $redirect;
        }

        return view('evaluate-bad-number', compact('phone'));
    }

    /**
     * Tiers info
     */
    public function tiers()
    {
        return view('tiers');
    }

    /**
     * Contact page
     */
    public function contact()
    {
        return view('contact');
    }

    /**
     * Store contact message
     */
    public function storeContact(Request $request, TurnstileVerifier $turnstileVerifier, ContactSpamFilter $spamFilter, CustomerSubmissionRecorder $submissionRecorder)
    {
        if (trim((string) $request->input('website', '')) !== '') {
            Log::info('Blocked contact form submission via honeypot.', [
                'ip_address' => $request->ip(),
            ]);

            return redirect()
                ->route('contact')
                ->with('contact_status_message', 'ส่งข้อความเรียบร้อยแล้ว ทีมงานจะติดต่อกลับตามข้อมูลที่แจ้งไว้');
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'message' => ['required', 'string', 'max:2000'],
        ];

        $token = (string) $request->input('cf-turnstile-response', '');
        if ($token === '') {
            $rules['cf-turnstile-response'] = ['required'];
        }

        $data = $request->validate($rules);

        if ($token !== '') {
            $isVerified = $turnstileVerifier->verify($token, $request->ip());

            if (! $isVerified) {
                return back()
                    ->withInput()
                    ->withErrors(['cf-turnstile-response' => 'การยืนยันตัวตนไม่สำเร็จ กรุณาลองใหม่อีกครั้ง']);
            }
        }

        $spamResult = $spamFilter->inspect(
            $data['name'],
            $data['phone'],
            $data['message']
        );

        if ($spamResult['blocked']) {
            return redirect()
                ->route('contact')
                ->with('contact_spam_blocked', true);
        }

        ContactMessage::query()->create([
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'message' => trim($data['message']),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'submitted_at' => now(),
        ]);

        $submissionRecorder->record($request, \App\Models\CustomerSubmission::FORM_CONTACT, [
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'message' => trim($data['message']),
        ]);

        app(LineOrderNotifier::class)->notifyContactMessage(
            trim($data['name']),
            trim($data['phone']),
            trim($data['message'])
        );

        return redirect()
            ->route('contact')
            ->with('contact_status_message', 'ส่งข้อความเรียบร้อยแล้ว ทีมงานจะติดต่อกลับตามข้อมูลที่แจ้งไว้');
    }

    /**
     * Privacy policy page
     */
    public function privacy()
    {
        return view('privacy');
    }

    /**
     * Helper to resolve lottery result
     */
    protected function resolveLotteryResultForArticle(Article $article): ?LotteryResult
    {
        return LotteryResult::findForSlug($article->slug);
    }

    /**
     * Generate XML Sitemap
     */
    public function sitemap()
    {
        $urls = [];

        // Main pages
        $urls[] = ['url' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'];
        $urls[] = ['url' => route('numbers.index'), 'priority' => '0.9', 'changefreq' => 'daily'];
        $urls[] = ['url' => route('numbers.index', ['service_type' => 'prepaid']), 'priority' => '0.85', 'changefreq' => 'daily'];
        $urls[] = ['url' => route('numbers.index', ['service_type' => 'postpaid']), 'priority' => '0.85', 'changefreq' => 'daily'];
        $urls[] = ['url' => url('/articles'), 'priority' => '0.8', 'changefreq' => 'weekly'];
        $urls[] = ['url' => route('contact'), 'priority' => '0.6', 'changefreq' => 'monthly'];
        $urls[] = ['url' => route('privacy'), 'priority' => '0.3', 'changefreq' => 'monthly'];

        // Articles
        $articles = Article::query()->published()->get();
        foreach ($articles as $article) {
            $urls[] = [
                'url' => route('articles.show', $article->slug),
                'priority' => '0.7',
                'changefreq' => 'weekly',
                'lastmod' => $article->getEffectiveUpdatedAt()->toAtomString(),
            ];
        }

        $xml = view('sitemap', compact('urls'))->render();

        return response($xml)->header('Content-Type', 'text/xml');
    }

    /**
     * Check if a 6-digit lottery number won any prize in a draw.
     */
    public function checkLottery(Request $request)
    {
        $request->validate([
            'number' => ['required', 'string', 'size:6', 'regex:/^[0-9]+$/'],
            'lottery_result_id' => ['required', 'integer', 'exists:lottery_results,id'],
        ], [
            'number.required' => 'กรุณากรอกเลขสลาก 6 หลัก',
            'number.size' => 'กรุณากรอกเลขสลากให้ครบ 6 หลัก',
            'number.regex' => 'กรุณากรอกเฉพาะตัวเลขเท่านั้น',
            'lottery_result_id.required' => 'ไม่พบข้อมูลการออกรางวัล',
            'lottery_result_id.exists' => 'ไม่พบข้อมูลการออกรางวัลในระบบ',
        ]);

        $number = $request->input('number');
        $result = LotteryResult::with('prizes')->findOrFail($request->input('lottery_result_id'));

        $prizes = $result->prizes;
        $matchedPrizes = [];

        $extractNumbers = static function (string $prizeNameNeedle, string $payloadKey, ?string $excludeNeedle = null) use ($prizes, $result): array {
            $fromPrizes = $prizes
                ->filter(function ($p) use ($prizeNameNeedle, $excludeNeedle): bool {
                    $name = (string) $p->prize_name;
                    if (! str_contains($name, $prizeNameNeedle)) {
                        return false;
                    }
                    if ($excludeNeedle !== null && str_contains($name, $excludeNeedle)) {
                        return false;
                    }
                    return true;
                })
                ->pluck('prize_number')
                ->map(fn ($num) => trim((string) $num))
                ->filter(fn (string $num) => $num !== '')
                ->all();

            $fromPayload = $result->extractPayloadPrizeNumbers($payloadKey);

            return array_values(array_unique(array_merge($fromPrizes, $fromPayload)));
        };

        // 1. รางวัลที่ 1
        $firstPrizes = $extractNumbers('รางวัลที่ 1', 'first', 'ข้างเคียง');
        $firstPrize = $firstPrizes[0] ?? null;
        if ($firstPrize && in_array($number, $firstPrizes, true)) {
            $matchedPrizes[] = [
                'name' => 'รางวัลที่ 1',
                'reward' => '6,000,000 บาท',
            ];
        }

        // 2. ข้างเคียงรางวัลที่ 1
        $nearNumbers = array_values(array_unique(array_merge(
            $extractNumbers('ข้างเคียง', 'near1'),
            LotteryResult::deriveNearFirstNumbers($firstPrize)
        )));
        if ($nearNumbers !== [] && in_array($number, $nearNumbers, true)) {
            $matchedPrizes[] = [
                'name' => 'รางวัลข้างเคียงรางวัลที่ 1',
                'reward' => '100,000 บาท',
            ];
        }

        // 3. รางวัลที่ 2 - 5 (6 หลักตรง)
        $exactSixDigitTiers = [
            ['needle' => 'รางวัลที่ 2', 'key' => 'second', 'reward' => '200,000 บาท'],
            ['needle' => 'รางวัลที่ 3', 'key' => 'third', 'reward' => '80,000 บาท'],
            ['needle' => 'รางวัลที่ 4', 'key' => 'fourth', 'reward' => '40,000 บาท'],
            ['needle' => 'รางวัลที่ 5', 'key' => 'fifth', 'reward' => '20,000 บาท'],
        ];
        foreach ($exactSixDigitTiers as $tier) {
            $tierNumbers = $extractNumbers($tier['needle'], $tier['key']);
            if ($tierNumbers !== [] && in_array($number, $tierNumbers, true)) {
                $matchedPrizes[] = [
                    'name' => $tier['needle'],
                    'reward' => $tier['reward'],
                ];
            }
        }

        // 4. เลขหน้า 3 ตัว
        $frontThree = $extractNumbers('เลขหน้า 3 ตัว', 'last3f');
        $inputFrontThree = substr($number, 0, 3);
        if (in_array($inputFrontThree, $frontThree, true)) {
            $matchedPrizes[] = [
                'name' => 'รางวัลเลขหน้า 3 ตัว',
                'reward' => '4,000 บาท',
            ];
        }

        // 5. เลขท้าย 3 ตัว
        $backThree = $extractNumbers('เลขท้าย 3 ตัว', 'last3b');
        $inputBackThree = substr($number, 3, 3);
        if (in_array($inputBackThree, $backThree, true)) {
            $matchedPrizes[] = [
                'name' => 'รางวัลเลขท้าย 3 ตัว',
                'reward' => '4,000 บาท',
            ];
        }

        // 6. เลขท้าย 2 ตัว
        $lastTwoNumbers = $extractNumbers('เลขท้าย 2 ตัว', 'last2');
        $inputLastTwo = substr($number, 4, 2);
        if (in_array($inputLastTwo, $lastTwoNumbers, true)) {
            $matchedPrizes[] = [
                'name' => 'รางวัลเลขท้าย 2 ตัว',
                'reward' => '2,000 บาท',
            ];
        }

        return response()->json([
            'number' => $number,
            'won' => count($matchedPrizes) > 0,
            'results' => $matchedPrizes,
        ]);
    }

    /**
     * Helper to resolve analysis phone
     */
    protected function resolveAnalysisPhone(Request $request): array
    {
        $phone = preg_replace('/\D+/', '', (string) $request->query('phone', '')) ?? '';

        if (strlen($phone) !== PhoneNumber::PHONE_NUMBER_LENGTH) {
            return [
                redirect()
                    ->route('home')
                    ->withInput(['phone' => $phone])
                    ->withErrors(['phone' => 'กรุณากรอกเบอร์มือถือให้ครบ 10 หลัก']),
                null,
            ];
        }

        return [null, $phone];
    }
}
