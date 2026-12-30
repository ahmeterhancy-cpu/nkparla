<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HakkimizdaTest extends TestCase
{
    use RefreshDatabase;

    public function test_sayfa_acilir_ve_metin_gorunur(): void
    {
        $this->get('/hakkimizda')
            ->assertOk()
            ->assertSee('Şıklığın ve Kalitenin', false)
            ->assertSee('Geniş ürün yelpazemiz')
            ->assertSee('Sünnet kıyafetleri')
            ->assertSee('Vizyonumuz')
            ->assertSee('Misyonumuz')
            ->assertSee('Her Yaşta Şıklık, Her Detayda Kalite.', false)
            ->assertSee(route('appointment.form'), false);
    }

    public function test_gorsel_yokken_de_acilir_galeri_cizilmez(): void
    {
        $this->get('/hakkimizda')->assertOk()->assertDontSee('hk-galeri', false);
    }

    public function test_panelden_yuklenen_gorseller_sayfada_gorunur(): void
    {
        Setting::kaydet([
            'hakkimizda_kapak' => 'hakkimizda/kapak.jpg',
            'hakkimizda_gorsel_1' => 'hakkimizda/giris.jpg',
            'hakkimizda_gorsel_2' => 'hakkimizda/ic-1.jpg',
        ]);

        $this->get('/hakkimizda')
            ->assertOk()
            ->assertSee('storage/hakkimizda/kapak.jpg', false)
            ->assertSee('storage/hakkimizda/giris.jpg', false)
            ->assertSee('storage/hakkimizda/ic-1.jpg', false)
            ->assertSee('hk-galeri-1', false);
    }

    public function test_menu_footer_ve_site_haritasinda_baglanti_var(): void
    {
        $this->get('/')->assertOk()->assertSee(route('about'), false);
        $this->get('/sitemap.xml')->assertSee('hakkimizda', false);
    }
}
