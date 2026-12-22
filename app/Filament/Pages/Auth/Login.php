<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as TemelGiris;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Yönetim paneli giriş sayfası. İşleyiş Filament'in giriş sayfasıyla aynı
 * (oran sınırı, "beni hatırla", yetki denetimi); yalnız metinler ve görünüm PARLA'ya özel.
 * Görünüm: resources/views/filament/giris-stil.blade.php
 */
class Login extends TemelGiris
{
    public function getTitle(): string|Htmlable
    {
        return 'Yönetim Paneli Girişi';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Yönetim Paneli';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'PARLA NK mağazanızı yönetmek için giriş yapın.';
    }
}
