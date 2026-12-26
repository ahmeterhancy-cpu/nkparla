@extends('layout.vitrin')

@section('baslik', 'Mağaza Randevusu — ' . config('shop.ad'))
@section('aciklama', 'PARLA NK mağazasında takım elbise, damatlık ve smokin provası için randevu alın. Size özel prova, ilgili bir uzmanla.')

@section('icerik')
@include('vitrin.parca.sayfa-basi', ['baslik' => 'Mağaza Randevusu'])

@php
    $tum = app(\App\Services\RandevuSaatleri::class)->tumDilimler();
    $kvkk = \App\Models\LegalDocument::current('kvkk');
@endphp

<div class="kap randevu-duzen">

    <div class="randevu-ana">
        @if ($tamamlandi)
            <div class="randevu-tamam" role="status">
                <span class="randevu-tamam-isaret" aria-hidden="true">✦</span>
                <h2>Talebiniz alındı</h2>
                <p>
                    Teşekkürler {{ $tamamlandi['ad'] }}.
                    <strong>{{ $tamamlandi['tarih'] }}, saat {{ $tamamlandi['saat'] }}</strong> için randevu talebinizi aldık.
                    Ekibimiz randevuyu onaylamak için sizi telefonla arayacak.
                </p>
                @if ($tamamlandi['eposta'])
                    <p class="randevu-ipucu">Bilgileri e-posta adresinize de gönderdik.</p>
                @endif
                <a class="dugme" href="{{ route('home') }}">Ana sayfaya dön</a>
            </div>
        @else
            <p class="randevu-giris">
                Takım elbise, damatlık ve smokin provası için size uygun günü ve saati seçin.
                Talebinizi aldıktan sonra sizi arayıp randevuyu onaylıyoruz.
            </p>

            <form id="randevu-form" method="POST" action="{{ route('appointment.store') }}" novalidate
                  data-saat-adresi="{{ route('appointment.slots') }}">
                @csrf

                {{-- Bot tuzağı: gerçek ziyaretçi görmez, doldurmaz --}}
                <div class="gorunmez" aria-hidden="true">
                    <label>Web sitesi <input type="text" name="web_sitesi" tabindex="-1" autocomplete="off"></label>
                </div>

                <div class="randevu-satir">
                    <div class="alan">
                        <label for="r-ad">Ad soyad</label>
                        <input type="text" id="r-ad" name="ad" value="{{ old('ad') }}" class="metin-girdi" required maxlength="80" autocomplete="name">
                        @error('ad') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                    <div class="alan">
                        <label for="r-tel">Telefon</label>
                        <input type="tel" id="r-tel" name="telefon" value="{{ old('telefon') }}" class="metin-girdi" required maxlength="30" autocomplete="tel" placeholder="05xx xxx xx xx">
                        @error('telefon') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="alan">
                    <label for="r-eposta">E-posta <span class="randevu-ops">(isteğe bağlı — onay bilgisi gönderelim)</span></label>
                    <input type="email" id="r-eposta" name="eposta" value="{{ old('eposta') }}" class="metin-girdi" maxlength="190" autocomplete="email">
                    @error('eposta') <span class="alan-hata">{{ $message }}</span> @enderror
                </div>

                <div class="randevu-satir">
                    <div class="alan">
                        <label for="r-konu">Ne için geliyorsunuz?</label>
                        <select id="r-konu" name="konu" class="metin-girdi" required>
                            @foreach ($konular as $anahtar => $ad)
                                <option value="{{ $anahtar }}" @selected(old('konu', 'takim-elbise') === $anahtar)>{{ $ad }}</option>
                            @endforeach
                        </select>
                        @error('konu') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                    <div class="alan">
                        <label for="r-kisi">Kaç kişi geleceksiniz?</label>
                        <select id="r-kisi" name="kisi_sayisi" class="metin-girdi" required>
                            @foreach (range(1, 10) as $n)
                                <option value="{{ $n }}" @selected((int) old('kisi_sayisi', 1) === $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                        @error('kisi_sayisi') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="randevu-satir">
                    <div class="alan">
                        <label for="r-tarih">Tarih</label>
                        <input type="date" id="r-tarih" name="tarih" value="{{ old('tarih') }}" class="metin-girdi" required
                               min="{{ $enErken }}" max="{{ $enGec }}"
                               data-kapali="{{ implode(',', $kapaliGunler) }}">
                        @error('tarih') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                    <div class="alan">
                        <label for="r-saat">Saat</label>
                        <select id="r-saat" name="saat" class="metin-girdi" required data-secili="{{ old('saat') }}">
                            <option value="">Önce tarih seçin</option>
                            @foreach ($tum as $saat)
                                @if (old('saat') === $saat)
                                    <option value="{{ $saat }}" selected>{{ $saat }}</option>
                                @endif
                            @endforeach
                        </select>
                        <span class="alan-ipucu" id="r-saat-bilgi" aria-live="polite"></span>
                        @error('saat') <span class="alan-hata">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="alan">
                    <label for="r-not">Notunuz <span class="randevu-ops">(isteğe bağlı)</span></label>
                    <textarea id="r-not" name="not" rows="3" maxlength="500" class="metin-girdi" placeholder="Beden, bütçe ya da özel gün tarihi gibi bilgiler">{{ old('not') }}</textarea>
                    @error('not') <span class="alan-hata">{{ $message }}</span> @enderror
                </div>

                <label class="onay-kutu">
                    <input type="checkbox" name="kvkk_onay" value="1" required @checked(old('kvkk_onay'))>
                    <span>
                        Randevu talebim için kişisel verilerimin işlenmesine ilişkin
                        <a href="{{ url('/sayfa/kvkk') }}" target="_blank" rel="noopener">aydınlatma metnini</a>
                        okudum.
                    </span>
                </label>
                @error('kvkk_onay') <span class="alan-hata">{{ $message }}</span> @enderror

                <button type="submit" class="dugme randevu-gonder">Randevu talebi gönder</button>
            </form>
        @endif
    </div>

    <aside class="randevu-yan" aria-label="Mağaza bilgileri">
        <h2>Mağazamız</h2>
        <address>{{ config('shop.satici.adres') }}</address>
        @if (config('shop.satici.telefon'))
            <p><a href="tel:{{ preg_replace('/[^0-9+]/', '', config('shop.satici.telefon')) }}">{{ config('shop.satici.telefon') }}</a></p>
        @endif
        @if ($wa = \App\Support\Iletisim::whatsappBaglanti())
            <p><a href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp ile yazın</a></p>
        @endif
        <ul>
            <li>Randevu ücretsizdir.</li>
            <li>Prova sırasında ölçü alınır, beden ve kalıp önerilir.</li>
            <li>Planınız değişirse bizi arayın, randevuyu kaydıralım.</li>
        </ul>
        <a class="randevu-yol" href="{{ url('/iletisim') }}">Yol tarifi ve harita</a>
    </aside>
</div>
@endsection
