# PARLA NK — Durum

Son güncelleme: 2026-12-22 · **413 test**

Canlıya alma: [CANLIYA-ALMA.md](CANLIYA-ALMA.md) (Git + cPanel), ayrıntı [DEPLOY.md](DEPLOY.md).

Altyapı, daha önce canlıya alınan başka bir mağaza projesinden (Laravel + Filament) devralındı
ve PARLA NK için uyarlandı. Önceki PHP denemesi `eski-php-surum/` klasöründe duruyor (kullanılmıyor, silinebilir).

## Ne çalışıyor

| Parça | Durum |
|---|---|
| Beden × Renk varyant matrisi, SKU, varyant görseli | ✅ |
| Sepet (fiyat daima sunucudan), iki aşamalı stok (rezerv → kesinleşir) | ✅ |
| **Teslimat: kargo ya da mağazadan teslim** (mağazadan teslimde adres ve kargo yok) | ✅ |
| Kupon (yüzde/tutar, alt sınır, kota, süre) | ✅ |
| **Müşteri üyeliği** (kayıt, giriş, parola sıfırlama, sipariş geçmişi, adres defteri, KVKK verilerim/hesap silme) | ✅ |
| **Favoriler** (ürün kartında ve ürün sayfasında kalp, "Favorilerim" sayfası) | ✅ |
| PayTR ödeme (iFrame) ve panelden tam/kısmi iade | ⚠️ Kod ve testler hazır, **gerçek anahtarla denenmedi** |
| İade/değişim, cayma hakkı | ✅ |
| Fatura bilgisi (bireysel/kurumsal), fatura PDF yükleme ve e-posta | ✅ (e-Arşiv entegratörü yok) |
| E-postalar (sipariş, kargo, iade, parola, stokta, düşük stok) | ✅ Panelden düzenlenebilir |
| Ürün yorumları (teslim edilen siparişten, onaylı) | ✅ |
| SEO: sitemap, robots, JSON-LD, canonical, Açık Grafik | ✅ |
| Roller: Yönetici / Personel | ✅ |
| Yasal metinler (sürümlü) | ⚠️ Şablon var, **hukukçu onayı yok** |

**Pano:** bekleyen işler (bugün, kargolanacak, açık iade, biten stok), son 14 gün satış grafiği, son siparişler ve stoğu azalan ürünler; ciro ve tutarlar yalnız yöneticiye görünür. Menüde bekleyen iş rozetleri (kargolanacak sipariş, açık iade, stok talepleri, onay bekleyen yorum), üstte genel arama, kenar çubuğu daraltılabilir.

**Panel** (`/admin`): Ürünler (varyant matrisi, toplu fiyat/stok, CSV), Kategoriler, Koleksiyonlar, Özellikler, Beden tabloları,
Stok talepleri, Yorumlar, Siparişler, İade/Değişim, Kuponlar, Satış raporu, Slayt ve afişler, Menüler, Yasal metinler,
E-posta metinleri, Kullanıcılar, Site ayarları (bakım perdesi, kargo, satıcı bilgileri).

## Kategoriler

Takım Elbise · Damatlık / Smokin · Üst Giyim · Alt Giyim · Aksesuar · Ayakkabı ·
Okul Kıyafetleri (İlkokul / Ortaokul / Lise) · Çocuk Abiye · Çocuk Takım Elbise · Okul Çantası

`php artisan db:seed --class=ParlaKatalogSeeder` eksik kategorileri ekler; **canlıda da güvenle çalışır**.

## Bekleyenler

1. **Gerçek ürünler ve fotoğraflar.** Şimdiki 41 ürün `DemoSeeder` demosudur; fotoğraflar Unsplash'tan (kaynaklar: `database/seeders/demo-fotograflar/KAYNAK.md`), PARLA'nın ürünleri değildir. Canlıda çalışmaz.
2. **PayTR** mağaza no / anahtar / salt ve bildirim adresi: `https://nkparla.com/paytr/callback`.
3. **Firma bilgileri**: unvan, e-posta, MERSİS, vergi dairesi/no (Panel → Site Ayarları), sonra yasal metinleri doldurma düğmesi.
4. **Alan adı, SMTP** (gönderici e-posta), hosting (PHP 8.3+, MySQL, cron).
5. **Hukukçu onayı**: mesafeli satış, ön bilgilendirme, KVKK, çerez metinleri.
6. ETBİS kaydı.
7. Instagram hesabı varsa Site Ayarları'ndan girilir; boşken hiçbir yerde görünmez.

## Bilinen sınırlar

- Hiçbir sunucuda çalıştırılmadı; ilk deploy gerçek sunucuda yapılacak.
- Kategori ağacı tek seviye iniyor (kategori + doğrudan altları).
- E-postalar senkron gönderilir (kuyruk yok).
- Favoriler yalnız üyeler için (misafir favorisi yok).
- Havale/EFT ve WhatsApp ile sipariş yok; ödeme yalnız PayTR (kart). Ürün sayfasında WhatsApp ile sorma düğmesi var.

## Yerel çalıştırma

```bash
npm run start                                      # http://127.0.0.1:8151 · panel /admin
php artisan parla:yonetici                         # yönetici oluştur
php artisan db:seed --class=ParlaKatalogSeeder     # kategoriler
php artisan db:seed --class=LegalDocumentSeeder    # yasal metin şablonları
php artisan db:seed --class=DemoSeeder             # örnek ürünler (canlıda ASLA)
php artisan test
npm run build                                      # CSS/JS değişince
```

Zamanlanmış iş: `parla:rezerv-temizle` yarıda kalan ödemelerin stok rezervini 15 dakikada bir bırakır.
**Sunucuda cron kurulmalı** (DEPLOY.md).
