<?php

namespace Tests\Feature;

use App\Filament\Widgets\DusukStokUrunleri;
use App\Filament\Widgets\SatisGrafigi;
use App\Filament\Widgets\SonSiparisler;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PanoTest extends TestCase
{
    use RefreshDatabase;

    private function siparis(string $no, array $ek = []): Order
    {
        return Order::create($ek + [
            'number' => $no,
            'customer_name' => 'Ayşe Yılmaz',
            'customer_email' => 'ayse@example.test',
            'customer_phone' => '5551112233',
            'shipping_address' => ['city' => 'Edirne'],
            'grand_total' => 2890.00,
        ]);
    }

    public function test_pano_yeni_bolumleriyle_acilir(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin')
            ->assertOk()
            ->assertSee('Pano');
    }

    public function test_son_siparisler_tablosu_siparisleri_ve_yoneticiye_tutari_gosterir(): void
    {
        $this->siparis('PRL-261221-0001');

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(SonSiparisler::class)
            ->assertSee('PRL-261221-0001')
            ->assertSee('Ayşe Yılmaz')
            ->assertSee('2.890,00');
    }

    public function test_personel_siparis_tutarini_gormez(): void
    {
        $this->siparis('PRL-261221-0002');

        Livewire::actingAs(User::factory()->create(['role' => 'staff']))
            ->test(SonSiparisler::class)
            ->assertSee('PRL-261221-0002')
            ->assertDontSee('2.890,00');
    }

    public function test_dusuk_stok_tablosu_yalniz_stogu_azalan_satistaki_urunleri_listeler(): void
    {
        config(['shop.dusuk_stok_esigi' => 3]);

        Product::create(['name' => 'Azalan Gömlek', 'base_sku' => 'PRL-A', 'is_active' => true, 'total_stock' => 2]);
        Product::create(['name' => 'Bol Stoklu Takım', 'base_sku' => 'PRL-B', 'is_active' => true, 'total_stock' => 80]);
        Product::create(['name' => 'Gizli Ürün', 'base_sku' => 'PRL-C', 'is_active' => false, 'total_stock' => 0]);

        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(DusukStokUrunleri::class)
            ->assertSee('Azalan Gömlek')
            ->assertDontSee('Bol Stoklu Takım')
            ->assertDontSee('Gizli Ürün');
    }

    public function test_satis_grafigi_yonetici_ve_personel_icin_farkli_baslik_gosterir(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'admin']))
            ->test(SatisGrafigi::class)->assertSee('ciro');

        Livewire::actingAs(User::factory()->create(['role' => 'staff']))
            ->test(SatisGrafigi::class)->assertSee('sipariş adedi');
    }

    public function test_siparis_menu_rozeti_kargolanacak_sayisini_gosterir(): void
    {
        $this->siparis('PRL-261221-0003', ['payment_status' => 'paid', 'status' => 'paid', 'paid_at' => now()]);
        $this->siparis('PRL-261221-0004', ['payment_status' => 'pending', 'status' => 'pending']);

        $this->assertSame('1', \App\Filament\Resources\Orders\OrderResource::getNavigationBadge());
    }

    public function test_menu_rozeti_bekleyen_yokken_gizlenir(): void
    {
        $this->assertNull(\App\Filament\Resources\Orders\OrderResource::getNavigationBadge());
    }

    public function test_yeni_siparis_numarasi_parla_oneki_tasir(): void
    {
        $this->assertStringStartsWith('PRL-', Order::nextNumber());
    }
}
