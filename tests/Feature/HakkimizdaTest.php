<?php

namespace Tests\Feature;

use App\Filament\Resources\Sayfalar\Pages\CreateSayfa;
use App\Filament\Resources\Sayfalar\Pages\EditSayfa;
use App\Models\LegalDocument;
use App\Models\Sayfa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Panelden düzenlenen kurumsal sayfalar (Hakkımızda gibi). */
class HakkimizdaTest extends TestCase
{
    use RefreshDatabase;

    public function test_hakkimizda_hazir_metinle_gelir(): void
    {
        $this->get('/hakkimizda')
            ->assertOk()
            ->assertSee('Şıklığın ve Kalitenin Buluşma Noktası', false)
            ->assertSee('Vizyonumuz')
            ->assertSee('Misyonumuz')
            ->assertSee('Sünnet kıyafetleri')
            ->assertSee('Her Yaşta Şıklık, Her Detayda Kalite.', false)
            ->assertSee(route('appointment.form'), false);

        $this->get('/sayfa/hakkimizda')->assertOk();
    }

    public function test_panelden_degisen_metin_ve_gorsel_sitede_gorunur(): void
    {
        $sayfa = Sayfa::where('slug', 'hakkimizda')->firstOrFail();
        $sayfa->update([
            'kapak_baslik' => 'Yeni Büyük Başlık',
            'icerik' => '<p>Panelden yazılan özel paragraf.</p>',
            'kapak' => 'sayfalar/kapak.jpg',
            'galeri' => ['sayfalar/g1.jpg', 'sayfalar/g2.jpg'],
        ]);

        $this->get('/hakkimizda')
            ->assertOk()
            ->assertSee('Yeni Büyük Başlık')
            ->assertSee('Panelden yazılan özel paragraf.')
            ->assertSee('storage/sayfalar/kapak.jpg', false)
            ->assertSee('storage/sayfalar/g1.jpg', false)
            ->assertSee('storage/sayfalar/g2.jpg', false)
            ->assertDontSee('Misyonumuz');
    }

    public function test_zengin_metindeki_zararli_kod_temizlenir(): void
    {
        Sayfa::where('slug', 'hakkimizda')->update(['icerik' => '<p>Merhaba</p><script>alert(1)</script>']);

        $this->get('/hakkimizda')->assertOk()->assertSee('Merhaba')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_yeni_sayfa_sayfa_adresinde_acilir_ve_footerda_gorunur(): void
    {
        Sayfa::create(['baslik' => 'Kurumsal Bilgiler', 'slug' => 'kurumsal-bilgiler', 'icerik' => '<p>Detaylar</p>', 'sira' => 5]);

        $this->get('/sayfa/kurumsal-bilgiler')->assertOk()->assertSee('Detaylar');
        $this->get('/')->assertOk()->assertSee('Kurumsal Bilgiler')->assertSee('/sayfa/kurumsal-bilgiler', false);
        $this->get('/sitemap.xml')->assertSee('kurumsal-bilgiler', false);
    }

    public function test_yayinda_olmayan_ve_olmayan_sayfa_404(): void
    {
        Sayfa::where('slug', 'hakkimizda')->update(['yayinda' => false]);

        $this->get('/hakkimizda')->assertNotFound();
        $this->get('/sayfa/yok-boyle-bir-sayfa')->assertNotFound();
    }

    public function test_footerda_goster_kapaliysa_baglanti_cikmaz(): void
    {
        Sayfa::where('slug', 'hakkimizda')->update(['footerda_goster' => false]);

        $this->get('/')->assertOk()->assertDontSee('href="'.route('about').'"', false);
        $this->get('/hakkimizda')->assertOk(); // sayfa yine açılır
    }

    public function test_yasal_metinler_etkilenmez(): void
    {
        LegalDocument::publish('kvkk', 'KVKK Aydınlatma Metni', 'Yasal metin', '1.0');

        $this->get('/sayfa/kvkk')->assertOk()->assertSee('Yasal metin');
    }

    public function test_panelde_duzenlenir_yeni_sayfa_eklenir_ve_yasal_adres_reddedilir(): void
    {
        $yonetici = User::factory()->create(['role' => 'admin']);
        LegalDocument::publish('kvkk', 'KVKK', 'Metin', '1.0');

        $this->actingAs($yonetici)->get('/admin/sayfalar')->assertOk()->assertSee('Hakkımızda');

        $sayfa = Sayfa::where('slug', 'hakkimizda')->firstOrFail();
        Livewire::actingAs($yonetici)
            ->test(EditSayfa::class, ['record' => $sayfa->getKey()])
            ->fillForm(['ozet' => 'Güncel giriş metni'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Güncel giriş metni', $sayfa->fresh()->ozet);

        Livewire::actingAs($yonetici)->test(CreateSayfa::class)
            ->fillForm(['baslik' => 'Deneme', 'slug' => 'kvkk'])
            ->call('create')
            ->assertHasFormErrors(['slug']);

        Livewire::actingAs($yonetici)->test(CreateSayfa::class)
            ->fillForm(['baslik' => 'Deneme', 'slug' => 'deneme-sayfasi'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(Sayfa::where('slug', 'deneme-sayfasi')->exists());
    }

    public function test_personel_sayfalari_goremez(): void
    {
        $personel = User::factory()->create(['role' => 'staff']);

        $this->actingAs($personel)->get('/admin/sayfalar')->assertForbidden();
    }
}
