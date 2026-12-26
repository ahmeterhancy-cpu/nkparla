<?php

namespace App\Mail;

use App\Models\Randevu;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Mağazaya: yeni prova randevusu talebi geldi. */
class RandevuTalebi extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Randevu $randevu) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Yeni randevu talebi — '.$this->randevu->tarih->format('d.m.Y').' '.$this->randevu->saat.' · '.$this->randevu->ad,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'eposta.randevu-talebi', with: ['randevu' => $this->randevu]);
    }
}
