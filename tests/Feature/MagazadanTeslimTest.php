<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart;
use App\Services\VariantMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MagazadanTeslimTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $varyant;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'shop.kargo.ucret' => 99.00,
            'shop.kargo.ucretsiz_esigi' => 2000.00,
            'shop.satici.adres' => 'Mithatpaşa Mahallesi, Osmaniye Caddesi No: 23/A',
        ]);

        LegalDocument::publish('mesafeli-satis', 'Mesafeli Satış Sözleşmesi', 'Metin', '2026-09-20.1');
        LegalDocument::publish('on-bilgilendirme', 'Ön Bilgilendirme Formu', 'Metin', '2026-09-20.1');

        $urun = Product::create(['name' => 'Beyaz Klasik Gömlek', 'base_sku' => 'PRL-010', 'is_active' => true]);
        app(VariantMatrix::class)->generate($urun, ['Beden' => ['kind' => 'text', 'values' => ['M']]], 799.00);
        $this->varyant = $urun->fresh()->variants()->first();
        $this->varyant->update(['stock' => 10]);

        Http::preventStrayRequests();
        app(Cart::class)->clear();
        app(Cart::class)->add($this->varyant, 1);
    }

    private function form(array $degisiklik = []): array
    {
        return array_merge([
            'ad' => 'Test Müşteri',
            'eposta' => 'test@example.test',
            'telefon' => '5551112233',
            'sozlesme_onay' => '1',
            'sozlesme_surum' => '2026-09-20.1',
            'onbilgi_surum' => '2026-09-20.1',
        ], $degisiklik);
    }

    public function test_varsayilan_teslimat_kargodur_ve_ucret_eklenir(): void
    {
        $this->get('/sepet')->assertOk()->assertSee('99,00 TL')->assertSee('898,00 TL');
    }

    public function test_magazadan_teslimde_kargo_ucreti_yoktur(): void
    {
        $this->post('/sepet/teslimat', ['teslimat' => 'magaza'])->assertRedirect('/sepet');

        $this->get('/sepet')
            ->assertOk()
            ->assertSee('Mağazadan teslim')
            ->assertSee('799,00 TL')
            ->assertDontSee('898,00 TL');
    }

    public function test_gecersiz_teslimat_secimi_reddedilir(): void
    {
        $this->post('/sepet/teslimat', ['teslimat' => 'kapiya'])->assertSessionHasErrors('teslimat');

        $this->assertSame('kargo', app(Cart::class)->delivery());
    }

    public function test_magaza_teslimli_kasa_adres_istemez_ve_magaza_adresini_gosterir(): void
    {
        $this->post('/sepet/teslimat', ['teslimat' => 'magaza']);

        $this->get('/odeme')
            ->assertOk()
            ->assertSee('Mithatpaşa Mahallesi, Osmaniye Caddesi No: 23/A')
            ->assertDontSee('name="ilce"', false);
    }

    public function test_magaza_teslimli_siparis_adressiz_olusur_ve_kargo_sifirdir(): void
    {
        $this->post('/sepet/teslimat', ['teslimat' => 'magaza']);

        $this->post('/odeme', $this->form())->assertOk();

        $siparis = Order::firstOrFail();

        $this->assertSame('0.00', (string) $siparis->shipping_total);
        $this->assertSame('799.00', (string) $siparis->grand_total);
        $this->assertTrue($siparis->shipping_address['pickup']);
        $this->assertStringContainsString('Mağazadan teslim', $siparis->shipping_address['line1']);
        $this->assertStringContainsString('Osmaniye Caddesi', $siparis->shipping_address['line1']);
    }

    public function test_kargo_teslimatinda_adres_hala_zorunlu(): void
    {
        $this->post('/odeme', $this->form())->assertSessionHasErrors(['adres', 'ilce', 'il']);

        $this->assertSame(0, Order::count());
    }

    public function test_istemci_kargo_alanlarini_gondererek_magaza_teslimini_kandiramaz(): void
    {
        // Teslimat şekli yalnız sunucudaki sepetten okunur; formdaki sahte alan etkisizdir
        $this->post('/odeme', $this->form(['teslimat' => 'magaza']))->assertSessionHasErrors(['adres', 'ilce', 'il']);

        $this->assertSame(0, Order::count());
    }

    public function test_siparis_sonrasi_sepet_teslimat_secimi_sifirlanir(): void
    {
        $this->post('/sepet/teslimat', ['teslimat' => 'magaza']);
        $this->post('/odeme', $this->form())->assertOk();

        $this->assertSame('kargo', app(Cart::class)->delivery());
    }
}
