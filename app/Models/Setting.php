<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Panelden değiştirilebilen mağaza ayarları.
 *
 * Değerler açılışta `config('shop.*')` üzerine bindirilir (bkz.
 * AppServiceProvider). Böylece uygulamanın geri kalanı yalnızca
 * config() okur; ayarın .env'den mi panelden mi geldiğini bilmez.
 *
 * İki tuzak:
 *  1. Config önbelleği (`artisan optimize`) env()'i öldürür — bu yüzden
 *     değerler config dosyasında değil çalışma anında bindiriliyor.
 *  2. Ayar kaydedilince önbellek TAZELENMEZSE panelde değiştirilen
 *     değer sitede görünmez (başka projede saatler yedi). put() önbelleği
 *     her seferinde siler.
 */
class Setting extends Model
{
    protected $guarded = [];

    private const ONBELLEK = 'shop_ayarlari';

    /**
     * Panelden düzenlenebilen anahtarlar ve config karşılıkları.
     * Listede olmayan anahtar config'e BİNDİRİLMEZ — keyfi config
     * değerinin (örn. app.debug) panelden değiştirilmesini engeller.
     *
     * @var array<string, string> ayar anahtarı => config yolu
     */
    public const HARITA = [
        'kargo_ucret' => 'shop.kargo.ucret',
        'kargo_ucretsiz_esigi' => 'shop.kargo.ucretsiz_esigi',
        'kargo_firma' => 'shop.kargo.firma',
        'dusuk_stok_esigi' => 'shop.dusuk_stok_esigi',
        'siparis_bildirim_epostasi' => 'shop.siparis_bildirim_epostasi',
        'instagram' => 'shop.sosyal.instagram',
        'satici_unvan' => 'shop.satici.unvan',
        'satici_adres' => 'shop.satici.adres',
        'satici_telefon' => 'shop.satici.telefon',
        'satici_eposta' => 'shop.satici.eposta',
        'satici_mersis' => 'shop.satici.mersis',
        'satici_vergi_dairesi' => 'shop.satici.vergi_dairesi',
        'satici_vergi_no' => 'shop.satici.vergi_no',
        'bakim_modu' => 'shop.bakim_modu',

        // Sayfa metinleri (Vitrin → Sayfa Metinleri). Boş = config/metinler.php varsayılanı.
        'ana_baslik' => 'shop.metinler.ana_baslik',
        'ana_alt' => 'shop.metinler.ana_alt',
        'ana_dugme1_yazi' => 'shop.metinler.ana_dugme1_yazi',
        'ana_dugme1_adres' => 'shop.metinler.ana_dugme1_adres',
        'ana_dugme2_yazi' => 'shop.metinler.ana_dugme2_yazi',
        'ana_dugme2_adres' => 'shop.metinler.ana_dugme2_adres',
        'ana_not_baslik' => 'shop.metinler.ana_not_baslik',
        'ana_not_metin' => 'shop.metinler.ana_not_metin',
        'ana_gorsel' => 'shop.metinler.ana_gorsel',
        'bolum_one_cikanlar' => 'shop.metinler.bolum_one_cikanlar',
        'bolum_yeni' => 'shop.metinler.bolum_yeni',
        'bolum_firsat' => 'shop.metinler.bolum_firsat',
        'bolum_kategoriler' => 'shop.metinler.bolum_kategoriler',
        'randevu_giris' => 'shop.metinler.randevu_giris',
        'randevu_maddeler' => 'shop.metinler.randevu_maddeler',
        'iletisim_giris' => 'shop.metinler.iletisim_giris',
        'iletisim_whatsapp_not' => 'shop.metinler.iletisim_whatsapp_not',
        'iletisim_maddeler' => 'shop.metinler.iletisim_maddeler',
        'iletisim_calisma_saatleri' => 'shop.iletisim.calisma_saatleri',
        'alt_aciklama' => 'shop.metinler.alt_aciklama',
        'alt_slogan' => 'shop.metinler.alt_slogan',
        'alt_odeme' => 'shop.metinler.alt_odeme',

        // Randevu kuralları
        'randevu_baslangic' => 'shop.randevu.baslangic',
        'randevu_bitis' => 'shop.randevu.bitis',
        'randevu_aralik' => 'shop.randevu.aralik',
        'randevu_kapasite' => 'shop.randevu.kapasite',
        'randevu_ileri_gun' => 'shop.randevu.ileri_gun',
        'randevu_kapali_gunler' => 'shop.randevu.kapali_gunler',
    ];

    /** Sayısal olması gereken ayarlar — config'e doğru türde girsin. */
    private const SAYISAL = [
        'kargo_ucret' => 'float',
        'kargo_ucretsiz_esigi' => 'float',
        'dusuk_stok_esigi' => 'int',
        'bakim_modu' => 'bool',
        'randevu_aralik' => 'int',
        'randevu_kapasite' => 'int',
        'randevu_ileri_gun' => 'int',
        'randevu_kapali_gunler' => 'liste',
    ];

    /** @return array<string, string|null> */
    public static function tumu(): array
    {
        try {
            return Cache::rememberForever(self::ONBELLEK, fn () => static::query()->pluck('value', 'key')->all());
        } catch (Throwable) {
            // Tablo henüz yok (ilk migrate sırasında) — .env değerleriyle devam
            return [];
        }
    }

    /** @param  array<string, mixed>  $degerler */
    public static function kaydet(array $degerler): void
    {
        foreach ($degerler as $anahtar => $deger) {
            if (! array_key_exists($anahtar, self::HARITA)) {
                continue;
            }

            /*
             * Mantıksal değer açıkça '1'/'0' olarak saklanır: PHP'de
             * (string) false === '' ve boş değer .env'ye düşer — "kapalı"
             * seçilen perde panelden hiç kapatılamazdı.
             */
            if (is_bool($deger)) {
                $deger = $deger ? '1' : '0';
            }

            // Liste alanları (kapalı günler) virgüllü metin olarak saklanır
            if (is_array($deger)) {
                $deger = implode(',', array_filter(array_map('strval', $deger), fn ($d) => $d !== ''));
            }

            static::updateOrCreate(['key' => $anahtar], ['value' => $deger === null ? null : (string) $deger]);

            // Metin alanı boşaltıldı: aynı istekte eski değer config'te kalmasın, varsayılana dönsün
            if (blank($deger) && str_starts_with(self::HARITA[$anahtar], 'shop.metinler.')) {
                config([self::HARITA[$anahtar] => null]);
            }
        }

        Cache::forget(self::ONBELLEK);
        static::configeBindir();
    }

    /** Kayıtlı ayarları config'e bindir. Boş değer .env varsayılanını EZMEZ. */
    public static function configeBindir(): void
    {
        foreach (static::tumu() as $anahtar => $deger) {
            if (! isset(self::HARITA[$anahtar]) || $deger === null) {
                continue;
            }

            // Boş değer .env/varsayılanı ezmez; yalnız "hiçbir gün kapalı değil" (liste) bilinçli bir seçimdir
            if ($deger === '' && (self::SAYISAL[$anahtar] ?? null) !== 'liste') {
                continue;
            }

            $deger = match (self::SAYISAL[$anahtar] ?? null) {
                'float' => (float) $deger,
                'int' => (int) $deger,
                'bool' => $deger === '1',
                'liste' => array_values(array_filter(array_map('trim', explode(',', (string) $deger)), fn ($d) => $d !== '')),
                default => $deger,
            };

            config([self::HARITA[$anahtar] => $deger]);
        }
    }

    /** Formu doldurmak için: şu anki etkin değerler (panel > .env). */
    public static function etkinDegerler(): array
    {
        $sonuc = [];

        foreach (self::HARITA as $anahtar => $yol) {
            $sonuc[$anahtar] = config($yol);
        }

        return $sonuc;
    }
}
