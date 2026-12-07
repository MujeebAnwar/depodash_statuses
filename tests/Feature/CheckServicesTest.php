<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Service;
use App\Models\ServiceDay;
use App\Models\ServiceGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_checks_roll_up_daily_uptime_and_purge_old_rows(): void
    {
        $group = ServiceGroup::query()->create(['name' => 'Web services', 'sort_order' => 1]);
        $up = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'CasePad',
            'url' => 'https://casepad.cloud',
            'enabled' => true,
            'sort_order' => 1,
        ]);
        $down = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'OmniRecord',
            'url' => 'https://live.depodash.com',
            'enabled' => true,
            'sort_order' => 2,
        ]);

        $event = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'Remote editing',
            'kind' => 'event',
            'server' => 'casepad.cloud',
            'event' => 're_service',
            'enabled' => true,
            'sort_order' => 3,
        ]);

        Check::query()->create([
            'service_id' => $up->id,
            'checked_at' => now()->subDays(91),
            'ok' => true,
            'http_status' => 200,
            'latency_ms' => 50,
        ]);
        ServiceDay::query()->create([
            'service_id' => $up->id,
            'day' => now()->subDays(91)->toDateString(),
            'checks' => 3,
            'oks' => 3,
        ]);

        Http::fake([
            'https://casepad.cloud*' => Http::response('ok', 200),
            'https://live.depodash.com*' => Http::response('down', 503),
        ]);

        $this->artisan('status:check')->assertSuccessful();

        $this->assertDatabaseHas('checks', [
            'service_id' => $up->id,
            'ok' => true,
            'http_status' => 200,
        ]);
        $this->assertDatabaseHas('checks', [
            'service_id' => $down->id,
            'ok' => false,
            'http_status' => 503,
        ]);
        $this->assertSame(1, ServiceDay::query()->where('service_id', $up->id)->whereDate('day', now()->toDateString())->value('oks'));
        $this->assertSame(0, ServiceDay::query()->where('service_id', $down->id)->whereDate('day', now()->toDateString())->value('oks'));
        $this->assertSame(1, ServiceDay::query()->where('service_id', $down->id)->whereDate('day', now()->toDateString())->value('checks'));
        $this->assertNull(Check::query()->where('checked_at', '<', now()->subDays(90))->first());
        $this->assertDatabaseHas('service_days', [
            'service_id' => $up->id,
            'checks' => 3,
            'oks' => 3,
        ]);
        $this->assertSame(0, Check::query()->where('service_id', $event->id)->count());
    }

    public function test_a_connection_blip_is_retried_and_a_successful_retry_counts_as_up(): void
    {
        $group = ServiceGroup::query()->create(['name' => 'Web services', 'sort_order' => 1]);
        Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'CasePad',
            'url' => 'https://casepad.cloud',
            'enabled' => true,
            'sort_order' => 1,
        ]);
        Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'OmniRecord',
            'url' => 'https://live.depodash.com',
            'enabled' => true,
            'sort_order' => 2,
        ]);

        Http::fake([
            'https://casepad.cloud*' => Http::sequence()
                ->pushFailedConnection()
                ->push('ok', 200),
            'https://live.depodash.com*' => Http::response('ok', 200),
        ]);

        $this->artisan('status:check')->assertSuccessful();

        $casepad = Check::query()->whereHas('service', fn ($query) => $query->where('name', 'CasePad'))->first();

        $this->assertTrue($casepad->ok);
        $this->assertSame(200, $casepad->http_status);
    }

    public function test_a_run_is_discarded_when_every_website_fails_to_connect(): void
    {
        $group = ServiceGroup::query()->create(['name' => 'Web services', 'sort_order' => 1]);
        Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'CasePad',
            'url' => 'https://casepad.cloud',
            'enabled' => true,
            'sort_order' => 1,
        ]);
        Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'OmniRecord',
            'url' => 'https://live.depodash.com',
            'enabled' => true,
            'sort_order' => 2,
        ]);

        Http::fake([
            'https://casepad.cloud*' => Http::failedConnection(),
            'https://live.depodash.com*' => Http::failedConnection(),
        ]);

        $this->artisan('status:check')->assertSuccessful();

        $this->assertSame(0, Check::query()->count());
    }
}
