<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SubmissionUpdateMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pemberitahuan layanan LPKA UMTAS');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.submission-update');
    }
}
