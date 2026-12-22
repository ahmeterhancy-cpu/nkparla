<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Oturumdaki üyenin favori ürün kimlikleri. İstek başına tek sorgu;
 * ürün kartı her gösterildiğinde buraya bakar.
 */
class Favoriler
{
    /** @return list<int> */
    public static function idleri(): array
    {
        $istek = request();

        if (! $istek->attributes->has('favoriIdleri')) {
            $idler = [];

            if ($kullanici = $istek->user()) {
                try {
                    $idler = DB::table('favorites')->where('user_id', $kullanici->id)->pluck('product_id')->map(fn ($i) => (int) $i)->all();
                } catch (Throwable) {
                    // tablo henüz yoksa (ilk migrate) favori yok sayılır
                }
            }

            $istek->attributes->set('favoriIdleri', $idler);
        }

        return $istek->attributes->get('favoriIdleri');
    }

    public static function mi(int $urunId): bool
    {
        return in_array($urunId, static::idleri(), true);
    }
}
