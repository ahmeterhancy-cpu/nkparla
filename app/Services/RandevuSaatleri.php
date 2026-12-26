<?php

namespace App\Services;

use App\Models\Randevu;
use Carbon\CarbonImmutable;

/**
 * Randevu dilimleri: yapılandırmadaki çalışma aralığından üretilir,
 * dolu ve geçmiş dilimler ayıklanır. Hem formdaki saat listesi hem de
 * kayıt anındaki doğrulama BU sınıfı kullanır — iki yerde ayrı kural olmaz.
 */
class RandevuSaatleri
{
    /** @return list<string> tüm dilimler ("10:00", "10:30", …) */
    public function tumDilimler(): array
    {
        $ayar = config('shop.randevu');
        $aralik = max(10, (int) $ayar['aralik']);

        $dilimler = [];
        $an = CarbonImmutable::createFromFormat('H:i', $ayar['baslangic']);
        $son = CarbonImmutable::createFromFormat('H:i', $ayar['bitis']);

        while ($an <= $son) {
            $dilimler[] = $an->format('H:i');
            $an = $an->addMinutes($aralik);
        }

        return $dilimler;
    }

    public function gunAcikMi(CarbonImmutable $gun): bool
    {
        $bugun = CarbonImmutable::today();

        if ($gun < $bugun || $gun > $bugun->addDays((int) config('shop.randevu.ileri_gun'))) {
            return false;
        }

        return ! in_array((string) $gun->dayOfWeek, array_map('strval', config('shop.randevu.kapali_gunler')), true);
    }

    /** @return list<string> o gün hâlâ boş olan dilimler */
    public function bos(CarbonImmutable $gun): array
    {
        if (! $this->gunAcikMi($gun)) {
            return [];
        }

        $dolu = Randevu::query()
            ->dilimiTutan()
            ->whereDate('tarih', $gun->toDateString())
            ->selectRaw('saat, count(*) as adet')
            ->groupBy('saat')
            ->pluck('adet', 'saat');

        $kapasite = max(1, (int) config('shop.randevu.kapasite'));
        $simdi = CarbonImmutable::now();

        return array_values(array_filter(
            $this->tumDilimler(),
            function (string $saat) use ($gun, $dolu, $kapasite, $simdi) {
                // Bugünse geçmiş saat (ve 1 saatten yakın olanlar) alınamaz
                if ($gun->isSameDay($simdi)) {
                    $an = $gun->setTimeFromTimeString($saat);

                    if ($an < $simdi->addHour()) {
                        return false;
                    }
                }

                return (int) ($dolu[$saat] ?? 0) < $kapasite;
            },
        ));
    }
}
