<?php

namespace App\Mail\Job;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Confirmación al candidato: su postulación fue recibida.
 */
class JobApplicationReceived extends Mailable
{
    use Queueable, SerializesModels;

    public object $application;

    public function __construct(array $application)
    {
        $this->application = (object) $application;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), config('mail.from.name')),
            subject: 'Recibimos tu postulación',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.jobs.application-received',
            with: [
                'application' => $this->application,
            ]
        );
    }
}
