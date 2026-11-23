<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Services\SubscriberNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function store(Request $request, SubscriberNotifier $notifier): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower($data['email']);
        $subscriber = Subscriber::query()->firstOrCreate(['email' => $email]);

        if ($subscriber->isActive()) {
            return back()->with('status', 'You are already subscribed to status updates.');
        }

        $notifier->confirm($subscriber);

        return back()->with('status', 'Check your email to confirm the subscription.');
    }

    public function confirm(Subscriber $subscriber): View
    {
        $subscriber->forceFill([
            'confirmed_at' => $subscriber->confirmed_at ?? now(),
            'unsubscribed_at' => null,
        ])->save();

        return view('status.confirmed');
    }

    public function unsubscribe(Subscriber $subscriber): View
    {
        $subscriber->forceFill([
            'unsubscribed_at' => now(),
        ])->save();

        return view('status.unsubscribed');
    }
}
