<?php

/*
 * Yerel geliştirme yönlendiricisi (php -S için). Canlıya kopyalanmaz.
 * Gerçek dosyaları (build, img, storage…) olduğu gibi sunar, gerisini
 * Laravel'e verir. Çalışma klasörü ne olursa olsun çalışır.
 */
$yol = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($yol !== '/' && is_file(__DIR__.'/public'.$yol)) {
    return false;
}

chdir(__DIR__.'/public');
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/public/index.php';

require __DIR__.'/public/index.php';
