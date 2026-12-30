@extends('layout.vitrin')

@php
    $kapakUrl = $sayfa->gorselUrl($sayfa->kapak)
        ?: (is_file(public_path('img/hero.jpg')) ? asset('img/hero.jpg') . '?v=' . filemtime(public_path('img/hero.jpg')) : null);
    $galeri = $sayfa->galeriUrlleri();
    $baslik = $sayfa->kapak_baslik ?: $sayfa->baslik;
@endphp

@section('baslik', $sayfa->baslik . ' — ' . config('shop.ad'))
@section('aciklama', $sayfa->meta_aciklama ?: \Illuminate\Support\Str::limit(strip_tags((string) $sayfa->ozet), 160))
@section('govde_sinifi', 'ana-koyu')
@if ($kapakUrl)
    @section('og_gorsel', $kapakUrl)
@endif

@push('yapisal_veri')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => $sayfa->slug === 'hakkimizda' ? 'AboutPage' : 'WebPage',
        'name' => $sayfa->baslik . ' — ' . config('shop.ad'),
        'url' => url()->current(),
        'about' => ['@type' => 'ClothingStore', 'name' => config('shop.ad'), 'url' => url('/')],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('icerik')

{{-- Kapak --}}
<section class="hk-kapak" @if ($kapakUrl) style="--hk-kapak: url('{{ $kapakUrl }}')" @endif aria-label="{{ $sayfa->baslik }}">
    <div class="kap hk-kapak-ic">
        @if ($sayfa->ust_baslik)
            <p class="hk-ust">{{ $sayfa->ust_baslik }}</p>
        @endif
        <h1 class="hk-baslik">{{ $baslik }}</h1>
        @if ($sayfa->ozet)
            <p class="hk-lead">{{ $sayfa->ozet }}</p>
        @endif
    </div>
</section>

{{-- Metin --}}
@if (filled($sayfa->icerik))
    <article class="kap sayfa-govde">
        <div class="sayfa-yazi">{!! $sayfa->icerikHtml() !!}</div>
    </article>
@endif

{{-- Galeri --}}
@if ($galeri !== [])
    <section class="kap sayfa-galeri" aria-label="Fotoğraflar">
        @foreach ($galeri as $g)
            <figure><img src="{{ $g }}" alt="{{ $sayfa->baslik }}" loading="lazy"></figure>
        @endforeach
    </section>
@endif

{{-- Çağrı bandı --}}
@if ($sayfa->cta_goster)
    <section class="kap hk-cagri">
        <div>
            <h2>Sizi mağazamızda ağırlamaktan memnuniyet duyarız</h2>
            <p>
                {{ config('shop.satici.adres') }}
                @if (config('shop.satici.telefon'))
                    · <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('shop.satici.telefon')) }}">{{ config('shop.satici.telefon') }}</a>
                @endif
            </p>
        </div>
        <div class="hk-cagri-dugmeler">
            <a class="hk-dugme hk-dugme-dolu" href="{{ route('appointment.form') }}">Mağaza randevusu al</a>
            <a class="hk-dugme hk-dugme-cizgi" href="{{ url('/iletisim') }}">Yol tarifi</a>
        </div>
    </section>
@endif
@endsection
