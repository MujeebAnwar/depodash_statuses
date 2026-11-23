<?php

namespace App\Services;

use App\Mail\ConfirmSubscription;
use App\Mail\IncidentNotice;
use App\Models\Incident;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SubscriberNotifier
{
    public function confirm(Subscriber $subscriber): void
    {
        $url = URL::temporarySignedRoute('subscribe.confirm', now()->addDays(7), $subscriber);

        Mail::to($subscriber->email)->send(new ConfirmSubscription($subscriber, $url));
    }

    public function incident(Incident $incident, string $message): void
    {
        $incident->loadMissing('services');

        Subscriber::query()->active()->orderBy('id')->each(function (Subscriber $subscriber) use ($incident, $message): void {
            try {
                $unsubscribe = URL::signedRoute('unsubscribe', $subscriber);
                Mail::to($subscriber->email)->send(new IncidentNotice($incident, $message, $unsubscribe));
            } catch (\Throwable $exception) {
                report($exception);
            }
        });
    }
}
