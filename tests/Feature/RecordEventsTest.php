<?php

namespace Tests\Feature;

use App\Models\Check;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecordEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_are_stored_once_and_development_servers_are_ignored(): void
    {
        config([
            'status.events.token' => 'test-token',
            'status.events.url' => 'https://events.test/feed',
            'status.events.window_minutes' => 40,
        ]);

        $stamp = now('UTC')->format('Y-m-d H:i:s');

        Http::fake([
            'https://events.test/feed*' => Http::response([
                ['time_stamp' => $stamp, 'server' => 'casepad.cloud', 'event' => 're_service', 'value' => 1],
                ['time_stamp' => $stamp, 'server' => 'casepad.cloud', 'event' => 'cpu_free', 'value' => 9],
                ['time_stamp' => $stamp, 'server' => 'demo.example', 'event' => 're_service', 'value' => 1],
            ]),
        ]);

        $this->artisan('status:events')->assertSuccessful();
        $this->artisan('status:events')->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'test-token')
                && (int) $request['min'] === 40
                && ! array_key_exists('all', $request->data());
        });

        $remote = Service::query()->where('event', 're_service')->first();

        $this->assertSame(1, Check::query()->where('service_id', $remote->id)->count());
        $this->assertTrue(Check::query()->where('service_id', $remote->id)->first()->ok);
        $this->assertNull(Service::query()->where('event', 'cpu_free')->where('enabled', true)->first());
        $this->assertSame(1, Check::query()->count());
    }

    public function test_missing_token_does_not_call_the_feed(): void
    {
        config(['status.events.token' => '']);
        Http::fake();

        $this->artisan('status:events')->assertFailed();

        Http::assertNothingSent();
    }
}
