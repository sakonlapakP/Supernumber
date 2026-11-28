<?php

namespace App\Console\Commands;

use App\Services\LikayDataExportService;
use Illuminate\Console\Command;

class ExportLikayDataCommand extends Command
{
    protected $signature = 'likay:export {output? : Path to output .zip file}';

    protected $description = 'Export all Likay Live At The Theater data (bookings, seats, zones, logs, and payment slips) into a ZIP archive';

    public function handle(LikayDataExportService $service): int
    {
        $output = $this->argument('output')
            ?: storage_path('app/likay-data-' . now()->format('Y-m-d-His') . '.zip');

        $result = $service->exportToZip($output);
        $c = $result['counts'];

        $this->info('Exported Likay data to: ' . $result['zip_path']);
        $this->line(sprintf(
            'Zones: %d | Row zones: %d | Bookings: %d | Seats: %d | Logs: %d | Slips: %d (missing: %d)',
            $c['zones'],
            $c['row_zones'],
            $c['bookings'],
            $c['seats'],
            $c['activity_logs'],
            $c['slips'],
            $c['missing_slips'],
        ));

        return self::SUCCESS;
    }
}
