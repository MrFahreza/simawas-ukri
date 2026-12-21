<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HasilPeringatanMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nama,
        public array $kriteriaLemah,
        public array $penilaian,
        public string $periode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Peringatan Hasil Penilaian Kinerja Mahasiswa');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.hasil-peringatan');
    }
}
