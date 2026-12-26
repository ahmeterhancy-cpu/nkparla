<?php

namespace App\Mail;

use App\Models\Randevu;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Müşteriye: randevu talebiniz alındı (henüz onay değil). */
class RandevuAlindi extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Randevu $randevu) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Randevu talebiniz alındı — '.config('shop.ad'));
    }

    public function content(): Content
    {
        return new Content(view: 'eposta.randevu-alindi', with: ['randevu' => $this->randevu]);
    }
}
