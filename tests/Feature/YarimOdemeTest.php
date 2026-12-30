<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\LegalDocument;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart;
use App\Services\OrderPayments;
use App\Services\VariantMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Ödemeyi yarıda bırakan müşterinin rezervi (tek parçalık ürün senaryosu). */
class YarimOdemeTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $varyant;

    protected function setUp(): void
    {
        parent::setUp();

        LegalDocument::publish('mesafeli-satis', 'Mesafeli Satış Sözleşmesi', 'Metin', '2026-09-20.1');
        LegalDocument::publish('on-bilgilendirme', 'Ön Bilgilendirme Formu', 'Metin', '2026-09-20.1');

        $urun = Product::create(['name' => 'Tek Parça Ceket', 'base_sku' => 'PRL-009', 'is_active' => true]);
        app(VariantMatrix::class)->generate($urun, ['Beden' => ['kind' => 'text', 'values' => ['M']]], 3500.00);

        $this->varyant = $urun->fresh()->variants()->first();
        $this->varyant->update(['stock' => 1]);

        Http::preventStrayRequests();
    }

    private function form(): array
    {
        return [
            'ad' => 'Test Müşteri', 'eposta' => 'test@example.test', 'telefon' => '5551112233',
            'adres' => 'Cumhuriyet Mah. 1. Sokak No:5', 'ilce' => 'Merkez', 'il' => 'Edirne',
            'sozlesme_onay' => '1', 'sozlesme_surum' => '2026-09-20.1', 'onbilgi_surum' => '2026-09-20.1',
        ];
    }

    /** Ödeme adımına geçer: sipariş açılır, stok rezerve edilir, sepet boşalır. */
    private function odemeyeGec(?User $kullanici = null): Order
    {
        $istek = $kullanici ? $this->actingAs($kullanici) : $this;

        $istek->withSession(['cart' => [$this->varyant->id => 1]])
            ->post('/odeme', $this->form())
            ->assertOk();

        return Order::latest('id')->firstOrFail();
    }

    private function musait(): int
    {
        return $this->varyant->fresh()->available_stock;
    }

    public function test_odemeye_gecince_tek_parca_rezerve_olur(): void
    {
        $order = $this->odemeyeGec();

        $this->assertSame('reserved', $order->stock_state);
        $this->assertSame(0, $this->musait());
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_hemen_donen_musteriye_dokunulmaz(): void
    {
        $order = $this->odemeyeGec();

        // 3 dakikadan yeni: ödeme sayfasında işi olabilir
        $this->get('/')->assertOk();

        $this->assertSame('reserved', $order->fresh()->stock_state);
        $this->assertSame(0, $this->musait());
    }

    public function test_odemeyi_yarida_birakip_donen_misafirin_rezervi_serbest_kalir_ve_sepeti_geri_gelir(): void
    {
        $order = $this->odemeyeGec();
        $this->travel(5)->minutes();

        $this->get('/sepet')->assertOk()->assertSee('Tek Parça Ceket');

        $order = $order->fresh();
        $this->assertSame('none', $order->stock_state);
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame(1, $this->musait());
        $this->assertSame([$this->varyant->id => 1], app(Cart::class)->raw());
    }

    public function test_urun_sayfasina_donen_uye_kendi_rezervine_takilmaz(): void
    {
        $uye = User::factory()->create(['role' => 'customer']);
        $this->odemeyeGec($uye);

        $this->travel(10)->minutes();
        $this->actingAs($uye)->get('/')->assertOk();

        $this->assertSame(1, $this->musait());
    }

    public function test_baska_musterinin_bekleyen_siparisine_dokunulmaz(): void
    {
        $baskasi = User::factory()->create(['role' => 'customer']);
        $order = $this->odemeyeGec($baskasi);

        $this->travel(10)->minutes();

        // Başka bir müşteri (başka oturum) sitede geziyor
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/')->assertOk();

        $this->assertSame('reserved', $order->fresh()->stock_state);
        $this->assertSame(0, $this->musait());
    }

    public function test_odenmis_siparise_dokunulmaz(): void
    {
        $order = $this->odemeyeGec();
        app(OrderPayments::class)->markPaid($order->fresh());

        $this->travel(10)->minutes();
        $this->get('/')->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('committed', $order->fresh()->stock_state);
    }

    public function test_gec_gelen_basarili_odeme_yine_islenir(): void
    {
        $order = $this->odemeyeGec();
        $this->travel(5)->minutes();
        $this->get('/')->assertOk(); // rezerv bırakıldı

        app(OrderPayments::class)->markPaid($order->fresh());

        $order = $order->fresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('committed', $order->stock_state);
        $this->assertSame(0, $this->varyant->fresh()->stock);
    }

    public function test_yeniden_odemeye_gecmek_eski_yarim_siparisi_birakir(): void
    {
        $ilk = $this->odemeyeGec();
        $this->travel(1)->minutes();

        $ikinci = $this->odemeyeGec();

        $this->assertNotSame($ilk->id, $ikinci->id);
        $this->assertSame('cancelled', $ilk->fresh()->status);
        $this->assertSame('reserved', $ikinci->fresh()->stock_state);
        $this->assertSame(0, $this->musait()); // yalnız ikincisi tutuyor, çift rezerv yok
        $this->assertSame(1, $this->varyant->fresh()->reserved);
    }

    public function test_zamanlanmis_temizlik_kupon_hakkini_geri_verir(): void
    {
        Coupon::create(['code' => 'DENEME10', 'type' => 'percent', 'value' => 10, 'is_active' => true, 'used_count' => 1, 'usage_limit' => 5]);

        $order = $this->odemeyeGec();
        $order->update(['coupon_code' => 'DENEME10']);

        $this->travel(50)->minutes();
        Artisan::call('parla:rezerv-temizle');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, Coupon::where('code', 'DENEME10')->value('used_count'));
        $this->assertSame(1, $this->musait());
    }

    public function test_temizlik_45_dakikadan_yeni_siparise_dokunmaz(): void
    {
        $order = $this->odemeyeGec();

        $this->travel(40)->minutes();
        Artisan::call('parla:rezerv-temizle');

        $this->assertSame('reserved', $order->fresh()->stock_state);
    }
}
