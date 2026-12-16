<?php

namespace Database\Seeders;

use App\Models\ArticlePlan;
use Illuminate\Database\Seeder;

/**
 * Seed article plans for Thai years 69–80 (Gregorian 2026–2037).
 *
 * Structure: template of ~5-6 items per month × 12 months × 12 years ≈ 792 items.
 * Festival dates use a fixed-date template (not lunar-accurate). Admin can adjust
 * individual items via the edit modal on /admin/articles.
 *
 * Run: php artisan db:seed --class=ArticlePlanSeeder
 */
class ArticlePlanSeeder extends Seeder
{
    public function run(): void
    {
        // Template: month => [[day, time, type, topic, is_lottery], ...]
        // {ty} = Thai year short (69, 70, ...)
        $templates = [
            1 => [
                [1,  '09:00', 'หวย/สำคัญ', 'วันขึ้นปีใหม่', true],
                [9,  '09:00', 'วันสำคัญ',  'วันเด็ก', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [23, '09:09', 'Evergreen',  '(อุดช่องว่างปลายเดือน)', false],
            ],
            2 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [6,  '09:00', 'วันมู',      'วันตรุษจีน', false],
                [14, '09:00', 'วันสำคัญ',  'วันวาเลนไทน์', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [21, '09:00', 'วันสำคัญ',  'วันมาฆบูชา', false],
                [26, '09:09', 'Evergreen',  '(อุดช่องว่างปลายเดือน)', false],
            ],
            3 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน - เดือนนี้ไม่มีเทศกาล)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [24, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
                [30, '09:09', 'Evergreen',  '(ปิดท้ายเดือน)', false],
            ],
            4 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [6,  '09:00', 'วันสำคัญ',  'วันจักรี', false],
                [13, '09:00', 'วันสำคัญ',  'วันสงกรานต์', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [24, '09:09', 'Evergreen',  '(อุดช่องว่างปลายเดือน)', false],
            ],
            5 => [
                [11, '09:00', 'วันสำคัญ',  'วันพืชมงคล', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย (สถิติ/วิเคราะห์)', true],
                [22, '09:09', 'Evergreen',  '(Pillar Content เติมช่องว่างปลายเดือน)', false],
                [27, '09:09', 'Evergreen',  '(Pillar Content เลี้ยงกระแสก่อนวันสำคัญ)', false],
                [31, '09:00', 'วันสำคัญ',  'วันวิสาขบูชา', false],
            ],
            6 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [21, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
                [26, '09:00', 'วันมู',      'วันสุนทรภู่', false],
            ],
            7 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [23, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
                [28, '09:00', 'วันสำคัญ',  'คอนเทนต์มงคลรวมใจ (ร.10)', false],
                [29, '09:00', 'วันสำคัญ',  'วันอาสาฬหบูชา', false],
            ],
            8 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [12, '09:00', 'วันสำคัญ',  'วันแม่', false],
                [15, '09:00', 'วันมู',      'วันคเณศจตุรถี', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [25, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
            ],
            9 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [21, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
                [25, '09:00', 'วันมู',      'วันไหว้พระจันทร์', false],
                [30, '09:09', 'Evergreen',  '(ปิดท้ายเดือน)', false],
            ],
            10 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [20, '09:00', 'วันมู',      'เทศกาลกินเจ', false],
                [23, '09:00', 'วันสำคัญ',  'วันปิยมหาราช', false],
            ],
            11 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [8,  '09:09', 'Evergreen',  '(คั่นกลางต้นเดือน)', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [24, '09:00', 'วันสำคัญ',  'วันลอยกระทง', false],
                [29, '09:09', 'Evergreen',  '(คั่นกลางปลายเดือน)', false],
            ],
            12 => [
                [1,  '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [5,  '09:00', 'วันสำคัญ',  'วันพ่อ', false],
                [10, '09:00', 'วันสำคัญ',  'วันรัฐธรรมนูญ', false],
                [16, '09:00', 'หวย',        'คอนเทนต์หวย', true],
                [24, '09:09', 'Evergreen',  '(คั่นกลางก่อนปีใหม่)', false],
                [31, '09:00', 'วันสำคัญ',  'วันสิ้นปี', false],
            ],
        ];

        // Generate for Thai years 69–80 (Gregorian 2026–2037)
        for ($year = 2026; $year <= 2037; $year++) {
            $ty = $year - 1957; // Thai year short: 2026 → 69, 2037 → 80

            for ($month = 1; $month <= 12; $month++) {
                foreach ($templates[$month] as [$day, $time, $type, $topicTpl, $isLottery]) {
                    if (!checkdate($month, $day, $year)) {
                        continue; // skip invalid dates (e.g. Feb 29 non-leap)
                    }

                    $topic = str_replace('{ty}', $ty, $topicTpl);
                    $date  = sprintf('%04d-%02d-%02d', $year, $month, $day);

                    // งวด 16 ธ.ค. 2569 เลื่อนออกรางวัลเป็น 17 ธ.ค. 2569 (วันหยุดราชการกรณีพิเศษ)
                    if ($isLottery && $date === '2026-12-16') {
                        $date = '2026-12-17';
                    }

                    ArticlePlan::updateOrCreate(
                        [
                            'publish_date' => $date,
                            'publish_time' => $time,
                            'topic' => $topic,
                        ],
                        [
                            'type' => $type,
                            'is_lottery' => $isLottery,
                        ]
                    );
                }
            }
        }
    }
}
