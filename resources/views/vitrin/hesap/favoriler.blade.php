@extends('layout.vitrin')

@section('baslik', 'Favorilerim — ' . config('shop.ad'))

@section('icerik')
@include('vitrin.parca.sayfa-basi', ['baslik' => 'Favorilerim', 'konum' => ['Hesabım' => route('account.index'), 'Favorilerim' => null]])

<div class="kap hesap-duzen">
    @include('vitrin.parca.hesap-menu', ['aktif' => 'favoriler'])

<div class="hesap-icerik">

    @if (session('bilgi'))
        <p class="uyari">{{ session('bilgi') }}</p>
    @endif

    <h2>Favorilerim</h2>

    @if ($urunler->isEmpty())
        <div class="bos-durum">
            <p>Henüz favori ürününüz yok. Ürünlerdeki kalbe dokunarak ekleyebilirsiniz.</p>
            <a class="dugme" href="{{ route('collections.index') }}">Ürünleri gör</a>
        </div>
    @else
        <div class="urun-izgara">
            @foreach ($urunler as $urun)
                @include('vitrin.parca.urun-kart', ['urun' => $urun])
            @endforeach
        </div>
    @endif
</div>
</div>
@endsection
