<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Log;

/**
 * Ödeme sayfasına gidip ödemeyi tamamlamadan dönen müşterinin siparişi.
 *
 * SORUN: ödemeye geçerken sipariş açılır ve stok REZERVE edilir, sepet
 * boşaltılır. Müşteri PayTR sayfasını kapatıp siteye dönerse rezerv
 * 45-90 dakika boyunca (zamanlanmış temizlik gelene kadar) kendi
 * parçasını "tükendi" gösterir; tek parçalık üründe müşteri kendi
 * rezervine takılırdı.
 *
 * ÇÖZÜM: müşteri vitrin sayfalarına döndüğünde, ödemesi hâlâ bekleyen
 * kendi siparişinin rezervi hemen bırakılır, ürünler sepetine geri
 * konur. Geç gelen başarılı bir PayTR bildirimi OrderPayments::markPaid
 * ile zaten güvenle işlenir (stok yeniden rezerve edilir).
 */
class YarimOdemeler
{
    public const OTURUM_ANAHTARI = 'bekleyen_siparis';

    /**
     * Ödeme sayfasında işi olan müşteriye dokunmamak için tanınan süre
     * (3D Secure doğrulaması birkaç dakika sürebilir).
     */
    public const BEKLEME_SANIYE = 180;

    public function __construct(
        private readonly OrderStock $stock,
        private readonly Cart $cart,
        private readonly Session $oturum,
    ) {}

    /** Ödeme adımına geçilen sipariş oturuma yazılır (misafir de tanınsın). */
    public function kaydet(Order $order): void
    {
        $this->oturum->put(self::OTURUM_ANAHTARI, $order->number);
    }

    /**
     * Müşterinin ödemesi bekleyen, rezervli siparişlerini bırakır.
     *
     * @param  int  $beklemeSaniye  bundan yeni siparişlere dokunulmaz
     * @return int bırakılan sipariş sayısı
     */
    public function musteriDondu(?User $kullanici, int $beklemeSaniye = self::BEKLEME_SANIYE): int
    {
        $numara = $this->oturum->get(self::OTURUM_ANAHTARI);

        if (! $kullanici && ! $numara) {
            return 0;
        }

        $siparisler = Order::query()
            ->where('stock_state', 'reserved')
            ->where('payment_status', 'pending')
            ->where('created_at', '<=', now()->subSeconds($beklemeSaniye))
            ->where(function ($q) use ($kullanici, $numara) {
                if ($kullanici) {
                    $q->where('user_id', $kullanici->id);
                }
                if ($numara) {
                    $q->orWhere('number', $numara);
                }
            })
            ->with('items')
            ->get();

        foreach ($siparisler as $order) {
            $this->birak($order, 'Müşteri ödemeyi tamamlamadan siteye döndü; rezerv bırakıldı.');
            $this->sepeteGeriKoy($order);
        }

        if ($siparisler->isNotEmpty()) {
            $this->oturum->forget(self::OTURUM_ANAHTARI);
            $this->oturum->flash('bilgi', 'Ödemeyi tamamlamadınız; ürünleri sepetinize geri koyduk.');
        }

        return $siparisler->count();
    }

    /**
     * Ödemesi tamamlanmamış siparişi iptal eder: rezerv bırakılır, sipariş
     * iptal edilir, kullanılan kupon hakkı geri verilir. Zamanlanmış
     * temizlik de bunu kullanır.
     */
    public function birak(Order $order, string $neden): void
    {
        $this->stock->release($order->fresh('items'));

        $order->forceFill([
            'status' => 'cancelled',
            'admin_note' => trim(($order->admin_note ?? '')."\n".$neden),
        ])->save();

        $this->kuponHakkiniGeriVer($order);

        Log::info('Yarım kalan ödeme bırakıldı', ['siparis' => $order->number, 'neden' => $neden]);
    }

    /** Sipariş iptal olduğunda kuponun kullanım sayısı geri düşer (en az 0). */
    public function kuponHakkiniGeriVer(Order $order): void
    {
        if (! $order->coupon_code) {
            return;
        }

        Coupon::query()
            ->where('code', $order->coupon_code)
            ->where('used_count', '>', 0)
            ->decrement('used_count');
    }

    /** Sepet boşsa siparişteki ürünler sepete geri konur (stoğu yetene kadar). */
    private function sepeteGeriKoy(Order $order): void
    {
        if (! $this->cart->isEmpty()) {
            return;
        }

        foreach ($order->items as $kalem) {
            $varyant = $kalem->product_variant_id
                ? \App\Models\ProductVariant::find($kalem->product_variant_id)
                : null;

            if ($varyant && $varyant->is_active) {
                $this->cart->add($varyant, $kalem->quantity);
            }
        }
    }
}
