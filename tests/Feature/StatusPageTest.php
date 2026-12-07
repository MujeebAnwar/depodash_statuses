<?php

namespace Tests\Feature;

use App\Mail\ConfirmSubscription;
use App\Mail\IncidentNotice;
use App\Models\Check;
use App\Models\Incident;
use App\Models\Service;
use App\Models\ServiceDay;
use App\Models\ServiceGroup;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StatusPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_board_hides_check_urls_and_shows_uptime(): void
    {
        $service = $this->service();
        $this->check($service, ok: true, latency: 120);
        ServiceDay::query()->create([
            'service_id' => $service->id,
            'day' => now()->toDateString(),
            'checks' => 1,
            'oks' => 1,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('All Systems Operational')
            ->assertSee('CasePad')
            ->assertSee('100.00% uptime')
            ->assertSee('Operational')
            ->assertSee('No incidents reported today.')
            ->assertDontSee('https://casepad.cloud');
    }

    public function test_background_services_show_process_outages(): void
    {
        $group = ServiceGroup::query()->create([
            'name' => 'OmniRecord',
            'sort_order' => 2,
        ]);

        $speech = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'Speech recognition',
            'kind' => 'event',
            'server' => 'live.depodash.com',
            'event' => 'speech_tunnel',
            'enabled' => true,
            'sort_order' => 1,
        ]);
        $conference = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'Live conference',
            'kind' => 'event',
            'server' => 'live.depodash.com',
            'event' => 'conf_service',
            'enabled' => true,
            'sort_order' => 2,
        ]);

        Check::query()->create([
            'service_id' => $speech->id,
            'checked_at' => now(),
            'ok' => true,
            'value' => 1,
        ]);
        Check::query()->create([
            'service_id' => $conference->id,
            'checked_at' => now(),
            'ok' => false,
            'value' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Speech recognition')
            ->assertSee('Operational')
            ->assertSee('Major Outage')
            ->assertSee('Live conference')
            ->assertDontSee('CPU')
            ->assertDontSee('Open jobs')
            ->assertDontSee('service_events.php');
    }

    public function test_one_failure_is_degraded_and_two_failures_are_a_major_outage(): void
    {
        $service = $this->service();
        $this->check($service, ok: false);

        $this->get('/')->assertSee('Degraded Performance')->assertDontSee('Major System Outage');

        $this->check($service, ok: false);

        $this->get('/')->assertSee('Major System Outage')->assertSee('Major Outage');
    }

    public function test_slow_success_is_degraded_but_still_counts_as_up(): void
    {
        $service = $this->service();
        $this->check($service, ok: true, latency: 9000);
        ServiceDay::query()->create([
            'service_id' => $service->id,
            'day' => now()->toDateString(),
            'checks' => 4,
            'oks' => 4,
        ]);

        $this->get('/')
            ->assertSee('Degraded Performance')
            ->assertSee('100.00% uptime');
    }

    public function test_open_incident_overrides_a_healthy_probe(): void
    {
        $service = $this->service();
        $this->check($service, ok: true, latency: 100);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.incidents.store'), [
            'title' => 'Scheduled database work',
            'body' => 'CasePad is in a maintenance window.',
            'impact' => 'maintenance',
            'status' => 'identified',
            'services' => [$service->id],
        ])->assertRedirect();

        $this->get('/')
            ->assertSee('Scheduled Maintenance')
            ->assertSee('Scheduled database work')
            ->assertSee('Identified')
            ->assertDontSee('https://casepad.cloud');

        $this->get('/history')->assertSee('Scheduled database work');
    }

    public function test_resolved_incident_stops_affecting_the_banner(): void
    {
        $service = $this->service();
        $this->check($service, ok: true, latency: 80);
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.incidents.store'), [
            'title' => 'API errors',
            'body' => 'Looking into errors.',
            'impact' => 'major',
            'status' => 'investigating',
            'services' => [$service->id],
        ]);

        $incident = Incident::query()->first();

        $this->actingAs($user)->post(route('admin.incidents.update', $incident), [
            'body' => 'Recovered.',
            'impact' => 'major',
            'status' => 'resolved',
        ])->assertRedirect();

        $this->get('/')->assertSee('All Systems Operational')->assertDontSee('Major System Outage');
        $this->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSeeInOrder(['Recovered.', 'Looking into errors.']);
    }

    public function test_update_can_keep_the_current_impact(): void
    {
        $service = $this->service();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.incidents.store'), [
            'title' => 'API errors',
            'body' => 'Looking into errors.',
            'impact' => 'major',
            'status' => 'investigating',
            'services' => [$service->id],
        ]);

        $incident = Incident::query()->first();

        $this->actingAs($user)->post(route('admin.incidents.update', $incident), [
            'body' => 'Still investigating.',
            'impact' => '',
            'status' => 'investigating',
        ])->assertRedirect();

        $this->assertSame('major', $incident->fresh()->impact);
    }

    public function test_subscribe_confirm_and_unsubscribe(): void
    {
        Mail::fake();

        $this->from('/')->post(route('subscribe.store'), [
            'email' => 'reader@example.com',
        ])->assertRedirect('/');

        $url = null;
        Mail::assertSent(ConfirmSubscription::class, function (ConfirmSubscription $mail) use (&$url) {
            $url = $mail->confirmUrl;

            return $mail->hasTo('reader@example.com');
        });

        $this->get($url)->assertOk()->assertSee('You are subscribed');
        $this->assertTrue(Subscriber::query()->first()->isActive());

        $this->from('/')->post(route('subscribe.store'), [
            'email' => 'reader@example.com',
        ])->assertRedirect('/')->assertSessionHas('status');

        Mail::assertSent(ConfirmSubscription::class, 1);
    }

    public function test_incident_emails_only_confirmed_subscribers(): void
    {
        Mail::fake();
        $service = $this->service();
        $user = User::factory()->create();
        Subscriber::query()->create([
            'email' => 'active@example.com',
            'confirmed_at' => now(),
        ]);
        Subscriber::query()->create([
            'email' => 'pending@example.com',
        ]);

        $this->actingAs($user)->post(route('admin.incidents.store'), [
            'title' => 'OmniRecord slow',
            'body' => 'Pages are slow.',
            'impact' => 'degraded',
            'status' => 'investigating',
            'services' => [$service->id],
        ])->assertRedirect();

        Mail::assertSent(IncidentNotice::class, fn (IncidentNotice $mail) => $mail->hasTo('active@example.com'));
        Mail::assertNotSent(IncidentNotice::class, fn (IncidentNotice $mail) => $mail->hasTo('pending@example.com'));
    }

    public function test_admin_can_resolve_an_open_incident_from_the_table(): void
    {
        Mail::fake();
        $service = $this->service();
        $this->check($service, ok: true, latency: 80);
        $user = User::factory()->create();
        Subscriber::query()->create([
            'email' => 'active@example.com',
            'confirmed_at' => now(),
        ]);

        $this->actingAs($user)->post(route('admin.incidents.store'), [
            'title' => 'API errors',
            'body' => 'Looking into errors.',
            'impact' => 'major',
            'status' => 'investigating',
            'services' => [$service->id],
        ]);

        $incident = Incident::query()->first();

        $this->actingAs($user)
            ->get(route('admin.incidents.index'))
            ->assertOk()
            ->assertSee('Resolve');

        $this->actingAs($user)
            ->post(route('admin.incidents.resolve', $incident))
            ->assertRedirect(route('admin.incidents.index'));

        $incident->refresh();
        $this->assertSame('resolved', $incident->status);
        $this->assertNotNull($incident->resolved_at);
        $this->assertSame('major', $incident->impact);
        $this->assertSame('This incident has been resolved.', $incident->updates()->first()->body);

        $this->get('/')
            ->assertSee('All Systems Operational')
            ->assertDontSee('Major System Outage');

        $this->actingAs($user)
            ->post(route('admin.incidents.resolve', $incident))
            ->assertRedirect(route('admin.incidents.index'));

        $this->assertSame(1, $incident->updates()->where('status', 'resolved')->count());
        Mail::assertSent(IncidentNotice::class, 2);
    }

    public function test_status_page_links_guests_to_admin_sign_in(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('admin.login'), false);
    }

    public function test_admin_incident_form_lists_services_by_group(): void
    {
        $service = $this->service();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.incidents.create'))
            ->assertOk()
            ->assertSee('Report incident')
            ->assertSee('Web services')
            ->assertSee($service->name)
            ->assertSee('Publish');
    }

    public function test_admin_login_is_required(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $user = User::factory()->create([
            'email' => 'admin@example.com',
        ]);

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->actingAs($user)->get(route('admin.subscribers.index'))->assertOk();
    }

    private function service(): Service
    {
        $group = ServiceGroup::query()->create([
            'name' => 'Web services',
            'sort_order' => 1,
        ]);

        return Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'CasePad',
            'url' => 'https://casepad.cloud',
            'enabled' => true,
            'sort_order' => 1,
        ]);
    }

    private function check(Service $service, bool $ok, ?int $latency = null): void
    {
        Check::query()->create([
            'service_id' => $service->id,
            'checked_at' => now(),
            'ok' => $ok,
            'http_status' => $ok ? 200 : 500,
            'latency_ms' => $latency,
        ]);
    }
}
