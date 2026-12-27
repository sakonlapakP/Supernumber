<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\FacebookPagePoster;
use App\Services\InstagramPoster;
use App\Services\LineNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::query();

        $selectedMonthPlan = $request->query('month_plan');
        if ($selectedMonthPlan) {
            $thaiMonthsReverse = [
                'มกราคม' => 1, 'กุมภาพันธ์' => 2, 'มีนาคม' => 3, 'เมษายน' => 4,
                'พฤษภาคม' => 5, 'มิถุนายน' => 6, 'กรกฎาคม' => 7, 'สิงหาคม' => 8,
                'กันยายน' => 9, 'ตุลาคม' => 10, 'พฤศจิกายน' => 11, 'ธันวาคม' => 12
            ];

            $parts = explode(' ', trim($selectedMonthPlan));
            if (count($parts) === 2) {
                $monthName = $parts[0];
                $yearShort = (int) $parts[1];
                
                if (isset($thaiMonthsReverse[$monthName])) {
                    $monthNum = $thaiMonthsReverse[$monthName];
                    // Flutter sends the last 2 digits of the Thai Buddhist Era year (e.g. "69" for BE 2569 = CE 2026).
                    // BE full year = 2500 + $yearShort (all current years are in the 2500s).
                    // CE year = BE - 543 = 2500 + $yearShort - 543 = $yearShort + 1957.
                    $yearFull = $yearShort + 1957;
                    
                    $query->whereMonth('published_at', $monthNum)
                          ->whereYear('published_at', $yearFull);
                }
            }
        }

        return $query->orderByRaw('COALESCE(published_at, created_at) DESC')
            ->paginate(20);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'meta_description' => 'nullable|string',
            'keywords' => 'nullable|string',
            'lsi_keywords' => 'nullable|string',
            'is_published' => 'boolean',
            'is_auto_post' => 'boolean',
            'is_auto_line_broadcast' => 'boolean',
            'is_auto_ig_post' => 'boolean',
            'ig_post_message' => 'nullable|string|max:' . Article::IG_CAPTION_MAX_LENGTH,
            'published_at' => 'nullable',
            'image_guidelines' => 'nullable|string', // รับเป็น JSON string จาก FormData
            'cover_landscape' => 'nullable|image|max:2048',
            'cover_square' => 'nullable|image|max:2048',
        ]);

        $data = $validated;
        unset($data['cover_landscape'], $data['cover_square']);
        
        if ($request->hasFile('cover_landscape')) {
            $data['cover_image_landscape_path'] = $request->file('cover_landscape')->store('articles', 'public');
            $data['cover_image_path'] = $data['cover_image_landscape_path']; // ใช้เป็นรูปหลักด้วย
        }

        if ($request->hasFile('cover_square')) {
            $data['cover_image_square_path'] = $request->file('cover_square')->store('articles', 'public');
        }
        
        if (isset($data['image_guidelines'])) {
            $data['image_guidelines'] = json_decode($data['image_guidelines'], true);
        }
        if (! empty($data['published_at'])) {
            if (is_numeric($data['published_at'])) {
                $data['published_at'] = \Illuminate\Support\Carbon::createFromTimestamp($data['published_at'])->timezone(config('app.timezone'));
            } else {
                $data['published_at'] = \Illuminate\Support\Carbon::parse($data['published_at'], 'Asia/Bangkok')->setTimezone(config('app.timezone'));
            }
        }
        $this->removeMissingArticleColumns($data);

        $article = Article::create([
            ...$data,
            'slug' => $this->uniqueArticleSlug($data['title']),
            'author_user_id' => $request->user()->id,
            'published_at' => $data['published_at'] ?? ($request->boolean('is_published') ? now() : null),
        ]);

        return response()->json($article, 201);
    }

    public function show(Article $article)
    {
        return $article;
    }

    public function previewUrl(Article $article): JsonResponse
    {
        $isCurrentlyPublic = $article->is_published 
            && $article->slug 
            && ($article->published_at === null || $article->published_at->lte(now('Asia/Bangkok')));

        $url = $isCurrentlyPublic
            ? route('articles.show', $article->slug)
            : URL::temporarySignedRoute(
                'articles.signed-preview',
                now()->addHours(24),
                ['article' => $article]
            );

        return response()->json(['url' => $url]);
    }

    public function share(Request $request, Article $article): JsonResponse
    {
        $validated = $request->validate([
            'platform' => ['required', 'string', 'in:facebook,instagram,line'],
        ]);

        if (! $article->is_published || ! $article->slug) {
            return response()->json([
                'message' => 'กรุณาเผยแพร่บทความก่อนแชร์',
            ], 422);
        }

        if ($validated['platform'] === 'facebook') {
            $result = app(FacebookPagePoster::class)->postArticle($article);

            if ($result['success'] ?? false) {
                return response()->json([
                    'message' => 'แชร์ไปที่ Facebook Page สำเร็จ',
                    'id' => $result['id'] ?? null,
                ]);
            }

            return response()->json([
                'message' => 'แชร์ไปที่ Facebook Page ไม่สำเร็จ',
                'error' => $result['error'] ?? 'Unknown Error',
            ], 422);
        }

        if ($validated['platform'] === 'instagram') {
            $result = app(InstagramPoster::class)->postArticle($article);

            if ($result['success'] ?? false) {
                if (Schema::hasColumn('articles', 'ig_posted_at') && $article->ig_posted_at === null) {
                    $article->forceFill(['ig_posted_at' => now('Asia/Bangkok')])->save();
                }

                return response()->json([
                    'message' => 'แชร์ไปที่ Instagram สำเร็จ',
                    'id' => $result['id'] ?? null,
                    'post_type' => $result['post_type'] ?? 'image',
                ]);
            }

            return response()->json([
                'message' => 'แชร์ไปที่ Instagram ไม่สำเร็จ',
                'error' => $result['error'] ?? 'Unknown Error',
            ], 422);
        }

        $messages = [];

        $imageUrl = $this->articleSquareImageUrl($article);
        if ($imageUrl !== null) {
            // LINE broadcasts prefer the square cover before text so the article appears as a visual card.
            $messages[] = [
                'type' => 'image',
                'originalContentUrl' => $imageUrl,
                'previewImageUrl' => $imageUrl,
            ];
        }

        $messages[] = [
            'type' => 'text',
            'text' => "บทความใหม่\n{$article->title}\n\nอ่านเพิ่มเติม: " . route('articles.show', $article->slug),
        ];

        $log = app(LineNotifier::class)->queueBroadcastMessages(
            'article_broadcast',
            $messages,
            $article
        );

        if ($log === null) {
            return response()->json([
                'message' => 'แชร์ไปที่ LINE ไม่สำเร็จ',
                'error' => 'LINE ยังไม่ได้ตั้งค่า หรือไม่สามารถบันทึกคิวส่งข้อความได้',
            ], 422);
        }

        if (Schema::hasColumn('articles', 'is_line_broadcasted')) {
            $article->forceFill(['is_line_broadcasted' => true])->save();
        }

        return response()->json(['message' => 'แชร์ไปที่ LINE สำเร็จ']);
    }

    public function update(Request $request, Article $article)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'excerpt' => 'nullable|string',
            'content' => 'required|string',
            'meta_description' => 'nullable|string',
            'keywords' => 'nullable|string',
            'lsi_keywords' => 'nullable|string',
            'is_published' => 'boolean',
            'is_auto_post' => 'boolean',
            'is_auto_line_broadcast' => 'boolean',
            'is_auto_ig_post' => 'boolean',
            'ig_post_message' => 'nullable|string|max:' . Article::IG_CAPTION_MAX_LENGTH,
            'published_at' => 'nullable',
            'image_guidelines' => 'nullable|string',
            'cover_landscape' => 'nullable|image|max:2048',
            'cover_square' => 'nullable|image|max:2048',
        ]);

        $data = $validated;
        unset($data['cover_landscape'], $data['cover_square']);

        if ($request->hasFile('cover_landscape')) {
            if ($article->cover_image_landscape_path) {
                Storage::disk('public')->delete($article->cover_image_landscape_path);
            }
            $data['cover_image_landscape_path'] = $request->file('cover_landscape')->store('articles', 'public');
            $data['cover_image_path'] = $data['cover_image_landscape_path'];
        }

        if ($request->hasFile('cover_square')) {
            if ($article->cover_image_square_path) {
                Storage::disk('public')->delete($article->cover_image_square_path);
            }
            $data['cover_image_square_path'] = $request->file('cover_square')->store('articles', 'public');
        }

        if (isset($data['image_guidelines'])) {
            $data['image_guidelines'] = json_decode($data['image_guidelines'], true);
        }
        if (! empty($data['published_at'])) {
            if (is_numeric($data['published_at'])) {
                $data['published_at'] = \Illuminate\Support\Carbon::createFromTimestamp($data['published_at'])->timezone(config('app.timezone'));
            } else {
                $data['published_at'] = \Illuminate\Support\Carbon::parse($data['published_at'], 'Asia/Bangkok')->setTimezone(config('app.timezone'));
            }
        }
        $this->removeMissingArticleColumns($data);

        if ($request->boolean('is_published') && !$article->is_published && !$request->published_at) {
            $data['published_at'] = now();
        }

        $article->update($data);

        return response()->json($article);
    }

    public function destroy(Article $article)
    {
        $pathsToDelete = array_filter(array_unique([
            $article->cover_image_path,
            $article->cover_image_landscape_path,
            $article->cover_image_square_path,
        ]));

        foreach ($pathsToDelete as $path) {
            Storage::disk('public')->delete($path);
        }

        $article->delete();
        return response()->json(['message' => 'Article deleted']);
    }

    private function removeMissingArticleColumns(array &$data): void
    {
        foreach (['image_guidelines'] as $column) {
            if (array_key_exists($column, $data) && ! $this->articleColumnExists($column)) {
                unset($data[$column]);
            }
        }
    }

    private function articleColumnExists(string $column): bool
    {
        static $columns = null;

        if ($columns === null) {
            $columns = array_flip(Schema::getColumnListing('articles'));
        }

        return isset($columns[$column]);
    }

    private function articleSquareImageUrl(Article $article): ?string
    {
        $candidates = array_filter([
            $article->cover_image_square_path,
            $article->cover_image_landscape_path,
        ]);

        foreach ($candidates as $path) {
            if (strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)) === 'svg') {
                continue;
            }

            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return null;
    }

    private function uniqueArticleSlug(string $value): string
    {
        return Article::buildUniqueSlug($value);
    }
}
