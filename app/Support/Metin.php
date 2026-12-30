<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Panelden düzenlenen vitrin metinleri.
 *
 * Etkin değer: panelde girilmişse o (config `shop.metinler.*`, bkz.
 * App\Models\Setting), değilse varsayılan (config/metinler.php).
 * Çıktılar HER ZAMAN kaçırılır; panelden HTML girilse bile çalışmaz.
 */
class Metin
{
    public static function varsayilan(string $anahtar): string
    {
        return (string) config('metinler.'.$anahtar, '');
    }

    public static function al(string $anahtar): string
    {
        $deger = trim((string) config('shop.metinler.'.$anahtar, ''));

        return $deger !== '' ? $deger : self::varsayilan($anahtar);
    }

    /** Satır sonlarını <br> yapar; metin kaçırılır. */
    public static function br(string $anahtar): HtmlString
    {
        return new HtmlString(nl2br(e(self::al($anahtar)), false));
    }

    /** @return list<string> boş olmayan satırlar */
    public static function satirlar(string $anahtar): array
    {
        $satirlar = preg_split('/\R/u', self::al($anahtar)) ?: [];

        return array_values(array_filter(array_map('trim', $satirlar), fn ($s) => $s !== ''));
    }

    /**
     * Düğme bağlantısı: "/..." site içi, "https://..." dış. Başka bir şey
     * (javascript: gibi) güvenli varsayılana döner.
     */
    public static function adres(string $anahtar): string
    {
        $adres = trim(self::al($anahtar));

        if (str_starts_with($adres, '/') && ! str_starts_with($adres, '//')) {
            return url($adres);
        }

        if (preg_match('#^https?://#i', $adres)) {
            return $adres;
        }

        return url(self::varsayilan($anahtar) ?: '/');
    }
}
