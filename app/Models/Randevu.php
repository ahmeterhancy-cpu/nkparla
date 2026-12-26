<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Mağaza (prova) randevu talebi. */
class Randevu extends Model
{
    protected $table = 'randevular';

    protected $guarded = [];

    protected $casts = [
        'tarih' => 'date',
        'kvkk_onay_at' => 'datetime',
    ];

    public const KONULAR = [
        'damatlik' => 'Damatlık / Smokin',
        'takim-elbise' => 'Takım Elbise',
        'mezuniyet' => 'Mezuniyet',
        'okul' => 'Okul Kıyafetleri',
        'cocuk' => 'Çocuk / Sünnet',
        'diger' => 'Diğer',
    ];

    public const DURUMLAR = [
        'beklemede' => 'Beklemede',
        'onaylandi' => 'Onaylandı',
        'tamamlandi' => 'Tamamlandı',
        'iptal' => 'İptal',
    ];

    /** Dilimi dolduran (iptal olmayan) randevular. */
    public function scopeDilimiTutan(Builder $sorgu): Builder
    {
        return $sorgu->where('durum', '!=', 'iptal');
    }

    public function getKonuAdiAttribute(): string
    {
        return self::KONULAR[$this->konu] ?? $this->konu;
    }

    public function getDurumAdiAttribute(): string
    {
        return self::DURUMLAR[$this->durum] ?? $this->durum;
    }
}
