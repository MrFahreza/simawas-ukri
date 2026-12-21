<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotifikasiAdminMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $periode) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Notifikasi: Perhitungan SAW Periode {$this->periode} Selesai");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.notifikasi-admin');
    }
}
