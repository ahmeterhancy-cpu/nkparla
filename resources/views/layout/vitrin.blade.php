<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('baslik', config('shop.ad'))</title>
    <meta name="description" content="@yield('aciklama', 'PARLA NK: takım elbise, damatlık, smokin, okul kıyafetleri, çocuk abiye ve aksesuar.')">
    <link rel="icon" href="{{ asset('img/parla-logo-sm.png') }}" type="image/png">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- Acik Grafik: baglanti paylasildiginda kart gorunumu --}}
    <meta property="og:site_name" content="{{ config('shop.ad') }}">
    <meta property="og:type" content="@yield('og_tur', 'website')">
    <meta property="og:title" content="@yield('baslik', config('shop.ad'))">
    <meta property="og:description" content="@yield('aciklama', 'PARLA NK: takım elbise, damatlık, smokin, okul kıyafetleri, çocuk abiye ve aksesuar.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_gorsel', asset('img/parla-logo.png'))">
    <meta property="og:locale" content="tr_TR">
    <meta name="twitter:card" content="summary_large_image">

    @stack('yapisal_veri')

    {{-- Poppins ve Cormorant Garamond: derlemede indirilip kendi sunucumuzdan servis edilir --}}
    {!! \Illuminate\Support\Facades\Vite::fonts() !!}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="ust"@hasSection('govde_sinifi') class="@yield('govde_sinifi')"@endif>
    <a href="#icerik" class="gorunmez">İçeriğe atla</a>

    {{-- Perde açıkken siteyi gören tek kişi yönetici: unutulmasın diye uyarı --}}
    @if (config('shop.bakim_modu') && auth()->user()?->panelde())
        <div class="bakim-seridi">
            Bakım perdesi AÇIK — ziyaretçiler "Çok yakında" sayfasını görüyor.
            <a href="{{ url('/admin/site-ayarlari') }}">Ayarlardan kapat</a>
        </div>
    @endif

    {{-- Sade başlık: solda menü, ortada logo, sağda simgeler. Kategoriler soldan açılan menüde. --}}
    <header class="baslik">
        <div class="kap baslik-ic">
            <details class="mobil-menu">
                <summary aria-label="Menüyü aç">
                    @include('vitrin.parca.ikon', ['ad' => 'menu'])
                </summary>
                <div class="mobil-menu-panel">
                    <div class="mobil-menu-ust">
                        <a href="{{ url('/') }}" class="mobil-menu-logo" aria-label="{{ config('shop.ad') }} ana sayfa">
                            <img src="{{ asset('img/parla-logo.png') }}" alt="{{ config('shop.ad') }}" width="110" height="61">
                        </a>
                    </div>

                    <form class="mobil-menu-arama" method="GET" action="{{ route('catalog.search') }}" role="search">
                        <label class="gorunmez" for="baslik-q">Ürün ara</label>
                        <input type="search" id="baslik-q" name="q" value="{{ request('q') }}"
                               placeholder="Ürün ara…" autocomplete="off">
                        <button type="submit" aria-label="Ara">@include('vitrin.parca.ikon', ['ad' => 'arama'])</button>
                    </form>

                    <nav aria-label="Menü">
                        @foreach ($menuKategorileri as $kat)
                            @if ($kat->children->isNotEmpty())
                                <details class="menu-grup">
                                    <summary>{{ $kat->name }}</summary>
                                    <a class="mobil-menu-alt" href="{{ route('catalog.category', $kat->slug) }}">Tümü</a>
                                    @foreach ($kat->children as $alt)
                                        <a class="mobil-menu-alt" href="{{ route('catalog.category', $alt->slug) }}">{{ $alt->name }}</a>
                                    @endforeach
                                </details>
                            @else
                                <a href="{{ route('catalog.category', $kat->slug) }}">{{ $kat->name }}</a>
                            @endif
                        @endforeach

                        <span class="menu-ayrac" aria-hidden="true"></span>

                        @foreach ($menuler['ana'] as $bag)
                            <a class="menu-ikincil" href="{{ $bag['adres'] }}" @if ($bag['yeni_sekme']) target="_blank" rel="noopener" @endif>{{ $bag['etiket'] }}</a>
                        @endforeach
                        @foreach ($menuler['ust-serit'] as $bag)
                            <a class="menu-ikincil" href="{{ $bag['adres'] }}" @if ($bag['yeni_sekme']) target="_blank" rel="noopener" @endif>{{ $bag['etiket'] }}</a>
                        @endforeach
                        <a class="menu-ikincil" href="{{ auth()->check() ? route('account.favorites') : route('login') }}">Favorilerim</a>
                        @auth
                            <a class="menu-ikincil" href="{{ route('account.index') }}">Hesabım</a>
                        @else
                            <a class="menu-ikincil" href="{{ route('login') }}">Giriş / Üye Ol</a>
                        @endauth
                    </nav>

                    <div class="mobil-menu-alt-bilgi">
                        @if (config('shop.satici.telefon'))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', config('shop.satici.telefon')) }}">{{ config('shop.satici.telefon') }}</a>
                        @endif
                        @if ((float) config('shop.kargo.ucretsiz_esigi') > 0)
                            <p>{{ number_format((float) config('shop.kargo.ucretsiz_esigi'), 0, ',', '.') }} TL ve üzeri kargo ücretsiz. Mağazadan teslim seçeneği de var.</p>
                        @endif
                    </div>
                </div>
            </details>

            <a href="{{ url('/') }}" class="baslik-logo" aria-label="{{ config('shop.ad') }} ana sayfa">
                <img src="{{ asset('img/parla-logo.png') }}" alt="{{ config('shop.ad') }}" width="130" height="72">
                <span class="marka-yazi" aria-hidden="true">NK <i>✦</i> PARLA</span>
            </a>

            <div class="baslik-ikonlar">
                {{-- Yalnız koyu ana sayfa başlığında görünür --}}
                <div class="dil-para" aria-label="Dil ve para birimi">
                    <span class="secici" role="group" aria-label="Dil">
                        <span class="sec aktif" aria-current="true">TR</span>
                        <span class="sec" aria-disabled="true" title="Yakında">BG</span>
                        <span class="sec" aria-disabled="true" title="Yakında">EN</span>
                    </span>
                    <span class="secici" role="group" aria-label="Para birimi">
                        <span class="sec aktif" aria-current="true">₺ TRY</span>
                        <span class="sec" aria-disabled="true" title="Yakında">€ EUR</span>
                    </span>
                </div>

                <a href="{{ route('catalog.search') }}" class="baslik-ikon" aria-label="Ara">
                    @include('vitrin.parca.ikon', ['ad' => 'arama'])
                </a>

                <a href="{{ auth()->check() ? route('account.index') : route('login') }}" class="baslik-ikon baslik-ikon-hesap"
                   aria-label="{{ auth()->check() ? 'Hesabım' : 'Giriş yap' }}">
                    @include('vitrin.parca.ikon', ['ad' => 'kullanici'])
                </a>

                <a href="{{ auth()->check() ? route('account.favorites') : route('login') }}" class="baslik-ikon baslik-ikon-fav" aria-label="Favorilerim">
                    @include('vitrin.parca.ikon', ['ad' => 'kalp'])
                </a>

                <a href="{{ url('/sepet') }}" class="baslik-ikon sepet-bag" aria-label="Sepet, {{ $sepetAdedi }} ürün">
                    <span class="baslik-ikon-kutu">
                        @include('vitrin.parca.ikon', ['ad' => 'sepet'])
                        <span class="sepet-sayi">{{ $sepetAdedi }}</span>
                    </span>
                </a>

                <a href="{{ \App\Support\Iletisim::whatsappBaglanti('Merhaba, PARLA NK mağazasında prova randevusu almak istiyorum.') ?: url('/iletisim') }}"
                   class="randevu-dugme" target="_blank" rel="noopener">
                    <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/></svg>
                    Mağaza Randevusu
                </a>
            </div>
        </div>

        {{-- Ayrı menü şeridi: kategoriler yatay sırada, altı olanlar üzerine gelince açılır (hamburger menü de durur) --}}
        <nav class="menu-seridi" aria-label="Kategoriler">
            <ul class="kap menu-seridi-ic">
                <li class="menu-sadece-koyu"><a href="{{ url('/') }}" @class(['secili' => request()->routeIs('home')])>Ana Sayfa</a></li>
                @foreach ($menuKategorileri as $kat)
                    <li @class(['alti-var' => $kat->children->isNotEmpty()])>
                        <a href="{{ route('catalog.category', $kat->slug) }}">{{ $kat->name }}</a>
                        @if ($kat->children->isNotEmpty())
                            <ul class="menu-seridi-alt">
                                @foreach ($kat->children as $alt)
                                    <li><a href="{{ route('catalog.category', $alt->slug) }}">{{ $alt->name }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main id="icerik">
        @yield('icerik')
    </main>

    <footer class="alt alt-koyu">
        <div class="alt-ana">
            <div class="kap alt-izgara">
                <div class="alt-marka">
                    <a class="alt-marka-yazi" href="{{ url('/') }}" aria-label="{{ config('shop.ad') }} ana sayfa">NK <i>✦</i> PARLA</a>
                    <p>Takım elbise, damatlık, okul kıyafeti ve çocuk giyimde mağazamızda deneyin ya da internetten sipariş verin; kargo ile kapınıza gelsin.</p>
                    <p class="alt-slogan">Her Özel Anda Parla.</p>
                </div>

                <details class="alt-kolon" open>
                    <summary><h3>Koleksiyonlar</h3></summary>
                    <ul>
                        <li><a href="{{ url('/koleksiyonlar') }}">Tüm Ürünler</a></li>
                        @foreach ($menuKategorileri->take(8) as $kat)
                            <li><a href="{{ route('catalog.category', $kat->slug) }}">{{ $kat->name }}</a></li>
                        @endforeach
                    </ul>
                </details>

                <details class="alt-kolon" open>
                    <summary><h3>Yardım</h3></summary>
                    <ul>
                        @foreach ($menuler['alt-yardim'] as $bag)
                            <li><a href="{{ $bag['adres'] }}" @if ($bag['yeni_sekme']) target="_blank" rel="noopener" @endif>{{ $bag['etiket'] }}</a></li>
                        @endforeach
                        <li><a href="{{ url('/sayfa/on-bilgilendirme') }}">Ön Bilgilendirme Formu</a></li>
                        <li><a href="{{ url('/sayfa/mesafeli-satis') }}">Mesafeli Satış Sözleşmesi</a></li>
                        <li><a href="{{ url('/sayfa/kvkk') }}">KVKK Aydınlatma Metni</a></li>
                        <li><a href="{{ url('/sayfa/cerez') }}">Çerez Politikası</a></li>
                        <li><a href="{{ auth()->check() ? route('account.index') : route('login') }}">{{ auth()->check() ? 'Hesabım' : 'Giriş Yap / Üye Ol' }}</a></li>
                    </ul>
                </details>

                <details class="alt-kolon" open>
                    <summary><h3>İletişim</h3></summary>
                    <ul class="alt-iletisim">
                        <li><address>{{ config('shop.satici.adres') }}</address></li>
                        @if (config('shop.satici.telefon'))
                            <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('shop.satici.telefon')) }}">{{ config('shop.satici.telefon') }}</a></li>
                        @endif
                        @if (config('shop.satici.eposta'))
                            <li><a href="mailto:{{ config('shop.satici.eposta') }}">{{ config('shop.satici.eposta') }}</a></li>
                        @endif
                        @if (config('shop.sosyal.instagram'))
                            <li><a href="https://instagram.com/{{ config('shop.sosyal.instagram') }}" rel="noopener noreferrer" target="_blank">Instagram @{{ config('shop.sosyal.instagram') }}</a></li>
                        @endif
                        @if ($waAlt = \App\Support\Iletisim::whatsappBaglanti())
                            <li><a href="{{ $waAlt }}" rel="noopener noreferrer" target="_blank">WhatsApp</a></li>
                        @endif
                    </ul>
                </details>
            </div>

            <div class="kap alt-kunye-ic">
                <span>&copy; {{ now()->year }} {{ config('shop.ad') }} · {{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'nkparla.com' }} · Tüm hakları saklıdır.</span>
                <span class="alt-imza">
                    Web Site by
                    <a href="https://maysila.com/" rel="noopener" target="_blank">Maysila Digital Agency</a>
                    &amp; <a href="https://www.amesis.com.tr/" rel="noopener" target="_blank">Amesis 360</a>
                </span>
                <span class="alt-odeme" aria-label="Kredi ve banka kartıyla güvenli ödeme">
                    <b>VISA</b><b>Mastercard</b><b>TROY</b><b>PayTR</b>
                </span>
            </div>
        </div>
    </footer>

    {{-- Mobil alt menü — referanstaki sabit alt çubuk (istek listesi yok, o yüzden 4 öğe) --}}
    <nav class="mobil-alt" aria-label="Hızlı erişim">
        <a href="{{ url('/koleksiyonlar') }}">@include('vitrin.parca.ikon', ['ad' => 'magaza'])<span>Mağaza</span></a>
        <a href="{{ route('catalog.search') }}">@include('vitrin.parca.ikon', ['ad' => 'arama'])<span>Ara</span></a>
        <a href="{{ url('/sepet') }}">
            <span class="baslik-ikon-kutu">
                @include('vitrin.parca.ikon', ['ad' => 'sepet'])
                <span class="sepet-sayi">{{ $sepetAdedi }}</span>
            </span>
            <span>Sepet</span>
        </a>
        <a href="{{ route('account.index') }}">@include('vitrin.parca.ikon', ['ad' => 'kullanici'])<span>Hesap</span></a>
    </nav>

    {{--
        Sabit sag alt kose: WhatsApp + yukari cik. Ikisi ayri ayri
        position:fixed olsaydi ust uste binerdi; tek kapta dizilirler.
    --}}
    @php($waBaglanti = \App\Support\Iletisim::whatsappBaglanti())
    <div class="sabit-kose">
        @if ($waBaglanti)
            <a class="wa-dugme" href="{{ $waBaglanti }}" target="_blank" rel="noopener noreferrer"
               aria-label="WhatsApp ile yazın">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.13h-.01a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.22 8.22 0 0 1-1.26-4.36c0-4.54 3.7-8.23 8.25-8.23 2.2 0 4.27.86 5.83 2.42a8.18 8.18 0 0 1 2.41 5.82c0 4.54-3.7 8.21-8.24 8.21Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.24-.64.8-.78.97-.15.16-.29.18-.53.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.01-.38.11-.5.11-.11.25-.29.37-.43.13-.15.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.42-.56-.43h-.47c-.16 0-.43.06-.65.31-.22.25-.85.84-.85 2.04s.87 2.37.99 2.53c.12.16 1.71 2.61 4.15 3.66.58.25 1.03.4 1.39.51.58.19 1.11.16 1.53.1.47-.07 1.47-.6 1.67-1.18.21-.58.21-1.07.15-1.18-.06-.11-.22-.17-.47-.29Z"/>
                </svg>
            </a>
        @endif

        <a href="#ust" class="yukari" aria-label="Sayfa başına dön">@include('vitrin.parca.ikon', ['ad' => 'ok-yukari'])</a>
    </div>

    @stack('betik')
</body>
</html>
