@extends('layout.vitrin')

@section('baslik', 'Hakkımızda — ' . config('shop.ad') . ' | Şıklığın ve Kalitenin Buluşma Noktası')
@section('aciklama', 'Edirne Merkez’de faaliyet gösteren PARLA NK; köklü aile tecrübesini ikinci nesil mağazacılık anlayışıyla birleştiren, kaliteyi ve müşteri memnuniyetini ön planda tutan bir giyim markasıdır.')
@section('govde_sinifi', 'ana-koyu')

@php
    $gorsel = fn (?string $yol) => $yol ? asset('storage/' . $yol) : null;
    $kapak = $gorsel(config('shop.hakkimizda.kapak'))
        ?: (is_file(public_path('img/hero.jpg')) ? asset('img/hero.jpg') . '?v=' . filemtime(public_path('img/hero.jpg')) : null);
    $g1 = $gorsel(config('shop.hakkimizda.gorsel_1'));
    $galeri = array_values(array_filter([
        $gorsel(config('shop.hakkimizda.gorsel_2')),
        $gorsel(config('shop.hakkimizda.gorsel_3')),
    ]));

    $urunGruplari = [
        'Erkek takım elbise ve smokin modelleri',
        'Çocuk takım elbise ve baba-oğul kombinleri',
        'Erkek gömlek, kravat ve giyim aksesuarları',
        'Kız çocuk ve bebek abiye modelleri',
        'Sünnet kıyafetleri',
        'Okul kıyafetleri ve öğrenci formaları',
        'Klasik ve özel gün ayakkabıları',
    ];
@endphp

@push('yapisal_veri')
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'AboutPage',
        'name' => 'Hakkımızda — ' . config('shop.ad'),
        'url' => url()->current(),
        'about' => ['@type' => 'ClothingStore', 'name' => config('shop.ad'), 'url' => url('/')],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('icerik')

{{-- 1. Kapak --}}
<section class="hk-kapak" @if ($kapak) style="--hk-kapak: url('{{ $kapak }}')" @endif aria-label="Hakkımızda">
    <div class="kap hk-kapak-ic">
        <p class="hk-ust">PARLA NK</p>
        <h1 class="hk-baslik">Şıklığın ve Kalitenin<br>Buluşma Noktası</h1>
        <p class="hk-lead">
            Edirne Merkez’de faaliyet gösteren PARLA NK, tekstil sektöründeki köklü aile tecrübesini
            ikinci nesil mağazacılık anlayışıyla birleştiren, kaliteyi ve müşteri memnuniyetini ön planda
            tutan bir giyim markasıdır.
        </p>
    </div>
</section>

{{-- 2. Öne çıkanlar --}}
<section class="hk-seritler" aria-label="Öne çıkanlar">
    <div class="kap hk-seritler-ic">
        <div><strong>Köklü</strong><span>aile tecrübesi</span></div>
        <div><strong>İkinci nesil</strong><span>mağazacılık anlayışı</span></div>
        <div><strong>3 kat</strong><span>Edirne Merkez’de mağaza</span></div>
        <div><strong>Her yaşa</strong><span>klasik ve modern çizgiler</span></div>
    </div>
</section>

{{-- 3. Hikâye --}}
<section class="kap hk-hikaye">
    <div class="hk-hikaye-metin">
        <p class="hk-etiket">Hikâyemiz</p>
        <h2>Hayatınızın en özel anlarında yanınızdayız</h2>
        <p>
            Klasik ve modern çizgileri bir araya getiren koleksiyonlarımızla, hayatınızın en özel anlarında
            şıklığınıza eşlik ediyoruz. Her yaşa ve farklı giyim tarzlarına hitap eden ürünlerimizle, estetik
            görünümü, konforu ve kaliteyi bir arada sunmayı hedefliyoruz.
        </p>
        <p>
            Ürün seçimlerimizde kumaş kalitesine, işçiliğe, tasarıma ve kullanım konforuna önem veriyor;
            müşterilerimizin ihtiyaçlarına uygun seçenekler sunuyoruz.
        </p>
        <p>
            Edirne’deki üç katlı mağazamızın yanı sıra nkparla.com üzerinden de koleksiyonlarımızı
            müşterilerimizle buluşturuyoruz.
        </p>
    </div>

    <div class="hk-hikaye-gorsel @unless ($g1) hk-hikaye-marka @endunless">
        @if ($g1)
            <img src="{{ $g1 }}" alt="PARLA NK mağazası" loading="lazy">
        @else
            <span class="hk-marka" aria-hidden="true">NK <i>✦</i> PARLA</span>
        @endif
    </div>
</section>

{{-- 4. Ürün yelpazesi --}}
<section class="hk-yelpaze">
    <div class="kap">
        <p class="hk-etiket">Koleksiyonlarımız</p>
        <h2>Geniş ürün yelpazemiz</h2>
        <ol class="hk-liste">
            @foreach ($urunGruplari as $grup)
                <li>
                    <span class="hk-no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <span>{{ $grup }}</span>
                </li>
            @endforeach
        </ol>
        <a class="hk-dugme hk-dugme-cizgi" href="{{ url('/koleksiyonlar') }}">Tüm ürünleri keşfet</a>
    </div>
</section>

{{-- 5. Galeri (panelden görsel yüklenmişse) --}}
@if ($galeri !== [])
    <section class="kap hk-galeri hk-galeri-{{ count($galeri) }}" aria-label="Mağazamızdan">
        @foreach ($galeri as $g)
            <figure><img src="{{ $g }}" alt="PARLA NK mağazasından bir görünüm" loading="lazy"></figure>
        @endforeach
    </section>
@endif

{{-- 6. Vizyon / misyon --}}
<section class="kap hk-vm">
    <article>
        <p class="hk-etiket">Vizyonumuz</p>
        <p>
            Kaliteli ürünleri, modern mağazacılık anlayışını ve güçlü marka kimliğini bir araya getirerek
            Türkiye’de ve uluslararası pazarda tercih edilen, güvenilir ve saygın bir giyim markası olmak.
        </p>
    </article>
    <article>
        <p class="hk-etiket">Misyonumuz</p>
        <p>
            Müşterilerimize kaliteli, şık ve özenle seçilmiş ürünler sunmak; alışverişin her aşamasında
            güvene, dürüstlüğe ve müşteri memnuniyetine dayalı bir hizmet anlayışı benimsemek.
        </p>
    </article>
</section>

{{-- 7. Söz --}}
<section class="hk-soz">
    <div class="kap">
        <span class="hk-soz-yildiz" aria-hidden="true">✦</span>
        <blockquote>
            PARLA NK olarak şıklığın yalnızca bir görünüm değil, aynı zamanda bir duruş olduğuna inanıyoruz.
        </blockquote>
        <p class="hk-imza">PARLA NK – Her Yaşta Şıklık, Her Detayda Kalite.</p>
    </div>
</section>

{{-- 8. Çağrı --}}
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
@endsection
