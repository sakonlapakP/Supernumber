<?php

namespace App\Services;

use App\Models\BookingActivityLog;
use App\Models\LikayBooking;
use App\Models\LikaySeat;
use App\Models\LikayZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class LikayDataExportService
{
    public const FORMAT  = 'likay-data-export';
    public const VERSION = 1;

    /**
     * Export ข้อมูล Likay ทั้งหมด (โซน, แถว, การจอง, ที่นั่ง, ประวัติ, และไฟล์สลิปทั้งหมด) เป็นไฟล์ ZIP
     *
     * @return array{zip_path: string, counts: array<string, int>}
     */
    public function exportToZip(?string $destinationPath = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is required.');
        }

        if ($destinationPath !== null) {
            $zipPath = $destinationPath;
        } else {
            $base = tempnam(sys_get_temp_dir(), 'likay_export_');
            if ($base === false) {
                throw new RuntimeException('Unable to allocate temporary export file.');
            }
            @unlink($base);
            $zipPath = $base . '.zip';
        }

        $dir = dirname($zipPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("Unable to create export directory: {$dir}");
        }

        $zip = new ZipArchive();
        $openResult = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            throw new RuntimeException("Unable to create ZIP archive (code {$openResult}).");
        }

        try {
            $zones = LikayZone::orderBy('sort_order')->orderBy('id')->get()->map(fn (LikayZone $z) => [
                'slug'       => $z->slug,
                'label'      => $z->label,
                'color'      => $z->color,
                'price'      => (int) $z->price,
                'sort_order' => (int) $z->sort_order,
                'created_at' => $z->created_at?->toIso8601String(),
                'updated_at' => $z->updated_at?->toIso8601String(),
            ])->values()->all();

            $rowZones = DB::table('likay_row_zones')
                ->join('likay_zones', 'likay_row_zones.zone_id', '=', 'likay_zones.id')
                ->orderBy('likay_row_zones.row_key')
                ->select([
                    'likay_row_zones.row_key',
                    'likay_zones.slug as zone_slug',
                    'likay_row_zones.created_at',
                    'likay_row_zones.updated_at',
                ])
                ->get()
                ->map(fn ($r) => [
                    'row_key'    => (string) $r->row_key,
                    'zone_slug'  => (string) $r->zone_slug,
                    'created_at' => $r->created_at ? (string) $r->created_at : null,
                    'updated_at' => $r->updated_at ? (string) $r->updated_at : null,
                ])
                ->values()
                ->all();

            $disk = Storage::disk('public');
            $slipsIncluded = 0;
            $missingSlips  = 0;

            $bookings = [];
            foreach (LikayBooking::orderBy('id')->cursor() as $booking) {
                $slipZipEntry = null;
                $slipPath = $booking->slip_path ? trim((string) $booking->slip_path) : null;

                if ($slipPath !== null && $slipPath !== '') {
                    $resolved = $this->resolveSlipFile($disk, $slipPath);
                    if ($resolved !== null) {
                        $safeName = $this->sanitizeBasename(basename($slipPath));
                        $slipZipEntry = 'slips/' . $booking->id . '_' . $safeName;

                        if ($resolved['local_path'] !== null) {
                            $zip->addFile($resolved['local_path'], $slipZipEntry);
                        } else {
                            $zip->addFromString($slipZipEntry, (string) $resolved['contents']);
                        }

                        // รูปภาพและ PDF ถูกบีบอัดอยู่แล้ว ใช้ CM_STORE เพื่อความเร็วและลดการใช้ CPU/RAM
                        $zip->setCompressionName($slipZipEntry, ZipArchive::CM_STORE);
                        $slipsIncluded++;
                    } else {
                        $missingSlips++;
                    }
                }

                $bookings[] = [
                    'id'             => (int) $booking->id,
                    'first_name'     => (string) $booking->first_name,
                    'last_name'      => (string) $booking->last_name,
                    'phone'          => (string) $booking->phone,
                    'booker_name'    => (string) $booking->booker_name,
                    'slip_path'      => $slipPath,
                    'slip_zip_entry' => $slipZipEntry,
                    'total_price'    => (int) $booking->total_price,
                    'is_sponsor'     => (bool) $booking->is_sponsor,
                    'is_unpaid'      => (bool) $booking->is_unpaid,
                    'created_at'     => $booking->created_at?->toIso8601String(),
                    'updated_at'     => $booking->updated_at?->toIso8601String(),
                ];
            }

            $seats = LikaySeat::orderBy('id')->get()->map(fn (LikaySeat $s) => [
                'seat_key'   => (string) $s->seat_key,
                'is_booked'  => (bool) $s->is_booked,
                'booked_at'  => $s->booked_at?->toIso8601String(),
                'booking_id' => $s->booking_id !== null ? (int) $s->booking_id : null,
                'created_at' => $s->created_at?->toIso8601String(),
                'updated_at' => $s->updated_at?->toIso8601String(),
            ])->values()->all();

            $activityLogs = BookingActivityLog::where('system', BookingActivityLog::SYSTEM_LIKAY)
                ->orderBy('id')
                ->get()
                ->map(fn (BookingActivityLog $log) => [
                    'system'        => BookingActivityLog::SYSTEM_LIKAY,
                    'action'        => (string) $log->action,
                    'show_date'     => $log->show_date?->format('Y-m-d'),
                    'actor_name'    => (string) $log->actor_name,
                    'booking_id'    => $log->booking_id !== null ? (int) $log->booking_id : null,
                    'seat_keys'     => $log->seat_keys,
                    'customer_name' => $log->customer_name,
                    'phone'         => $log->phone,
                    'total_price'   => $log->total_price !== null ? (int) $log->total_price : null,
                    'search_query'  => $log->search_query,
                    'created_at'    => $log->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();

            $counts = [
                'zones'         => count($zones),
                'row_zones'     => count($rowZones),
                'bookings'      => count($bookings),
                'seats'         => count($seats),
                'activity_logs' => count($activityLogs),
                'slips'         => $slipsIncluded,
                'missing_slips' => $missingSlips,
            ];

            $payload = [
                'format'        => self::FORMAT,
                'version'       => self::VERSION,
                'exported_at'   => now()->toIso8601String(),
                'source'        => 'supernumber',
                'counts'        => $counts,
                'zones'         => $zones,
                'row_zones'     => $rowZones,
                'bookings'      => $bookings,
                'seats'         => $seats,
                'activity_logs' => $activityLogs,
            ];

            $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            $zip->addFromString('data.json', $json);

            if (!$zip->close()) {
                throw new RuntimeException('Failed to finalize ZIP archive.');
            }

            return [
                'zip_path' => $zipPath,
                'counts'   => $counts,
            ];
        } catch (\Throwable $e) {
            $zip->close();
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
            throw $e;
        }
    }

    /**
     * ค้นหาไฟล์สลิปจาก public disk (หรือ fallback จาก public/storage กรณีไม่ได้ symlink)
     *
     * @return array{local_path: ?string, contents: ?string}|null
     */
    private function resolveSlipFile($disk, string $slipPath): ?array
    {
        $normalized = ltrim(str_replace('\\', '/', $slipPath), '/');
        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            return null;
        }

        if ($disk->exists($normalized)) {
            $localPath = $disk->path($normalized);
            if (is_string($localPath) && is_file($localPath) && is_readable($localPath)) {
                return ['local_path' => $localPath, 'contents' => null];
            }

            return ['local_path' => null, 'contents' => $disk->get($normalized)];
        }

        $publicFallback = public_path('storage/' . $normalized);
        if (is_file($publicFallback) && is_readable($publicFallback)) {
            return ['local_path' => $publicFallback, 'contents' => null];
        }

        return null;
    }

    private function sanitizeBasename(string $basename): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', $basename) ?? '';
        $clean = ltrim($clean, '.');

        return $clean !== '' ? $clean : 'slip.bin';
    }
}
