<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\ArticlePlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ScheduleUnscheduledArticles2027Seeder extends Seeder
{
    /**
     * Target 2027 (BE 2570) publish schedule for the 8 previously undated articles.
     *
     * Fixed holidays are placed on their exact Buddhist-calendar date; general and
     * seasonal articles are distributed across open 2027 Evergreen ArticlePlan slots.
     *
     * @return array<string, array{published_at: string, date: string, time: string, type: string, create_plan_if_missing: bool}>
     */
    public static function scheduleMap(): array
    {
        return [
            'love-success-vs-heartbreak-36-63-03-30-02-20' => [
                'published_at' => '2027-02-26 09:09:00',
                'date' => '2027-02-26',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            'analyze-phone-number-accurate-supernumber' => [
                'published_at' => '2027-03-08 09:09:00',
                'date' => '2027-03-08',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            'bad-numbers-broke-and-heartbroken-27-72-38-83' => [
                'published_at' => '2027-03-24 09:09:00',
                'date' => '2027-03-24',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            'gossip-betrayal-numbers-18-81' => [
                'published_at' => '2027-04-24 09:09:00',
                'date' => '2027-04-24',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            'world-famous-cursed-numbers' => [
                'published_at' => '2027-05-22 09:09:00',
                'date' => '2027-05-22',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            'accident-numbers-37-73-travel-safety' => [
                'published_at' => '2027-06-08 09:09:00',
                'date' => '2027-06-08',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
            // Asalha Bucha Day 2570 = Sunday 18 July 2027 (afternoon slot alongside primary holiday post at 09:09).
            'asalha-bucha-day-auspicious-numbers' => [
                'published_at' => '2027-07-18 15:09:00',
                'date' => '2027-07-18',
                'time' => '15:09',
                'type' => 'วันสำคัญ',
                'create_plan_if_missing' => true,
            ],
            // Pre-Mother's Day gift guide placed on the open early-August slot (4 days before 12 August).
            'good-numbers-for-mom' => [
                'published_at' => '2027-08-08 09:09:00',
                'date' => '2027-08-08',
                'time' => '09:09',
                'type' => 'Evergreen',
                'create_plan_if_missing' => false,
            ],
        ];
    }

    public function run(): void
    {
        if (! Schema::hasTable('articles')) {
            return;
        }

        $hasPlansTable = Schema::hasTable('article_plans');
        $hasPlanArticleId = $hasPlansTable && Schema::hasColumn('article_plans', 'article_id');
        $hasPlanStatus = $hasPlansTable && Schema::hasColumn('article_plans', 'status');

        foreach (self::scheduleMap() as $slug => $slot) {
            $article = Article::query()->where('slug', $slug)->first();
            if (! $article) {
                continue;
            }

            if ($article->published_at === null) {
                $article->published_at = Carbon::parse($slot['published_at'], 'Asia/Bangkok');
                $article->save();
            }

            if (! $hasPlansTable || ! $hasPlanArticleId) {
                continue;
            }

            $alreadyLinked = ArticlePlan::query()
                ->where('article_id', $article->id)
                ->exists();

            if ($alreadyLinked) {
                continue;
            }

            $openPlan = ArticlePlan::query()
                ->whereDate('publish_date', $slot['date'])
                ->where('is_lottery', false)
                ->whereNull('article_id')
                ->orderBy('id')
                ->first();

            if ($openPlan) {
                $updateData = [
                    'publish_time' => $slot['time'],
                    'topic' => $article->title,
                    'article_id' => $article->id,
                ];
                if ($hasPlanStatus) {
                    $updateData['status'] = ArticlePlan::STATUS_DONE;
                }
                $openPlan->update($updateData);
                continue;
            }

            if ($slot['create_plan_if_missing']) {
                $createData = [
                    'publish_date' => $slot['date'],
                    'publish_time' => $slot['time'],
                    'type' => $slot['type'],
                    'topic' => $article->title,
                    'is_lottery' => false,
                    'article_id' => $article->id,
                ];
                if ($hasPlanStatus) {
                    $createData['status'] = ArticlePlan::STATUS_DONE;
                }
                ArticlePlan::query()->create($createData);
            }
        }
    }
}
