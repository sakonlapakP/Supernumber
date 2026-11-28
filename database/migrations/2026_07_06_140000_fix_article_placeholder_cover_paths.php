<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Holiday/seeded articles stored cover paths like
 * "images/squae article template.PNG", but article pages render covers via
 * asset('storage/' . path) — i.e. the public disk — where those files never
 * existed (they ship in public/images/). The spaces in the filenames also
 * produce un-encoded og:image URLs that some crawlers reject.
 *
 * This migration copies the template + holiday PNGs onto the public disk under
 * space-free names and repoints existing article rows at them. Rows are updated
 * via the query builder on purpose: model events must not fire, so
 * content_updated_at (public listing order) stays untouched.
 */
return new class extends Migration
{
    private const RENAMES = [
        'images/squae article template.PNG' => 'images/article-template-square.png',
        'images/landscape article template.PNG' => 'images/article-template-landscape.png',
    ];

    private const COVER_COLUMNS = ['cover_image_path', 'cover_image_square_path', 'cover_image_landscape_path'];

    public function up(): void
    {
        $copies = [
            'images/article-template-square.png' => public_path('images/squae article template.PNG'),
            'images/article-template-landscape.png' => public_path('images/landscape article template.PNG'),
        ];

        // Holiday-specific covers (e.g. images/songkran_square.png) are referenced
        // flat under images/ by HolidayArticlesSeeder — make those resolve too.
        foreach (glob(public_path('images/holidays/*.png')) ?: [] as $holidayImage) {
            $copies['images/' . basename($holidayImage)] = $holidayImage;
        }

        foreach ($copies as $target => $source) {
            if (is_file($source) && ! Storage::disk('public')->exists($target)) {
                Storage::disk('public')->put($target, (string) file_get_contents($source));
            }
        }

        foreach (self::COVER_COLUMNS as $column) {
            foreach (self::RENAMES as $old => $new) {
                DB::table('articles')->where($column, $old)->update([$column => $new]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::COVER_COLUMNS as $column) {
            foreach (self::RENAMES as $old => $new) {
                DB::table('articles')->where($column, $new)->update([$column => $old]);
            }
        }
        // Copied files are left in place — they are harmless and other rows may
        // already reference them.
    }
};
