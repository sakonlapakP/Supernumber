<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const LEGACY_MIGRATIONS = [
        '2026_05_28_000010_create_suntaraporn_concert_tables',
        '2026_05_30_000001_create_suntaraporn_bookings_table',
        '2026_06_01_000001_update_suntaraporn_zone_prices_and_add_box',
        '2026_06_01_000002_create_likay_concert_tables',
        '2026_06_01_000003_fix_suntaraporn_band_prices',
        '2026_06_01_000004_set_vip_and_box_prices_to_zero',
        '2026_06_02_220000_book_likay_purple_zone_for_king_power',
        '2026_06_04_100001_create_likay_zones_table',
        '2026_06_04_100002_create_likay_row_zones_table',
        '2026_06_04_100003_create_suntaraporn_zones_table',
        '2026_06_04_100004_create_suntaraporn_row_zones_table',
        '2026_06_05_000001_add_show_date_to_suntaraporn',
        '2026_06_06_000001_create_booking_activity_logs_table',
        '2026_06_07_000001_widen_booking_activity_log_text_columns',
        '2026_06_07_000002_free_orphaned_suntaraporn_seats',
        '2026_06_08_000001_add_is_sponsor_to_bookings',
        '2026_06_08_000002_reassign_box_rows_to_green_zone',
        '2026_06_13_000001_add_is_unpaid_to_bookings',
    ];

    public function up(): void
    {
        // Drop tables in foreign-key-safe order
        Schema::dropIfExists('booking_activity_logs');

        Schema::dropIfExists('likay_row_zones');
        Schema::dropIfExists('likay_zones');
        Schema::dropIfExists('likay_zone_prices');
        Schema::dropIfExists('likay_seats');
        Schema::dropIfExists('likay_bookings');

        Schema::dropIfExists('suntaraporn_row_zones');
        Schema::dropIfExists('suntaraporn_zones');
        Schema::dropIfExists('suntaraporn_zone_prices');
        Schema::dropIfExists('suntaraporn_seats');
        Schema::dropIfExists('suntaraporn_bookings');

        // Remove users assigned exclusively to concert seating roles
        if (Schema::hasTable('users')) {
            $userIds = DB::table('users')
                ->whereIn('role', ['likay', 'suntaraporn'])
                ->pluck('id')
                ->all();

            if ($userIds !== []) {
                if (Schema::hasTable('personal_access_tokens')) {
                    DB::table('personal_access_tokens')
                        ->whereIn('tokenable_id', $userIds)
                        ->delete();
                }

                DB::table('users')
                    ->whereIn('id', $userIds)
                    ->delete();
            }
        }

        // Remove stale migration history entries for deleted concert migrations
        if (Schema::hasTable('migrations')) {
            DB::table('migrations')
                ->whereIn('migration', self::LEGACY_MIGRATIONS)
                ->delete();
        }

        // Delete uploaded payment slips on disk (both storage disk and public/storage fallback)
        foreach (['likay-slips', 'suntaraporn-slips'] as $dir) {
            try {
                if (Storage::disk('public')->exists($dir)) {
                    Storage::disk('public')->deleteDirectory($dir);
                }

                $publicStorageDir = public_path('storage/' . $dir);
                if (File::isDirectory($publicStorageDir)) {
                    File::deleteDirectory($publicStorageDir);
                }
            } catch (\Throwable) {
                // Ignore filesystem errors during migration
            }
        }

        // Clear concert-related cache entries
        foreach ([
            'likay_seats_map',
            'likay_row_zones',
            'likay_selecting_seats',
            'suntaraporn_seats_map',
            'suntaraporn_row_zones',
            'suntaraporn_selecting_seats',
            'suntaraporn_selecting_seats_2026-10-31',
            'suntaraporn_selecting_seats_2026-11-01',
        ] as $cacheKey) {
            try {
                Cache::forget($cacheKey);
            } catch (\Throwable) {
                // Ignore cache backend errors during migration
            }
        }
    }

    public function down(): void
    {
        // Permanent removal of concert seating tables and data; intentionally irreversible.
    }
};
