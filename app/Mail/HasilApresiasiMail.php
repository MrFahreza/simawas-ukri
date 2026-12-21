<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class HasilApresiasiMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array{keaktifan_organisasi: float, ipk: float, persentase_kehadiran: float}  $penilaian
     */
    public function __construct(
        public string $nama,
        public array $penilaian,
        public string $periode,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Informasi Hasil Penilaian Kinerja Mahasiswa');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.hasil-apresiasi');
    }
}
