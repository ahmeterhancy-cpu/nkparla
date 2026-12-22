<?php

/*
 * public_html/kur.php — TEK SEFERLİK kurulum sihirbazı (SSH/terminal olmayan hosting için).
 *
 * Korunma: .env içindeki KURULUM_ANAHTARI ile. Anahtar boşsa sayfa hiçbir şey yapmaz.
 * Kurulum bitince "Kurulumu bitir" düğmesi bu dosyayı SİLER. Silinmezse elle silin:
 * kalması, anahtarı bilen herkese veritabanı işlemi yaptırır.
 *
 * Adımlar: 1) uygulama anahtarı  2) veritabanı + kategoriler + yasal metin şablonları
 *          3) yönetici hesabı   4) önbellek   5) bu dosyayı sil
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

$taban = __DIR__.'/parla_app';

if (! is_file($taban.'/vendor/autoload.php')) {
    http_response_code(500);
    exit('parla_app/vendor bulunamadı: paket eksik yüklenmiş.');
}

require $taban.'/vendor/autoload.php';
$app = require_once $taban.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->make(Kernel::class)->bootstrap();

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$e = fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$anahtar = (string) config('shop.kurulum_anahtari');

if ($anahtar === '') {
    http_response_code(403);
    exit('Kurulum kapalı: .env dosyasına KURULUM_ANAHTARI yazın (en az 12 karakter), sayfayı yenileyin.');
}

if (strlen($anahtar) < 12) {
    http_response_code(403);
    exit('KURULUM_ANAHTARI çok kısa (en az 12 karakter).');
}

$girilen = (string) ($_POST['anahtar'] ?? $_GET['anahtar'] ?? '');
$yetkili = $girilen !== '' && hash_equals($anahtar, $girilen);

// Yanlış denemeleri yavaşlat
if ($girilen !== '' && ! $yetkili) {
    sleep(2);
}

$mesajlar = [];
$komut = function (string $ad, array $arg = []) use (&$mesajlar): bool {
    try {
        $kod = Artisan::call($ad, $arg + ['--no-interaction' => true]);
        $mesajlar[] = ($kod === 0 ? 'Tamam' : 'Hata').": $ad\n".trim(Artisan::output());

        return $kod === 0;
    } catch (Throwable $t) {
        $mesajlar[] = "Hata: $ad\n".$t->getMessage();

        return false;
    }
};

if ($yetkili && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $islem = (string) ($_POST['islem'] ?? '');

    if ($islem === 'anahtar') {
        $komut('key:generate', ['--force' => true]);
    } elseif ($islem === 'veritabani') {
        if ($komut('migrate', ['--force' => true])) {
            $komut('db:seed', ['--class' => 'Database\\Seeders\\ParlaKatalogSeeder', '--force' => true]);
            $komut('db:seed', ['--class' => 'Database\\Seeders\\LegalDocumentSeeder', '--force' => true]);
        }
    } elseif ($islem === 'yonetici') {
        $eposta = trim((string) ($_POST['eposta'] ?? ''));
        $parola = (string) ($_POST['parola'] ?? '');

        if (! filter_var($eposta, FILTER_VALIDATE_EMAIL) || strlen($parola) < 12) {
            $mesajlar[] = 'Geçerli bir e-posta ve en az 12 karakterlik parola girin.';
        } else {
            $komut('parla:yonetici', ['--ad' => (string) ($_POST['ad'] ?? 'Yönetici'), '--eposta' => $eposta, '--parola' => $parola]);
        }
    } elseif ($islem === 'onbellek') {
        $komut('optimize:clear');
        $komut('optimize'); // Filament bileşen/ikon önbelleği de bunun içinde
    } elseif ($islem === 'bitir') {
        $silindi = @unlink(__FILE__);
        exit($silindi
            ? '<p style="font:16px sans-serif;padding:2rem">Kurulum tamamlandı, bu dosya silindi. <a href="/admin">Yönetim paneline git</a></p>'
            : '<p style="font:16px sans-serif;padding:2rem">Dosya otomatik silinemedi: <b>kur.php</b> dosyasını Dosya Yöneticisi\'nden ŞİMDİ silin.</p>');
    }
}

// Durum özeti
$durum = [];
$durum['PHP'] = PHP_VERSION.(version_compare(PHP_VERSION, '8.3.0', '>=') ? ' ✓' : ' ✗ (8.3 veya üstü gerekli)');
$durum['Uygulama anahtarı'] = config('app.key') ? 'var ✓' : 'YOK ✗';
$durum['Ortam'] = config('app.env').(config('app.debug') ? ' (APP_DEBUG açık ✗)' : '');
try {
    DB::connection()->getPdo();
    $tablo = \Illuminate\Support\Facades\Schema::hasTable('users');
    $durum['Veritabanı'] = 'bağlandı ✓'.($tablo ? ', tablolar var ✓' : ', tablolar yok (2. adım)');
    $yonetici = $tablo ? DB::table('users')->where('role', 'admin')->count() : 0;
    $durum['Yönetici'] = $yonetici ? $yonetici.' hesap ✓' : 'yok (3. adım)';
} catch (Throwable $t) {
    $durum['Veritabanı'] = 'BAĞLANAMADI ✗ — .env içindeki DB_* değerlerini kontrol edin';
}
foreach (['storage', 'bootstrap/cache'] as $d) {
    $durum["Yazılabilir: $d"] = is_writable($taban.'/'.$d) ? 'evet ✓' : 'HAYIR ✗ (izin 775)';
}
$durum['PayTR'] = config('paytr.merchant_id') ? 'tanımlı' : 'tanımsız (ödeme alınamaz)';

$form = fn (string $islem, string $dugme, string $ek = '') => '<form method="post">'
    .'<input type="hidden" name="anahtar" value="'.$e($girilen).'"><input type="hidden" name="islem" value="'.$islem.'">'
    .$ek.'<button>'.$e($dugme).'</button></form>';
?>
<!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>PARLA NK kurulum</title>
<style>
body{font:15px/1.5 system-ui,sans-serif;max-width:720px;margin:2rem auto;padding:0 1rem;color:#222}
h1{font-size:1.4rem} h2{font-size:1.05rem;margin:1.6rem 0 .4rem}
input{display:block;width:100%;padding:.5rem;margin:.3rem 0 .6rem;border:1px solid #bbb;box-sizing:border-box}
button{padding:.55rem 1.1rem;background:#7f6a3d;color:#fff;border:0;cursor:pointer}
table{border-collapse:collapse;width:100%} td{padding:.3rem .5rem;border-bottom:1px solid #eee;vertical-align:top}
pre{background:#f6f6f4;padding:.7rem;white-space:pre-wrap;font-size:13px} .uyari{background:#fdf3d6;padding:.7rem 1rem}
</style></head><body>
<h1>PARLA NK — kurulum</h1>
<?php if (! $yetkili) { ?>
    <?php if ($girilen !== '') { ?><p class="uyari">Anahtar hatalı.</p><?php } ?>
    <form method="post"><label>Kurulum anahtarı (.env içindeki KURULUM_ANAHTARI)<input type="password" name="anahtar" autofocus></label><button>Devam</button></form>
<?php } else { ?>
    <p class="uyari">İşiniz bitince 5. adımdaki düğmeyle bu sayfayı silin.</p>
    <table><?php foreach ($durum as $k => $v) { ?><tr><td><?= $e($k) ?></td><td><?= $e($v) ?></td></tr><?php } ?></table>
    <?php foreach ($mesajlar as $m) { ?><pre><?= $e($m) ?></pre><?php } ?>

    <h2>1. Uygulama anahtarı</h2><p>Yalnız "YOK" görünüyorsa üretin.</p>
    <?= $form('anahtar', 'Anahtar üret') ?>

    <h2>2. Veritabanı</h2><p>Tabloları kurar, kategorileri ve yasal metin şablonlarını ekler. Tekrar çalıştırmak güvenlidir.</p>
    <?= $form('veritabani', 'Veritabanını kur') ?>

    <h2>3. Yönetici hesabı</h2>
    <?= $form('yonetici', 'Yönetici oluştur', '<input name="ad" placeholder="Ad soyad"><input name="eposta" type="email" placeholder="E-posta" required><input name="parola" type="password" placeholder="Parola (en az 12 karakter)" required minlength="12" autocomplete="new-password">') ?>

    <h2>4. Önbellek</h2><p>.env ya da PayTR bilgilerini her değiştirdiğinizde yeniden çalıştırın.</p>
    <?= $form('onbellek', 'Önbelleği yenile') ?>

    <h2>5. Bitir</h2><p>Bu dosyayı siler.</p>
    <?= $form('bitir', 'Kurulumu bitir ve kur.php dosyasını sil') ?>
<?php } ?>
</body></html>
