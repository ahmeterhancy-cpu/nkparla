<?php

/*
 * Vitrin metinlerinin VARSAYILANLARI.
 *
 * Panelde "Sayfa Metinleri" ekranından değiştirilen alanlar bu varsayılanın
 * yerine geçer (bkz. App\Models\Setting, App\Support\Metin). Panelde boş
 * bırakılan alan buradaki metne döner.
 *
 * Çok satırlı alanlarda her satır ayrı öğedir.
 */
return [
    // Ana sayfa girişi
    'ana_baslik' => "Her özel\nanda parla.",
    'ana_alt' => "Takım elbise, damatlık, smokin ve 2027 mezuniyet koleksiyonu.\nEdirne’deki üç katlı mağazamızda, size özel provayla.",
    'ana_dugme1_yazi' => 'Koleksiyonu keşfet',
    'ana_dugme1_adres' => '/koleksiyonlar',
    'ana_dugme2_yazi' => 'Prova randevusu al',
    'ana_dugme2_adres' => '/magaza-randevusu',
    'ana_not_baslik' => '3 kat',
    'ana_not_metin' => 'Edirne’de, Osmaniye Caddesi’nde tek adres.',

    // Ana sayfa bölüm başlıkları
    'bolum_one_cikanlar' => 'Öne Çıkanlar',
    'bolum_yeni' => 'Yeni Gelenler',
    'bolum_firsat' => 'Fırsat Ürünleri',
    'bolum_kategoriler' => 'Kategoriler',

    // Mağaza randevusu sayfası
    'randevu_giris' => 'Takım elbise, damatlık ve smokin provası için size uygun günü ve saati seçin. Talebinizi aldıktan sonra sizi arayıp randevuyu onaylıyoruz.',
    'randevu_maddeler' => "Randevu ücretsizdir.\nProva sırasında ölçü alınır, beden ve kalıp önerilir.\nPlanınız değişirse bizi arayın, randevuyu kaydıralım.",

    // İletişim sayfası
    'iletisim_giris' => 'Beden, stok ve teslimat sorularınız için en hızlı yanıtı WhatsApp’tan alırsınız.',
    'iletisim_whatsapp_not' => 'Mesajınıza en kısa sürede dönüş yapılır.',
    'iletisim_maddeler' => "Siparişinizi mağazadan teslim alabilirsiniz\nTürkiye’nin her yerine kargo",

    // Alt bilgi
    'alt_aciklama' => 'Takım elbise, damatlık, okul kıyafeti ve çocuk giyimde mağazamızda deneyin ya da internetten sipariş verin; kargo ile kapınıza gelsin.',
    'alt_slogan' => 'Her Özel Anda Parla.',
    'alt_odeme' => "VISA\nMastercard\nTROY\nPayTR",
];
