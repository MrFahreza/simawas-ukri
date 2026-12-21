<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PasswordBaruMail extends Mailable
{
    public function __construct(public string $passwordBaru) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Permintaan Atur Ulang Password Anda');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.password-baru');
    }
}
