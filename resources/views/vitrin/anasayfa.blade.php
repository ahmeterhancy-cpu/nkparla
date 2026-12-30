@extends('layout.vitrin')

@section('baslik', config('shop.ad') . ' | ' . (config('shop.slogan') ?: 'Takım Elbise, Damatlık ve Okul Kıyafetleri'))
@section('aciklama', 'PARLA NK: takım elbise, damatlık, smokin, okul kıyafetleri, çocuk abiye ve aksesuar.')

{{-- Koyu giriş bölümü varken başlık şeffaf ve açık renkli olur --}}
@if ($bannerSlayt->isEmpty())
    @section('govde_sinifi', 'ana-koyu')
@endif

@push('yapisal_veri')
    @include('vitrin.parca.jsonld', ['tur' => 'magaza'])
@endpush

@php
    $esik = (float) config('shop.kargo.ucretsiz_esigi');

    /*
     * Slayt ve afişler tek biçime getirilir. Kaynak sırası:
     * panelden girilenler (Vitrin → Slayt ve Afişler) → görselli koleksiyonlar
     * → sabit içerik. Görünüm yalnız bu listeleri çizer.
     */
    $bannerBicim = fn ($b) => [
        'ust' => $b->ust_metin,
        'baslik' => $b->baslik,
        'alt' => $b->alt_metin,
        'dugme' => $b->dugme_metni ?: ($b->adres ? 'Alışverişe başla' : null),
        'adres' => $b->adres,
        'dis' => $b->dis_baglanti,
        'gorsel' => $b->gorsel ? asset('storage/' . $b->gorsel) : null,
        'konum' => $b->metin_konumu,
    ];

    $slaytListesi = $bannerSlayt->map($bannerBicim)->all();

    $afisListesi = $bannerAfis->isNotEmpty()
        ? $bannerAfis->map($bannerBicim)->all()
        : $koleksiyonlar->take(3)->map(fn ($k) => [
            'ust' => $k->products_count . ' parça', 'baslik' => $k->name,
            'alt' => $k->description ? \Illuminate\Support\Str::limit($k->description, 70) : null,
            'dugme' => 'Alışverişe başla', 'adres' => route('collections.show', $k->slug), 'dis' => false,
            'gorsel' => $k->image ? asset('storage/' . $k->image) : null, 'konum' => 'sol',
        ])->all();

    // Giriş fotoğrafı: public/img/hero.jpg varsa kullanılır, yoksa koyu lacivert zemin.
    $girisGorsel = config('shop.metinler.ana_gorsel')
        ? asset('storage/' . config('shop.metinler.ana_gorsel'))
        : (is_file(public_path('img/hero.jpg')) ? asset('img/hero.jpg') . '?v=' . filemtime(public_path('img/hero.jpg')) : null);

    // Geniş afiş yalnız panelden eklenirse görünür; yedek içerik yok.
    $genisListesi = $bannerGenis->map($bannerBicim)->all();
@endphp

@section('icerik')

    @if (session('bilgi'))
        <div class="kap" style="margin-top:20px"><p class="uyari">{{ session('bilgi') }}</p></div>
    @endif

    {{-- 1a. Giriş: panelden slayt eklenmediyse koyu karşılama bölümü. Fotoğraf: public/img/hero.jpg (yoksa koyu lacivert zemin) --}}
    @if ($bannerSlayt->isEmpty())
        <section class="giris" aria-label="Karşılama" @if ($girisGorsel) style="--giris-gorsel: url('{{ $girisGorsel }}')" @endif>
            <div class="kap giris-ic">
                <div class="giris-metin">
                    <h1 class="giris-baslik">{{ \App\Support\Metin::br('ana_baslik') }}<span class="giris-yildiz" aria-hidden="true">✦</span></h1>
                    <p class="giris-alt">{{ \App\Support\Metin::br('ana_alt') }}</p>
                    <div class="giris-dugmeler">
                        <a class="giris-dugme giris-dugme-dolu" href="{{ \App\Support\Metin::adres('ana_dugme1_adres') }}">{{ \App\Support\Metin::al('ana_dugme1_yazi') }}</a>
                        <a class="giris-dugme giris-dugme-cizgi" href="{{ \App\Support\Metin::adres('ana_dugme2_adres') }}">{{ \App\Support\Metin::al('ana_dugme2_yazi') }}</a>
                    </div>
                </div>
                <p class="giris-not">
                    <strong>{{ \App\Support\Metin::al('ana_not_baslik') }}</strong>
                    {{ \App\Support\Metin::al('ana_not_metin') }}
                </p>
            </div>
        </section>
    @else
    {{-- 1b. Slayt — panelden eklenen slaytlar (varsa giriş bölümünün yerini alır) --}}
    <section class="slayt" aria-label="Öne çıkanlar" data-slayt>
        <div class="slayt-ray">
            @forelse ($slaytListesi as $slayt)
                <div @class(['slayt-oge', 'slayt-marka' => ! $slayt['gorsel']]) id="slayt-{{ $loop->iteration }}"
                     @if ($slayt['gorsel']) style="background-image: url('{{ $slayt['gorsel'] }}')" @endif>
                    <div @class(['kap', 'slayt-ic', 'slayt-ic-sol' => $slayt['konum'] === 'sol'])>
                        <div class="slayt-metin">
                            @if ($slayt['ust'])
                                <p class="slayt-vurgu">{{ $slayt['ust'] }}</p>
                            @endif
                            @if ($loop->first)
                                <h1 class="slayt-baslik">{{ $slayt['baslik'] }}</h1>
                            @else
                                <h2 class="slayt-baslik">{{ $slayt['baslik'] }}</h2>
                            @endif
                            @if ($slayt['alt'])
                                <p class="slayt-alt">{{ $slayt['alt'] }}</p>
                            @endif
                            <div class="slayt-dugmeler">
                                @if ($slayt['adres'])
                                    <a class="dugme" href="{{ $slayt['adres'] }}"
                                       @if ($slayt['dis']) rel="noopener" target="_blank" @endif>{{ $slayt['dugme'] }}</a>
                                @endif
                                <a class="dugme dugme-cizgi" href="{{ url('/koleksiyonlar') }}">Tüm ürünler</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="slayt-oge slayt-marka" id="slayt-1">
                    <div class="kap slayt-ic">
                        <img class="slayt-logo" src="{{ asset('img/parla-logo.png') }}"
                             alt="{{ config('shop.ad') }}" width="340" height="188">
                        <div class="slayt-metin">
                            <p class="slayt-vurgu">Takım elbise · Damatlık · Okul · Çocuk</p>
                            <h1 class="slayt-baslik">Özel gününüze yakışan şıklık</h1>
                            <p class="slayt-alt">
                                Mağazamızda deneyin ya da internetten sipariş verin, kargo ile kapınıza gelsin.
                                @if ($esik > 0)
                                    {{ number_format($esik, 0, ',', '.') }} TL ve üzeri siparişlerde kargo ücretsiz.
                                @endif
                            </p>
                            <div class="slayt-dugmeler">
                                <a class="dugme" href="{{ url('/koleksiyonlar') }}">Alışverişe başla</a>
                                <a class="dugme dugme-cizgi" href="{{ url('/iletisim') }}">Bize ulaşın</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>

        @if (count($slaytListesi) > 1)
            <div class="slayt-noktalar">
                @foreach ($slaytListesi as $slayt)
                    <a href="#slayt-{{ $loop->iteration }}" aria-label="{{ $loop->iteration }}. slayt"
                       @class(['aktif' => $loop->first])></a>
                @endforeach
            </div>
        @endif
    </section>
    @endif

    {{-- 2. Öne çıkanlar: kayan ürün şeridi --}}
    @php
        $oneCikanListe = $oneCikanlar->isNotEmpty() ? $oneCikanlar : $yeniUrunler;
        $oneCikanBaslik = $oneCikanlar->isNotEmpty() ? \App\Support\Metin::al('bolum_one_cikanlar') : \App\Support\Metin::al('bolum_yeni');
    @endphp
    @if ($oneCikanListe->isNotEmpty())
        <section class="kap bolum">
            <div class="bolum-basi">
                <h2>{{ $oneCikanBaslik }}</h2>
                <a href="{{ url('/koleksiyonlar') }}">Tümünü Gör</a>
            </div>
            @include('vitrin.parca.urun-serit', ['urunler' => $oneCikanListe])
        </section>
    @endif

    {{-- 3. Geniş şerit afiş (panelden eklenirse) --}}
    @if ($genisListesi !== [])
        <section class="bolum bolum-tam">
            <div class="afisler afisler-genis afisler-{{ min(2, count($genisListesi)) }}">
                @foreach ($genisListesi as $afis)
                    @include('vitrin.parca.afis', ['afis' => $afis, 'sira' => $loop->iteration, 'genis' => true])
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4. İkili / üçlü afiş --}}
    @if ($afisListesi !== [])
        <section class="bolum bolum-tam">
            <div class="afisler afisler-{{ min(3, count($afisListesi)) }}">
                @foreach ($afisListesi as $afis)
                    @include('vitrin.parca.afis', ['afis' => $afis, 'sira' => $loop->iteration])
                @endforeach
            </div>
        </section>
    @endif

    {{-- 5. Yeni gelenler --}}
    @if ($oneCikanlar->isNotEmpty() && $yeniUrunler->isNotEmpty())
        <section class="kap bolum">
            <div class="bolum-basi">
                <h2>{{ \App\Support\Metin::al('bolum_yeni') }}</h2>
                <a href="{{ url('/koleksiyonlar?sirala=yeni') }}">Tümünü Gör</a>
            </div>
            @include('vitrin.parca.urun-serit', ['urunler' => $yeniUrunler])
        </section>
    @endif

    {{-- 6. Kategori kutuları --}}
    @if ($kategoriler->isNotEmpty())
        <section class="kap bolum">
            <div class="bolum-basi"><h2>{{ \App\Support\Metin::al('bolum_kategoriler') }}</h2></div>
            <div class="kategori-daireler">
                @foreach ($kategoriler as $kat)
                    <a class="kategori-daire" href="{{ route('catalog.category', $kat->slug) }}">
                        <span class="kategori-daire-gorsel">
                            @if ($kat->image)
                                <img src="{{ asset('storage/' . $kat->image) }}" alt="" loading="lazy">
                            @else
                                <span class="kategori-daire-harf" aria-hidden="true">{{ mb_substr($kat->name, 0, 1) }}</span>
                            @endif
                        </span>
                        <span class="kategori-daire-ad">{{ $kat->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 7. İndirimdekiler --}}
    @if ($indirimdekiler->isNotEmpty())
        <section class="kap bolum">
            <div class="bolum-basi">
                <h2>{{ \App\Support\Metin::al('bolum_firsat') }}</h2>
                <a href="{{ url('/koleksiyonlar?sirala=indirim') }}">Tümünü Gör</a>
            </div>
            @include('vitrin.parca.urun-serit', ['urunler' => $indirimdekiler])
        </section>
    @endif

@endsection
