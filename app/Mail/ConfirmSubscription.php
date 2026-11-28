<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ConfirmSubscription extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscriber $subscriber, public string $confirmUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirm your OmniRecord status subscription',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.confirm-subscription',
            text: 'mail.confirm-subscription-text',
        );
    }
}
