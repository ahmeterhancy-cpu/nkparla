@extends('layout.vitrin')

@section('baslik', 'İletişim — ' . config('shop.ad'))
@section('aciklama', 'PARLA NK mağaza adresi, telefon ve WhatsApp. Mağazadan teslim alabilir ya da kargo ile sipariş verebilirsiniz.')

@section('icerik')
@include('vitrin.parca.sayfa-basi', ['baslik' => 'İletişim'])

@php
    $adres = config('shop.satici.adres');
    $telefon = config('shop.satici.telefon');
    $eposta = config('shop.satici.eposta');
    $saatler = config('shop.iletisim.calisma_saatleri');
    $wa = \App\Support\Iletisim::whatsappBaglanti();
    $waGosterim = \App\Support\Iletisim::whatsappGosterim();
    $esik = (float) config('shop.kargo.ucretsiz_esigi');
@endphp

<div class="kap iletisim-sayfa">

    <div class="iletisim-duzen">

        {{-- Sol: ulaşma yolları --}}
        <div class="iletisim-kanallar">
            <p class="iletisim-giris">
                Beden, stok ve teslimat sorularınız için en hızlı yanıtı
                WhatsApp’tan alırsınız.
            </p>

            @if ($wa)
                <div class="iletisim-kart">
                    <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'destek'])</span>
                    <div>
                        <h2>WhatsApp</h2>
                        <p><a href="{{ $wa }}" target="_blank" rel="noopener noreferrer">{{ $waGosterim }}</a></p>
                        <p class="iletisim-not">Mesajınıza en kısa sürede dönüş yapılır.</p>
                    </div>
                </div>
            @endif

            @if ($telefon)
                <div class="iletisim-kart">
                    <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'telefon'])</span>
                    <div>
                        <h2>Telefon</h2>
                        <p><a href="tel:{{ preg_replace('/\D/', '', $telefon) }}">{{ $telefon }}</a></p>
                    </div>
                </div>
            @endif

            @if ($eposta)
                <div class="iletisim-kart">
                    <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'eposta'])</span>
                    <div>
                        <h2>E-posta</h2>
                        <p><a href="mailto:{{ $eposta }}">{{ $eposta }}</a></p>
                    </div>
                </div>
            @endif

            @if ($saatler)
                <div class="iletisim-kart">
                    <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'saat'])</span>
                    <div>
                        <h2>Çalışma saatleri</h2>
                        <p>{{ $saatler }}</p>
                    </div>
                </div>
            @endif

            @if (config('shop.sosyal.instagram'))
                <div class="iletisim-kart">
                    <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'instagram'])</span>
                    <div>
                        <h2>Instagram</h2>
                        <p>
                            <a href="https://instagram.com/{{ config('shop.sosyal.instagram') }}"
                               rel="noopener noreferrer" target="_blank">
                                &#64;{{ config('shop.sosyal.instagram') }}
                            </a>
                        </p>
                    </div>
                </div>
            @endif
        </div>

        {{-- Sağ: mağaza ve harita --}}
        <div class="iletisim-online">
            <span class="iletisim-ikon">@include('vitrin.parca.ikon', ['ad' => 'konum'])</span>
            <h2>Mağazamız</h2>
            <p>{{ $adres }}</p>
            @if ($adres)
                <iframe class="iletisim-harita" title="Mağaza haritası" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps?q={{ rawurlencode($adres) }}&amp;output=embed"></iframe>
                <p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($adres) }}" target="_blank" rel="noopener noreferrer">Yol tarifi al</a></p>
            @endif
            <ul>
                <li>Siparişinizi mağazadan teslim alabilirsiniz</li>
                <li>Türkiye’nin her yerine kargo</li>
                @if ($esik > 0)
                    <li>{{ number_format($esik, 0, ',', '.') }} TL ve üzeri siparişlerde kargo ücretsiz</li>
                @endif
            </ul>
            <a class="dugme" href="{{ url('/koleksiyonlar') }}">Alışverişe başla</a>
        </div>
    </div>

    {{-- Sipariş sorularını doğru yere yönlendir --}}
    <div class="iletisim-yonlendirme">
        <a class="yonlendirme-kart" href="{{ route('order.lookup.form') }}">
            <span>Siparişimi sorgula</span>
            <small>Sipariş numarası ve e-posta ile durumu görün.</small>
        </a>
        <a class="yonlendirme-kart" href="{{ url('/sayfa/iade-degisim') }}">
            <span>İade ve değişim</span>
            <small>Beden tutmadıysa nasıl ilerleyeceğinizi anlatır.</small>
        </a>
        <a class="yonlendirme-kart" href="{{ url('/sayfa/mesafeli-satis') }}">
            <span>Mesafeli satış sözleşmesi</span>
            <small>Satış koşulları ve cayma hakkı.</small>
        </a>
    </div>

    @if (config('shop.satici.unvan') || $adres)
        <div class="iletisim-satici">
            <h2>Satıcı bilgileri</h2>
            <p>
                @if (config('shop.satici.unvan'))
                    {{ config('shop.satici.unvan') }}<br>
                @endif
                @if ($adres)
                    Adres: {{ $adres }}<br>
                @endif
                @if (config('shop.satici.mersis'))
                    MERSİS: {{ config('shop.satici.mersis') }}<br>
                @endif
                @if (config('shop.satici.vergi_no'))
                    Vergi No: {{ config('shop.satici.vergi_no') }}
                    ({{ config('shop.satici.vergi_dairesi') }})
                @endif
            </p>
        </div>
    @endif
</div>
@endsection
