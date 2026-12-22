{{-- Favori kalbi. Girişsiz ziyaretçi tıklayınca giriş sayfasına gider (rota auth arkasında). --}}
@php $favori = \App\Support\Favoriler::mi($urun->id); @endphp
<form method="POST" action="{{ route('favorite.toggle', $urun->id) }}" class="favori-form">
    @csrf
    <button type="submit" @class(['favori-dugme', 'favori-aktif' => $favori])
            aria-pressed="{{ $favori ? 'true' : 'false' }}"
            aria-label="{{ $favori ? 'Favorilerden çıkar' : 'Favorilere ekle' }}: {{ $urun->name }}">
        @include('vitrin.parca.ikon', ['ad' => 'kalp'])
    </button>
</form>
