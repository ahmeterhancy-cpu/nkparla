@extends('eposta.duzen')

@section('konu', 'Randevu talebiniz alındı')

@section('icerik')
    <h1 style="margin:0 0 6px; font-size:28px; font-weight:normal; color:#1c1a15;">Randevu talebiniz alındı</h1>

    <p style="margin:0 0 22px; font-family:Arial,Helvetica,sans-serif; font-size:14px; line-height:1.6; color:#554f44;">
        Merhaba {{ $randevu->ad }}, mağaza randevu talebinizi aldık. Ekibimiz sizi
        telefonla arayarak randevunuzu onaylayacak.
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
           style="border-top:1px solid #e6dfd0; border-bottom:1px solid #e6dfd0; font-family:Arial,Helvetica,sans-serif; font-size:14px; color:#1c1a15;">
        <tr><td style="padding:12px 0;">Tarih</td><td style="padding:12px 0; text-align:right;"><strong>{{ $randevu->tarih->translatedFormat('d F Y, l') }}</strong></td></tr>
        <tr><td style="padding:0 0 12px;">Saat</td><td style="padding:0 0 12px; text-align:right;"><strong>{{ $randevu->saat }}</strong></td></tr>
        <tr><td style="padding:0 0 12px;">Konu</td><td style="padding:0 0 12px; text-align:right;">{{ $randevu->konu_adi }}</td></tr>
        <tr><td style="padding:0 0 12px;">Adres</td><td style="padding:0 0 12px; text-align:right;">{{ config('shop.satici.adres') }}</td></tr>
    </table>

    <p style="margin:26px 0 0; font-family:Arial,Helvetica,sans-serif; font-size:12px; color:#8a8275;">
        Planınız değişirse {{ config('shop.satici.telefon') }} numarasından bize ulaşabilirsiniz.
    </p>
@endsection
