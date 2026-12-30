<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Panelden düzenlenen kurumsal sayfa (Hakkımızda gibi). */
class Sayfa extends Model
{
    protected $table = 'sayfalar';

    protected $guarded = [];

    protected $casts = [
        'galeri' => 'array',
        'cta_goster' => 'boolean',
        'footerda_goster' => 'boolean',
        'yayinda' => 'boolean',
    ];

    public const ONBELLEK = 'footer_sayfalari_v2';

    protected static function booted(): void
    {
        // Footer listesi önbelleğe alınır; sayfa değişince tazelenir
        $unut = fn () => Cache::forget(self::ONBELLEK);

        static::saved($unut);
        static::deleted($unut);
    }

    public function scopeYayinda(Builder $sorgu): Builder
    {
        return $sorgu->where('yayinda', true);
    }

    /** Vitrin adresi: Hakkımızda kısa adresiyle, diğerleri /sayfa/{slug}. */
    public function adres(): string
    {
        return $this->slug === 'hakkimizda' ? route('about') : route('legal', $this->slug);
    }

    public function gorselUrl(?string $yol): ?string
    {
        return $yol ? asset('storage/'.$yol) : null;
    }

    /** Zengin metin, güvenli HTML olarak (panelde yüklenen görseller dahil). */
    public function icerikHtml(): string
    {
        return RichContentRenderer::make($this->icerik ?? '')
            ->fileAttachmentsDisk('public')
            ->toHtml();
    }

    /** @return list<string> */
    public function galeriUrlleri(): array
    {
        return collect($this->galeri ?? [])->filter()->map(fn ($y) => $this->gorselUrl($y))->values()->all();
    }
}
