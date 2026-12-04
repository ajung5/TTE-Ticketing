<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ApplicantTicketReceived extends Mailable {
    public function __construct(public array $receipt) {}

    public function envelope(): Envelope {
        return new Envelope(
            subject: 'Permohonan TTE tercatat — ' . $this->receipt['ticket_number'],
        );
    }

    public function content(): Content {
        return new Content(
            view: 'mail.applicant-ticket-received',
            text: 'mail.applicant-ticket-received-text',
        );
    }
}
