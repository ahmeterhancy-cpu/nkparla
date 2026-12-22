<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Pages\Pano;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->brandName(config('shop.ad'))
            ->brandLogo(asset('img/parla-logo.png'))
            ->brandLogoHeight('2.2rem')
            ->favicon(asset('img/parla-logo-sm.png'))
            ->colors([
                /*
                 * TUZAK: Color::hex() KULLANMAYIN. Verilen renkten yalnızca
                 * hue'yu alıp kendi doygunluk/parlaklık rampasını kurar ve
                 * markanın altınını bambaşka bir sarıya çevirir.
                 *
                 * Aşağıdaki merdiven PARLA NK logosundan ölçülen #C4A664 çevresinde elle
                 * yazıldı. 800 ve üstü metin tonlarıdır (beyaz üstünde
                 * okunaklı), 500 ve altı yüzey/çizgi tonlarıdır.
                 */
                'primary' => [
                    50 => '251, 247, 236',
                    100 => '246, 239, 220',
                    200 => '239, 226, 190',
                    300 => '223, 194, 126',
                    400 => '210, 180, 113',
                    500 => '196, 166, 100',
                    600 => '163, 138, 80',
                    700 => '136, 114, 68',
                    800 => '112, 93, 51',
                    900 => '97, 81, 46',
                    950 => '54, 45, 26',
                ],
            ])
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.cipler-stil'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => view('filament.giris-stil'))
            ->renderHook(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, fn () => new \Illuminate\Support\HtmlString(
                '<p class="giris-alt"><a href="'.e(url('/')).'">&larr; Siteye dön</a> &nbsp;·&nbsp; '.e(config('shop.ad')).'</p>'
            ))
            ->navigationGroups([
                'Katalog',
                'Satış',
                'Vitrin',
                'Ayarlar',
            ])
            ->sidebarCollapsibleOnDesktop()
            ->userMenuItems([
                \Filament\Actions\Action::make('siteyi-gor')
                    ->label('Siteyi görüntüle')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn () => url('/'))
                    ->openUrlInNewTab(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Pano::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
