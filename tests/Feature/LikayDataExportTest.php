<?php

namespace Tests\Feature;

use App\Models\BookingActivityLog;
use App\Models\LikayBooking;
use App\Models\LikaySeat;
use App\Models\LikayZone;
use App\Models\User;
use App\Services\LikayDataExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class LikayDataExportTest extends TestCase
{
    use RefreshDatabase;

    private function likaySession(User $user): array
    {
        return ['likay_user_id' => $user->id];
    }

    public function test_guest_is_redirected_and_non_manager_is_forbidden(): void
    {
        $this->get(route('likay.export-data'))
            ->assertRedirect(route('likay.login'));

        $staff = User::factory()->create([
            'role'      => User::ROLE_LIKAY,
            'is_active' => true,
        ]);

        $this->withSession($this->likaySession($staff))
            ->get(route('likay.export-data'))
            ->assertForbidden();

        // Staff should not see the Export Data button on bookings page
        $this->withSession($this->likaySession($staff))
            ->get(route('likay.bookings'))
            ->assertOk()
            ->assertDontSee(route('likay.export-data'), false);
    }

    public function test_manager_can_export_all_likay_data_and_slips_as_zip(): void
    {
        Storage::fake('public');

        $manager = User::factory()->create([
            'role'      => User::ROLE_MANAGER,
            'is_active' => true,
            'name'      => 'อั้ม',
        ]);

        // Manager sees Export Data button on bookings page
        $this->withSession($this->likaySession($manager))
            ->get(route('likay.bookings'))
            ->assertOk()
            ->assertSee(route('likay.export-data'), false);

        // Create bookings with image slip, PDF slip, missing slip, unpaid, and sponsor
        $jpgBytes = "FAKE-JPG-BINARY-CONTENT-12345";
        $pdfBytes = "%PDF-1.4 FAKE-PDF-CONTENT-67890";
        Storage::disk('public')->put('likay-slips/test_slip_1.jpg', $jpgBytes);
        Storage::disk('public')->put('likay-slips/test_slip_2.pdf', $pdfBytes);

        $b1 = LikayBooking::create([
            'first_name'  => 'กาญจนา',
            'last_name'   => 'เกตานิรุท',
            'phone'       => '0889519443',
            'booker_name' => 'เลิศนารี น้อยบำรุง',
            'slip_path'   => 'likay-slips/test_slip_1.jpg',
            'total_price' => 3000,
            'is_sponsor'  => false,
            'is_unpaid'   => false,
        ]);
        LikaySeat::updateOrCreate(
            ['seat_key' => 'F_31'],
            ['is_booked' => true, 'booked_at' => now(), 'booking_id' => $b1->id]
        );

        $b2 = LikayBooking::create([
            'first_name'  => 'สมหญิง',
            'last_name'   => 'ใจดี',
            'phone'       => '0891112222',
            'booker_name' => 'อั้ม',
            'slip_path'   => 'likay-slips/test_slip_2.pdf',
            'total_price' => 2000,
            'is_sponsor'  => false,
            'is_unpaid'   => true,
        ]);
        LikaySeat::updateOrCreate(
            ['seat_key' => 'J_16'],
            ['is_booked' => true, 'booked_at' => now(), 'booking_id' => $b2->id]
        );

        $b3 = LikayBooking::create([
            'first_name'  => 'ผู้สนับสนุน',
            'last_name'   => '',
            'phone'       => '',
            'booker_name' => 'อั้ม',
            'slip_path'   => 'likay-slips/missing_file.jpg',
            'total_price' => 0,
            'is_sponsor'  => true,
            'is_unpaid'   => false,
        ]);
        LikaySeat::updateOrCreate(
            ['seat_key' => 'T_12'],
            ['is_booked' => true, 'booked_at' => now(), 'booking_id' => $b3->id]
        );

        // Activity logs: 1 likay, 1 suntaraporn (suntaraporn must NOT be exported)
        BookingActivityLog::create([
            'system'        => BookingActivityLog::SYSTEM_LIKAY,
            'action'        => BookingActivityLog::ACTION_BOOK,
            'actor_name'    => 'อั้ม',
            'booking_id'    => $b1->id,
            'seat_keys'     => ['F_31'],
            'customer_name' => 'กาญจนา เกตานิรุท',
            'phone'         => '0889519443',
            'total_price'   => 3000,
        ]);
        BookingActivityLog::create([
            'system'        => BookingActivityLog::SYSTEM_SUNTARAPORN,
            'action'        => BookingActivityLog::ACTION_BOOK,
            'actor_name'    => 'อั้ม',
            'booking_id'    => 999,
            'seat_keys'     => ['A_1'],
            'customer_name' => 'สุนทราภรณ์',
        ]);

        $response = $this->withSession($this->likaySession($manager))
            ->get(route('likay.export-data'));

        $response->assertOk();
        $this->assertStringContainsString('application/zip', (string) $response->headers->get('Content-Type'));

        $zipFile = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipFile) === true);

        $rawJson = $zip->getFromName('data.json');
        $this->assertNotFalse($rawJson);

        $data = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(LikayDataExportService::FORMAT, $data['format']);
        $this->assertSame(LikayDataExportService::VERSION, $data['version']);
        $this->assertSame(LikayZone::count(), count($data['zones']));
        $this->assertNotEmpty($data['row_zones']);
        $this->assertSame(2, $data['counts']['slips']);
        $this->assertSame(1, $data['counts']['missing_slips']);

        // Verify activity logs only contain likay
        $this->assertCount(1, $data['activity_logs']);
        $this->assertSame('likay', $data['activity_logs'][0]['system']);
        $this->assertSame(['F_31'], $data['activity_logs'][0]['seat_keys']);

        // Verify exported booking rows & slip binaries
        $byId = collect($data['bookings'])->keyBy('id');
        $this->assertTrue(isset($byId[$b1->id], $byId[$b2->id], $byId[$b3->id]));

        $this->assertSame($jpgBytes, $zip->getFromName($byId[$b1->id]['slip_zip_entry']));
        $this->assertSame($pdfBytes, $zip->getFromName($byId[$b2->id]['slip_zip_entry']));
        $this->assertTrue($byId[$b2->id]['is_unpaid']);
        $this->assertTrue($byId[$b3->id]['is_sponsor']);
        $this->assertNull($byId[$b3->id]['slip_zip_entry']);

        $zip->close();
        @unlink($zipFile);
    }

    public function test_artisan_likay_export_command_writes_zip_file(): void
    {
        Storage::fake('public');
        $outPath = sys_get_temp_dir() . '/test_likay_cmd_export_' . uniqid() . '.zip';

        try {
            $this->artisan('likay:export', ['output' => $outPath])
                ->assertExitCode(0);

            $this->assertFileExists($outPath);
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($outPath) === true);
            $this->assertNotFalse($zip->getFromName('data.json'));
            $zip->close();
        } finally {
            @unlink($outPath);
        }
    }
}
