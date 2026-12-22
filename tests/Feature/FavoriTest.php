<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\VariantMatrix;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FavoriTest extends TestCase
{
    use RefreshDatabase;

    private Product $urun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->urun = $this->urunYap('Slim Fit Takım Elbise');
    }

    private function urunYap(string $ad, bool $aktif = true): Product
    {
        $urun = Product::create(['name' => $ad, 'base_sku' => 'PRL-'.random_int(100, 999), 'is_active' => $aktif]);
        app(VariantMatrix::class)->generate($urun, ['Beden' => ['kind' => 'text', 'values' => ['50']]], 4999.00);
        $urun->fresh()->variants()->update(['stock' => 3]);

        return $urun;
    }

    public function test_girissiz_ziyaretci_giris_sayfasina_yonlenir(): void
    {
        $this->post('/favori/'.$this->urun->id)->assertRedirect('/giris');
        $this->get('/hesap/favoriler')->assertRedirect('/giris');

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_uye_favoriye_ekler_ve_ikinci_tikta_cikarir(): void
    {
        $uye = User::factory()->create();

        $this->actingAs($uye)->post('/favori/'.$this->urun->id)->assertRedirect();
        $this->assertDatabaseHas('favorites', ['user_id' => $uye->id, 'product_id' => $this->urun->id]);

        $this->actingAs($uye)->post('/favori/'.$this->urun->id)->assertRedirect();
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favoriler_sayfasi_yalniz_kendi_urunlerini_listeler(): void
    {
        $uye = User::factory()->create();
        $baska = User::factory()->create();
        $digeri = $this->urunYap('Siyah Klasik Ayakkabı');

        $uye->favoriteProducts()->attach($this->urun->id);
        $baska->favoriteProducts()->attach($digeri->id);

        $this->actingAs($uye)->get('/hesap/favoriler')
            ->assertOk()
            ->assertSee('Slim Fit Takım Elbise')
            ->assertDontSee('Siyah Klasik Ayakkabı');
    }

    public function test_bos_favori_sayfasi_yonlendirici_metin_gosterir(): void
    {
        $this->actingAs(User::factory()->create())->get('/hesap/favoriler')
            ->assertOk()
            ->assertSee('Henüz favori ürününüz yok');
    }

    public function test_satista_olmayan_urun_favoriye_eklenemez(): void
    {
        $gizli = $this->urunYap('Gizli Ürün', aktif: false);

        $this->actingAs(User::factory()->create())->post('/favori/'.$gizli->id)->assertNotFound();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_urun_kartinda_favori_durumu_gorunur(): void
    {
        $uye = User::factory()->create();

        $this->actingAs($uye)->get('/koleksiyonlar')->assertOk()->assertSee('aria-pressed="false"', false);

        $uye->favoriteProducts()->attach($this->urun->id);

        $this->actingAs($uye)->get('/koleksiyonlar')
            ->assertOk()
            ->assertSee('favori-aktif', false)
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_urun_silinince_favorisi_de_silinir(): void
    {
        $uye = User::factory()->create();
        $uye->favoriteProducts()->attach($this->urun->id);

        $this->urun->delete();

        $this->assertDatabaseCount('favorites', 0);
    }
}
