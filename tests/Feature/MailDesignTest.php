<?php

namespace Tests\Feature;

use App\Mail\ConfirmSubscription;
use App\Mail\IncidentNotice;
use App\Models\Incident;
use App\Models\Service;
use App\Models\ServiceGroup;
use App\Models\Subscriber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MailDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_incident_notice_uses_the_status_page_design(): void
    {
        $group = ServiceGroup::query()->create([
            'name' => 'Web services',
            'sort_order' => 1,
        ]);
        $service = Service::query()->create([
            'service_group_id' => $group->id,
            'name' => 'CasePad',
            'kind' => 'http',
            'url' => 'https://casepad.cloud',
            'enabled' => true,
            'sort_order' => 1,
        ]);
        $incident = Incident::query()->create([
            'title' => 'OmniRecord slow',
            'body' => 'Pages are slow.',
            'status' => 'investigating',
            'impact' => 'degraded',
        ]);
        $incident->services()->sync([$service->id]);

        $mail = new IncidentNotice($incident, 'Pages are slow.', 'https://example.com/unsubscribe');

        $mail->assertSeeInHtml('omnirecord-horizontal.png');
        $mail->assertSeeInHtml('OmniRecord slow');
        $mail->assertSeeInHtml('Degraded Performance');
        $mail->assertSeeInHtml('Investigating');
        $mail->assertSeeInHtml('#fff6d8');
        $mail->assertSeeInHtml('CasePad');
        $mail->assertSeeInHtml('#c44e12');
        $mail->assertSeeInHtml('View this incident');
        $mail->assertSeeInHtml('https://example.com/unsubscribe');
        $mail->assertSeeInText('Pages are slow.');
    }

    public function test_confirmation_email_uses_the_status_page_design(): void
    {
        $subscriber = Subscriber::query()->create([
            'email' => 'reader@example.com',
        ]);

        $mail = new ConfirmSubscription($subscriber, 'https://example.com/confirm');

        $mail->assertSeeInHtml('Subscribe to updates');
        $mail->assertSeeInHtml('reader@example.com');
        $mail->assertSeeInHtml('#c44e12');
        $mail->assertSeeInHtml('Confirm subscription');
        $mail->assertSeeInHtml('https://example.com/confirm');
        $mail->assertSeeInText('reader@example.com');
    }
}
