<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;

/**
 * Seed remaining 12 special days articles (3 already seeded)
 * Run: php artisan db:seed --class=AllSpecialDaysArticlesSeeder
 */
class AllSpecialDaysArticlesSeeder extends Seeder
{
    public function run(): void
    {
        $articles = [
            // ยังมีข้อมูลที่ต้องเพิ่มอีก 12 เรื่อง - ปล่อยไว้ชั่วคราว
        ];

        if (empty($articles)) {
            $this->command?->warn("⏳ Waiting for article data to be inserted manually");
            $this->command?->info("\nAlternative: Use tinker to insert articles individually");
            $this->command?->info("php artisan tinker");
            return;
        }

        foreach ($articles as $data) {
            Article::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $this->command?->info("✓ {$data['slug']}");
        }

        $this->command?->info("\n✅ All articles seeded successfully!");
    }
}
