<?php

namespace App\Http\Controllers;

use App\Models\LegalDocument;
use App\Models\Sayfa;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PageController extends Controller
{
    /** Yasal metinler — daima yürürlükteki sürüm gösterilir. */
    public function legal(string $slug)
    {
        $belge = LegalDocument::current($slug);

        if ($belge) {
            return view('vitrin.sayfa', compact('belge'));
        }

        // Yasal metin değilse panelden eklenen kurumsal sayfa olabilir
        return $this->ozelSayfa($slug);
    }

    /** Hakkımızda: panelden düzenlenen "hakkimizda" sayfasının kısa adresi. */
    public function about()
    {
        return $this->ozelSayfa('hakkimizda');
    }

    private function ozelSayfa(string $slug)
    {
        $sayfa = Sayfa::query()->yayinda()->where('slug', $slug)->first();

        if (! $sayfa) {
            throw new NotFoundHttpException;
        }

        return view('vitrin.sayfa-ozel', compact('sayfa'));
    }

    public function contact()
    {
        return view('vitrin.iletisim');
    }
}
