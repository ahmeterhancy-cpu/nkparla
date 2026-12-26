<?php

namespace App\Http\Controllers;

use App\Models\Randevu;
use App\Services\Notifier;
use App\Services\RandevuSaatleri;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RandevuController extends Controller
{
    public function form(RandevuSaatleri $saatler)
    {
        return view('vitrin.randevu', [
            'konular' => Randevu::KONULAR,
            'enErken' => CarbonImmutable::today()->toDateString(),
            'enGec' => CarbonImmutable::today()->addDays((int) config('shop.randevu.ileri_gun'))->toDateString(),
            'kapaliGunler' => array_map('intval', config('shop.randevu.kapali_gunler')),
            'tamamlandi' => session('randevu_tamam'),
        ]);
    }

    /** Seçilen günün boş saatleri (form JS'i kullanır). */
    public function saatler(Request $request, RandevuSaatleri $saatler): JsonResponse
    {
        $gun = $this->gunuOku((string) $request->query('tarih'));

        return response()->json(['saatler' => $gun ? $saatler->bos($gun) : []]);
    }

    public function store(Request $request, RandevuSaatleri $saatler, Notifier $bildirim)
    {
        // Bot tuzağı: insan görmez, bot doldurur. Sessizce başarılı gibi dön.
        if (filled($request->input('web_sitesi'))) {
            return redirect()->route('appointment.form');
        }

        $veri = $request->validate([
            'ad' => ['required', 'string', 'max:80'],
            'telefon' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s()\-]{10,20}$/'],
            'eposta' => ['nullable', 'email', 'max:190'],
            'tarih' => ['required', 'date_format:Y-m-d'],
            'saat' => ['required', 'date_format:H:i'],
            'kisi_sayisi' => ['required', 'integer', 'between:1,10'],
            'konu' => ['required', 'in:'.implode(',', array_keys(Randevu::KONULAR))],
            'not' => ['nullable', 'string', 'max:500'],
            'kvkk_onay' => ['accepted'],
        ], [
            'telefon.regex' => 'Telefon numarasını rakamlarla yazın (ör. 0541 307 71 59).',
            'kvkk_onay.accepted' => 'Devam etmek için aydınlatma metnini onaylayın.',
            'tarih.date_format' => 'Geçerli bir tarih seçin.',
            'saat.date_format' => 'Geçerli bir saat seçin.',
        ]);

        $gun = $this->gunuOku($veri['tarih']);

        if (! $gun || ! $saatler->gunAcikMi($gun)) {
            throw ValidationException::withMessages(['tarih' => 'Bu tarihte randevu alınamıyor. Başka bir gün seçin.']);
        }

        // Aynı anda iki kişi son yeri almasın diye kontrol + kayıt tek işlemde
        $randevu = DB::transaction(function () use ($veri, $saatler, $gun) {
            if (! in_array($veri['saat'], $saatler->bos($gun), true)) {
                throw ValidationException::withMessages(['saat' => 'Seçtiğiniz saat doldu ya da geçti. Lütfen başka bir saat seçin.']);
            }

            return Randevu::create([
                'ad' => $veri['ad'],
                'telefon' => $veri['telefon'],
                'eposta' => $veri['eposta'] ?? null,
                'tarih' => $gun->toDateString(),
                'saat' => $veri['saat'],
                'kisi_sayisi' => $veri['kisi_sayisi'],
                'konu' => $veri['konu'],
                'not' => $veri['not'] ?? null,
                'kvkk_onay_at' => now(),
            ]);
        });

        $bildirim->appointmentRequested($randevu);

        return redirect()->route('appointment.form')->with('randevu_tamam', [
            'ad' => $randevu->ad,
            'tarih' => $randevu->tarih->translatedFormat('d F Y, l'),
            'saat' => $randevu->saat,
            'eposta' => (bool) $randevu->eposta,
        ]);
    }

    private function gunuOku(string $tarih): ?CarbonImmutable
    {
        try {
            $gun = CarbonImmutable::createFromFormat('Y-m-d', $tarih);
        } catch (\Throwable) {
            return null;
        }

        return $gun && $gun->format('Y-m-d') === $tarih ? $gun->startOfDay() : null;
    }
}
