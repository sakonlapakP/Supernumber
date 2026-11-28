<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CronScheduleRunEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // schedule:run may execute due commands (publish/lottery/line-retry)
        // during the test — make sure none of them can reach the network.
        Http::fake();
    }

    public function test_it_rejects_an_invalid_secret(): void
    {
        config(['app.cron_secret' => 'top-secret']);

        $this->get('/cron/schedule-run/wrong-secret')->assertStatus(403);
    }

    public function test_it_rejects_when_no_secret_is_configured(): void
    {
        config(['app.cron_secret' => '']);

        $this->get('/cron/schedule-run/anything')->assertStatus(403);
    }

    public function test_it_runs_the_scheduler_with_a_valid_secret(): void
    {
        config(['app.cron_secret' => 'top-secret']);

        $this->get('/cron/schedule-run/top-secret')
            ->assertOk()
            ->assertJson(['status' => 'success'])
            ->assertJsonStructure(['status', 'output', 'storage_link_ok', 'server_time']);
    }
}
