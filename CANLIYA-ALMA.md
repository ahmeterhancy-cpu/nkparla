# PARLA NK — canlıya alma (Git + cPanel)

Ayrıntılı anlatım ve sorun giderme: [DEPLOY.md](DEPLOY.md). Bu dosya sırayla izlenecek kısa yoldur.
**Henüz hiçbir sunucuda çalıştırılmadı**; ilk deploy gerçek sunucuda yapılacak.

## 0. Başlamadan öğrenin (hosting panelinde)

| Soru | Nerede bakılır | Neden önemli |
|---|---|---|
| Hosting **cPanel** mi ve **Git Version Control** var mı? | cPanel ana ekranı | Bu rehber buna göre yazıldı |
| **PHP 8.3 veya üstü** seçilebiliyor mu? | MultiPHP Manager | Uygulama 8.3+ ister |
| **Composer** var mı? | Terminal'de `composer -V` | Yoksa `vendor/` depoya girer (DEPLOY.md 3.5) |
| **Terminal / SSH** var mı? | cPanel → Terminal | Yoksa kurulum `kur.php` ile yapılır (aşağıda B yolu) |
| Alan adı kök dizini değişiyor mu? | Domains | Değişiyorsa daha temiz kurulum var (DEPLOY.md 1. bölüm) |

Gerekli PHP uzantıları: `intl`, `mbstring`, `pdo_mysql`, `gd`, `curl`, `fileinfo`, `zip`, `bcmath`, `exif`, `openssl` (MultiPHP → Extensions).

## 1. Depoyu GitHub'a gönderin

Yerel depo hazır (`main` dalı, gizli dosyalar `.gitignore`'da: `.env`, `vendor/`, veritabanı, yüklenen görseller).

```powershell
cd F:\Yazılımlar\nkparla
git add -A
git commit -m "PARLA NK ilk sürüm"
git remote add origin https://github.com/KULLANICI/nkparla.git
git push -u origin main
```

- GitHub'da boş bir depo açın (README/ignore eklemeyin).
- **Depo pratikte public olmak zorunda**: cPanel klonlarken parola kabul etmiyor. SSH erişiminiz varsa cPanel'de deploy key üretip private bırakabilirsiniz.
- `.env` asla commit'lenmez. Yanlışlıkla commit'lenen bir parola **yanmış** sayılır, değiştirin.
- Ürün fotoğrafları ve veritabanı depoya girmez; canlıda panelden yüklenir.

## 2. Hosting hazırlığı

1. **Alan adı**: nkparla.com'un DNS'ini hostinge yöneltin. (Şu an çözülmüyor.)
2. **SSL**: cPanel → SSL/TLS Status → AutoSSL'i çalıştırın. `public/.htaccess` HTTP ve `www` adreslerini `https://nkparla.com`'a yönlendirir.
3. **PHP**: 8.3+ seçin, uzantıları açın.
4. **MySQL**: cPanel → MySQL Databases → veritabanı + kullanıcı oluşturun, kullanıcıya **ALL PRIVILEGES** verin. Adı, kullanıcıyı, parolayı not alın.
5. **E-posta**: gönderici adres açın (örn. `siparis@nkparla.com`), SMTP bilgilerini not alın.

## 3. Depoyu bağlayın

cPanel → **Git Version Control → Create**

- Clone a Repository: açık
- Clone URL: `https://github.com/KULLANICI/nkparla.git`
- Repository Path: `repositories/nkparla`
- Hedef klasör boş olmalı.

Sonra `.cpanel.yml` içinde başka bir şey değiştirmenize gerek yok: yollar `$HOME` üzerinden gelir, uygulama `public_html/parla_app/` altına, genel dosyalar `public_html/` içine konur.

## 4. İlk deploy ve .env

1. Git Version Control → Manage → **Deploy HEAD Commit**. Uygulama klasörü oluşur (`migrate` `.env` olmadığı için bu turda atlanır, normal).
2. Dosya Yöneticisi (Gizli Dosyaları Göster açık) → `public_html/parla_app/` içinde `.env` oluşturun. İçeriği [.env.production.example](.env.production.example) dosyasından alın ve doldurun:
   - `DB_HOST=localhost` (**127.0.0.1 yazmayın**), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `MAIL_*` (SMTP), `MAIL_FROM_ADDRESS`
   - `SHOP_SATICI_*` (unvan, e-posta, MERSİS, vergi dairesi/no) ve varsa `SHOP_INSTAGRAM`
   - `PAYTR_*` (mağaza no, anahtar, salt) — **`PAYTR_TEST_MODE=1` ile başlayın**
   - `KURULUM_ANAHTARI` (en az 12 karakter, tahmin edilemez; yalnız kurulum için)
3. Git Version Control → **Deploy HEAD Commit** yeniden (bu kez `migrate`, önbellek ve Filament dosyaları çalışır).
4. **Güvenlik kontrolü**: `https://nkparla.com/parla_app/.env` adresi **403** dönmeli. 200 dönüyorsa hemen durun, `parla_app/.htaccess` yerinde mi bakın ve tüm parolaları değiştirin.

## 5. Kurulum (veritabanı, kategoriler, yönetici)

**A) Terminal/SSH varsa**

```bash
cd $HOME/public_html/parla_app
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=ParlaKatalogSeeder --force
php artisan db:seed --class=LegalDocumentSeeder --force
php artisan parla:yonetici --ad="Adınız" --eposta="eposta@adresiniz.com"
php artisan optimize
```

Yönetici parolası ekrana bir kez yazılır; kaydedin.

**B) Terminal yoksa**: `https://nkparla.com/kur.php` açın (deploy bu dosyayı yalnız `.env`'de `KURULUM_ANAHTARI` varken koyar). Anahtarı girin, 1→4 adımları sırayla çalıştırın, **5. adımla dosyayı silin**.

> `DemoSeeder` canlıda **çalıştırmayın** (zaten kilitli). Katalog boş başlar; ürünleri panelden girin.

## 6. Zamanlanmış iş (cron)

cPanel → Cron Jobs → dakikada bir:

```
cd $HOME/public_html/parla_app && php artisan schedule:run >> /dev/null 2>&1
```

Yarıda kalan ödemelerin stok rezervini (15 dk) serbest bırakır; kurulmazsa beden sonsuza kadar "tükendi" görünebilir.

## 7. PayTR

1. PayTR mağaza panelinde **Bildirim URL**: `https://nkparla.com/paytr/callback`
2. `PAYTR_TEST_MODE=1` iken test ödemesi yapın; sipariş panelde "ödendi" olmalı, PayTR'de "Başarılı" görünmeli.
3. Sorunsuzsa `.env`'de `PAYTR_TEST_MODE=0` yapın → `php artisan optimize:clear && php artisan optimize` (ya da kur.php 4. adım).

## 8. Panelden girilecekler (`/admin`)

1. **Site Ayarları**: satıcı bilgileri, kargo ücreti ve ücretsiz kargo eşiği, bildirim e-postası, **"Yasal metinleri doldur"** düğmesi.
2. **Yasal Metinler**: mesafeli satış, ön bilgilendirme, KVKK, çerez, iade — **hukukçu onayından geçmeden yayınlamayın**.
3. **Ürünler**: gerçek ürün, fotoğraf, beden/renk, fiyat, stok. **Slayt ve Afişler** ve **Menüler** ile ana sayfayı düzenleyin.
4. **Kuponlar**, **E-posta Metinleri**.

## 9. Canlı kontrol listesi

- [ ] `https://nkparla.com` açılıyor, HTTP → HTTPS ve www → çıplak alan adına yönleniyor
- [ ] `/parla_app/.env` ve `/parla_app/composer.json` **403**
- [ ] `/admin` giriş yapılıyor, panel stilli geliyor
- [ ] Ürün sayfası, sepet, **mağazadan teslim** ve kargo seçimi, kupon, üyelik, favori
- [ ] Panelden yüklenen fotoğraf sitede görünüyor (görünmezse `.env`'e `FILESYSTEM_PUBLIC_ROOT=/home/KULLANICI/public_html/storage` yazın)
- [ ] Test ödemesi → sipariş e-postası geliyor (spam klasörüne de bakın)
- [ ] İletişim sayfasındaki harita ve WhatsApp bağlantısı
- [ ] `.env`: `APP_DEBUG=false`, `APP_ENV=production`, `PAYTR_TEST_MODE=0`, `KURULUM_ANAHTARI` satırı **silindi** (sonraki deploy `kur.php`'yi kaldırır)
- [ ] Cron kurulu
- [ ] Kendi ürününüzle gerçek (küçük tutarlı) bir ödeme ve iade denemesi

## 10. Sonraki güncellemeler

```powershell
cd F:\Yazılımlar\nkparla
npm run build        # yalnız CSS/JS değiştiyse
git add -A
git commit -m "Ne değişti"
git push
```

Sonra cPanel → Git Version Control → **Update from Remote** → **Deploy HEAD Commit**. Her deploy `deploy-son.log` dosyasına yazar (ana dizinde); takılırsa oradan bakın.

## Resmî işler (kod dışı)

Vergi mükellefiyeti ve PayTR üyeliği, **ETBİS kaydı**, e-arşiv/e-fatura düzeni (panel fatura PDF'ini siparişe yükler; entegratör yok), mesafeli satış ve KVKK metinleri, firma bilgileri.
