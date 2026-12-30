<?php

/*
 * Magaza ayarlari.
 *
 * TUZAK: config onbellegi (`artisan optimize`) sonrasi Laravel .env dosyasini
 * HIC yuklemez. config/ disindaki her env() cagrisi null doner. Bu yuzden
 * .env'den okunan her deger BU dosyadan gecmek zorunda; uygulama kodu
 * daima config('shop.*') kullanir, asla env().
 */

return [

    // Kimlik
    'ad' => env('SHOP_AD', 'PARLA NK'),
    'slogan' => env('SHOP_SLOGAN', ''),

    /*
     * Demo icerigin canliya yuklenmesine acik izin. DemoSeeder canlida
     * kendini kilitler; vitrini gercek urunler gelmeden doldurmak icin
     * .env'ye DEMO_SEED_IZIN=true yazilir ve is bitince KALDIRILIR.
     * Deger config'ten okunur: onbellege alinmis ayarda env() null doner.
     */
    'demo_seed_izin' => (bool) env('DEMO_SEED_IZIN', false),
    'alan_adi' => env('SHOP_ALAN_ADI', ''),

    // Para birimi — satis bolgesi Turkiye
    'para_birimi' => 'TRY',
    'para_simgesi' => '₺',

    /*
     * Kargo: tek ucret + ucretsiz esigi.
     *
     * Para her yerde TL cinsinden decimal(10,2) tutulur — varyant fiyati,
     * siparis toplami ve burasi ayni birimde olmak ZORUNDA. Kurus/TL
     * karisimi sessiz 100 kat hatalara yol acar.
     */
    'kargo' => [
        'ucret' => (float) env('SHOP_KARGO_UCRET', 99.00),
        'ucretsiz_esigi' => (float) env('SHOP_KARGO_UCRETSIZ_ESIGI', 2000.00),
        'firma' => env('SHOP_KARGO_FIRMA', ''),
    ],

    // Yeni siparis bildiriminin gidecegi magaza adresi (bos ise gonderilmez)
    'siparis_bildirim_epostasi' => env('SHOP_SIPARIS_BILDIRIM', ''),

    // Stok
    'dusuk_stok_esigi' => (int) env('SHOP_DUSUK_STOK_ESIGI', 3),

    // 6502 sayili kanun / Mesafeli Sozlesmeler Yonetmeligi
    'cayma_hakki_gun' => 14,

    /*
     * Iletisim kanallari. WhatsApp numarasi yerel bicimde yazilabilir
     * (05551800206); App\Support\Iletisim uluslararasi bicime cevirir.
     * Fiziksel magaza var: iletisim sayfasi adresten harita gosterir.
     */
    'iletisim' => [
        'whatsapp' => env('SHOP_WHATSAPP', '05413077159'),
        'whatsapp_mesaj' => env('SHOP_WHATSAPP_MESAJ', 'Merhaba, PARLA NK hakkında bilgi almak istiyorum.'),
        'calisma_saatleri' => env('SHOP_CALISMA_SAATLERI', ''),
    ],

    /*
     * Magaza randevusu (prova). Saatler baslangic-bitis arasinda `aralik`
     * dakikalik dilimlere bolunur; bir dilimde en fazla `kapasite` randevu
     * alinir. `kapali_gunler`: 0=Pazar ... 6=Cumartesi (virgulle).
     */
    'randevu' => [
        'baslangic' => env('SHOP_RANDEVU_BASLANGIC', '10:00'),
        'bitis' => env('SHOP_RANDEVU_BITIS', '19:30'),
        'aralik' => (int) env('SHOP_RANDEVU_ARALIK', 30),
        'kapasite' => (int) env('SHOP_RANDEVU_KAPASITE', 2),
        'kapali_gunler' => array_values(array_filter(
            array_map('trim', explode(',', (string) env('SHOP_RANDEVU_KAPALI_GUNLER', ''))),
            fn ($g) => $g !== '',
        )),
        'ileri_gun' => (int) env('SHOP_RANDEVU_ILERI_GUN', 60),
    ],

    /*
     * Hakkimizda sayfasi gorselleri. Panelde Site Ayarlari'ndan yuklenir
     * (storage/hakkimizda/...). Bos ise kapakta public/img/hero.jpg,
     * digerlerinde sade bir yerlesim kullanilir.
     */
    'hakkimizda' => [
        'kapak' => null,
        'gorsel_1' => null,
        'gorsel_2' => null,
        'gorsel_3' => null,
    ],

    // Sosyal
    'sosyal' => [
        'instagram' => env('SHOP_INSTAGRAM', ''),
    ],

    // Satici bilgileri — yasal metinlerde ve faturada gorunur
    'satici' => [
        'unvan' => env('SHOP_SATICI_UNVAN', ''),
        'adres' => env('SHOP_SATICI_ADRES', 'Mithatpaşa Mahallesi, Osmaniye Caddesi No: 23/A'),
        'telefon' => env('SHOP_SATICI_TELEFON', '0541 307 71 59'),
        'eposta' => env('SHOP_SATICI_EPOSTA', ''),
        'mersis' => env('SHOP_SATICI_MERSIS', ''),
        'vergi_dairesi' => env('SHOP_SATICI_VERGI_DAIRESI', ''),
        'vergi_no' => env('SHOP_SATICI_VERGI_NO', ''),
    ],

    // Tek seferlik kurulum sihirbazi (deploy/cpanel/kur.php). BOSSA sihirbaz kapali kalir.
    'kurulum_anahtari' => env('KURULUM_ANAHTARI', ''),

    // Bakim perdesi
    'bakim_modu' => (bool) env('SHOP_BAKIM_MODU', false),

];
