@extends('eposta.duzen')

@section('konu', 'Yeni randevu talebi')

@section('icerik')
    <h1 style="margin:0 0 6px; font-size:28px; font-weight:normal; color:#1c1a15;">Yeni randevu talebi</h1>

    <p style="margin:0 0 22px; font-family:Arial,Helvetica,sans-serif; font-size:14px; color:#554f44;">
        <strong style="color:#1c1a15;">{{ $randevu->tarih->translatedFormat('d F Y, l') }} · {{ $randevu->saat }}</strong>
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"
           style="border-top:1px solid #e6dfd0; border-bottom:1px solid #e6dfd0; font-family:Arial,Helvetica,sans-serif; font-size:14px; color:#1c1a15;">
        <tr><td style="padding:10px 0;">Ad soyad</td><td style="padding:10px 0; text-align:right;"><strong>{{ $randevu->ad }}</strong></td></tr>
        <tr><td style="padding:0 0 10px;">Telefon</td><td style="padding:0 0 10px; text-align:right;">{{ $randevu->telefon }}</td></tr>
        @if ($randevu->eposta)
            <tr><td style="padding:0 0 10px;">E-posta</td><td style="padding:0 0 10px; text-align:right;">{{ $randevu->eposta }}</td></tr>
        @endif
        <tr><td style="padding:0 0 10px;">Konu</td><td style="padding:0 0 10px; text-align:right;">{{ $randevu->konu_adi }}</td></tr>
        <tr><td style="padding:0 0 10px;">Kişi sayısı</td><td style="padding:0 0 10px; text-align:right;">{{ $randevu->kisi_sayisi }}</td></tr>
        @if ($randevu->not)
            <tr><td style="padding:0 0 10px; vertical-align:top;">Not</td><td style="padding:0 0 10px; text-align:right;">{{ $randevu->not }}</td></tr>
        @endif
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:28px 0 0;">
        <tr>
            <td style="background:#1c1a15;">
                <a href="{{ url('/admin/randevular') }}"
                   style="display:inline-block; padding:15px 30px; color:#ffffff; text-decoration:none; font-family:Arial,Helvetica,sans-serif; font-size:12px; letter-spacing:2px; text-transform:uppercase;">
                    Panelde aç
                </a>
            </td>
        </tr>
    </table>
@endsection
