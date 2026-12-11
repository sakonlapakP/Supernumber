<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleRecommendedNumbersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_normalizes_included_and_excluded_numbers(): void
    {
        $normalized = Article::normalizeRecommendedNumberGroups([
            [
                'title' => 'สุขภาพแข็งแรง',
                'numbers' => '156, 651, 156',
                'excluded_numbers' => '0, 7, 13, 7, 37',
            ],
            [
                'title' => 'ห้ามมีเลขเสียอย่างเดียว',
                'numbers' => '',
                'excluded_numbers' => ['0', '8', '00'],
            ],
        ]);

        $this->assertSame([
            [
                'title' => 'สุขภาพแข็งแรง',
                'numbers' => ['156', '651'],
                'excluded_numbers' => ['0', '7', '13', '37'],
            ],
            [
                'title' => 'ห้ามมีเลขเสียอย่างเดียว',
                'numbers' => [],
                'excluded_numbers' => ['0', '8', '00'],
            ],
        ], $normalized);
    }

    public function test_it_excludes_digits_and_pairs_only_in_the_last_seven_digits(): void
    {
        // Should be INCLUDED: prefix has 0 and 7, but last 7 digits (1564561) have no 0, 7, or 13
        PhoneNumber::create([
            'phone_number' => '0871564561',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        // Should be INCLUDED: "13" spans prefix-end (081) and 4th digit (3), NOT inside last 7 digits (3156456)
        PhoneNumber::create([
            'phone_number' => '0813156456',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        // Should be EXCLUDED: last 7 digits (1567456) contain "7"
        PhoneNumber::create([
            'phone_number' => '0641567456',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        // Should be EXCLUDED: last 7 digits (1560456) contain "0"
        PhoneNumber::create([
            'phone_number' => '0641560456',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        // Should be EXCLUDED: last 7 digits (1561356) contain "13"
        PhoneNumber::create([
            'phone_number' => '0641561356',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $article = new Article([
            'title' => 'บทความทดสอบ',
            'slug' => 'test-article-excluded-numbers',
            'recommended_number_groups' => [
                [
                    'title' => 'สุขภาพแข็งแรง',
                    'numbers' => ['156'],
                    'excluded_numbers' => ['0', '7', '13'],
                ],
            ],
        ]);

        $resolved = $article->resolveRecommendedNumberGroups(8);

        $this->assertCount(1, $resolved);
        $this->assertSame(['0', '7', '13'], $resolved[0]['excluded_patterns']);

        $matchedPhones = $resolved[0]['numbers']->pluck('phone_number')->sort()->values()->all();
        $this->assertSame(['0813156456', '0871564561'], $matchedPhones);
    }

    public function test_article_renders_custom_recommended_numbers_heading_or_default(): void
    {
        PhoneNumber::create([
            'phone_number' => '0891564561',
            'network_code' => 'true_dtac',
            'plan_name' => 'Promo A',
            'sale_price' => 1990,
            'status' => PhoneNumber::STATUS_ACTIVE,
        ]);

        $customArticle = Article::create([
            'title' => 'บทความสุขภาพคุณพ่อ',
            'slug' => 'custom-heading-article-test',
            'content' => '<p>เนื้อหาทดสอบ</p>',
            'recommended_numbers_heading' => 'เบอร์แนะนำสำหรับสุขภาพคุณพ่อ',
            'recommended_number_groups' => [
                ['title' => 'สุขภาพแข็งแรง', 'numbers' => ['156']],
            ],
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->get(route('articles.show', $customArticle->slug))
            ->assertOk()
            ->assertSee('เบอร์แนะนำสำหรับสุขภาพคุณพ่อ')
            ->assertDontSee('เบอร์มงคลแนะนำสำหรับคุณ');

        $defaultArticle = Article::create([
            'title' => 'บทความค่าเริ่มต้น',
            'slug' => 'default-heading-article-test',
            'content' => '<p>เนื้อหาทดสอบ</p>',
            'recommended_numbers_heading' => null,
            'recommended_number_groups' => [
                ['title' => 'สุขภาพแข็งแรง', 'numbers' => ['156']],
            ],
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $this->get(route('articles.show', $defaultArticle->slug))
            ->assertOk()
            ->assertSee('เบอร์มงคลแนะนำสำหรับคุณ');
    }
}
