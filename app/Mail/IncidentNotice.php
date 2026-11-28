<?php

namespace App\Mail;

use App\Models\Incident;
use App\Support\StatusState;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IncidentNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Incident $incident,
        public string $messageBody,
        public string $unsubscribeUrl,
    ) {}

    public function envelope(): Envelope
    {
        $status = StatusState::INCIDENT_STATUS[$this->incident->status] ?? $this->incident->status;

        return new Envelope(
            subject: '[OmniRecord] '.$status.': '.$this->incident->title,
        );
    }

    public function content(): Content
    {
        $this->incident->loadMissing('services');

        return new Content(
            view: 'mail.incident-notice',
            text: 'mail.incident-notice-text',
        );
    }
}
