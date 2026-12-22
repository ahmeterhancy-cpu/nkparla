<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $urunler = $request->user()->favoriteProducts()
            ->where('products.is_active', true)
            ->kartIcin()
            ->orderByDesc('favorites.created_at')
            ->get();

        return view('vitrin.hesap.favoriler', compact('urunler'));
    }

    /** Favoride değilse ekler, favorideyse çıkarır. */
    public function toggle(Request $request, Product $product)
    {
        abort_unless($product->is_active, 404);

        $sonuc = $request->user()->favoriteProducts()->toggle($product->id);

        return back()->with('bilgi', count($sonuc['attached']) ? 'Favorilerinize eklendi.' : 'Favorilerinizden çıkarıldı.');
    }
}
