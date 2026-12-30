<?php

namespace App\Http\Middleware;

use App\Services\YarimOdemeler;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Müşteri ödemeyi yarıda bırakıp vitrine dönünce rezervini serbest bırakır.
 *
 * Yalnız GET ve yalnız alışveriş sayfalarında çalışır. Ödeme dönüş
 * adresleri (payment.return / payment.failed) BİLEREK listede yok: PayTR
 * iframe'i o adreslere döner ve callback henüz gelmemiş olabilir.
 */
class YarimOdemeyiBirak
{
    private const ROTALAR = [
        'home', 'collections.index', 'collections.show', 'catalog.category',
        'catalog.search', 'products.show', 'cart.index', 'checkout.form',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->routeIs(self::ROTALAR)) {
            try {
                app(YarimOdemeler::class)->musteriDondu($request->user());
            } catch (Throwable $e) {
                // Sayfa hiçbir koşulda bunun yüzünden açılmaz olmasın
                Log::warning('Yarım ödeme bırakılamadı: '.$e->getMessage());
            }
        }

        return $next($request);
    }
}
