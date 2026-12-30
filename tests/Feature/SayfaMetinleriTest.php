<?php

namespace Tests\Feature;

use App\Filament\Pages\SayfaMetinleri;
use App\Models\Randevu;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Vitrindeki sabit yazıların panelden düzenlenmesi. */
class SayfaMetinleriTest extends TestCase
{
    use RefreshDatabase;

    private User $yonetici;

    protected function setUp(): void
    {
        parent::setUp();

        $this->yonetici = User::factory()->create(['role' => 'admin']);
    }

    private function kaydet(array $veri)
    {
        return Livewire::actingAs($this->yonetici)
            ->test(SayfaMetinleri::class)
            ->fillForm($veri)
            ->call('save')
            ->assertHasNoFormErrors();
    }

    /** Zorunlu randevu alanları form dolu gelir; yalnız değişeni verelim. */
    private function temel(array $ek = []): array
    {
        return array_merge([
            'randevu_baslangic' => '10:00',
            'randevu_bitis' => '19:30',
            'randevu_aralik' => 30,
            'randevu_kapasite' => 2,
            'randevu_ileri_gun' => 60,
        ], $ek);
    }

    public function test_bos_alanlar_varsayilan_metni_kullanir(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('anda parla.', false)
            ->assertSee('Koleksiyonu keşfet')
            ->assertSee('Osmaniye Caddesi’nde tek adres.', false);
        $this->get('/magaza-randevusu')->assertSee('Randevu ücretsizdir.');
        $this->get('/iletisim')->assertSee('en hızlı yanıtı');
        $this->get('/')->assertSee('Her Özel Anda Parla.');
    }

    public function test_ana_sayfa_girisi_panelden_degisir(): void
    {
        $this->kaydet($this->temel([
            'ana_baslik' => "Yeni özel\nbaşlık.",
            'ana_alt' => 'Yeni giriş cümlesi',
            'ana_dugme1_yazi' => 'Hemen incele',
            'ana_dugme1_adres' => '/kategori/takim-elbise',
            'ana_dugme2_yazi' => 'Bize yazın',
            'ana_dugme2_adres' => 'https://wa.me/905000000000',
            'ana_not_baslik' => '5 yıl',
            'ana_not_metin' => 'Kalite garantisi',
            'bolum_kategoriler' => 'Reyonlarımız',
        ]));

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/Yeni özel<br>\s*başlık\./u', $html);
        $this->assertStringContainsString('Yeni giriş cümlesi', $html);
        $this->assertStringContainsString('Hemen incele', $html);
        $this->assertStringContainsString('/kategori/takim-elbise', $html);
        $this->assertStringContainsString('https://wa.me/905000000000', $html);
        $this->assertStringContainsString('5 yıl', $html);
        $this->assertStringContainsString('Kalite garantisi', $html);
        $this->assertStringNotContainsString('Koleksiyonu keşfet', $html);
    }

    public function test_html_girilse_bile_calismaz(): void
    {
        $this->kaydet($this->temel(['ana_baslik' => '<script>alert(1)</script>Merhaba', 'alt_slogan' => '<b>kalın</b>']));

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;Merhaba', $html);
        $this->assertStringNotContainsString('<b>kalın</b>', $html);
    }

    public function test_tehlikeli_baglanti_kaydedilemez(): void
    {
        Livewire::actingAs($this->yonetici)
            ->test(SayfaMetinleri::class)
            ->fillForm($this->temel(['ana_dugme1_adres' => 'javascript:alert(1)']))
            ->call('save')
            ->assertHasFormErrors(['ana_dugme1_adres']);
    }

    public function test_arka_plan_fotografi_yuklenir_ve_kullanilir(): void
    {
        Storage::fake('public');

        $this->kaydet($this->temel(['ana_gorsel' => UploadedFile::fake()->image('kapak.jpg', 1600, 900)]));

        $yol = Setting::tumu()['ana_gorsel'];
        $this->assertStringStartsWith('anasayfa/', $yol);
        Storage::disk('public')->assertExists($yol);

        $this->get('/')->assertSee('storage/'.$yol, false);
    }

    public function test_randevu_kurallari_panelden_degisir(): void
    {
        $gun = CarbonImmutable::today()->addDays(3);

        $this->kaydet($this->temel([
            'randevu_baslangic' => '12:00',
            'randevu_bitis' => '13:00',
            'randevu_aralik' => 30,
            'randevu_kapasite' => 1,
            'randevu_kapali_gunler' => [(string) $gun->dayOfWeek],
        ]));

        // Kapalı gün: boş saat yok
        $this->getJson('/magaza-randevusu/saatler?tarih='.$gun->toDateString())->assertJson(['saatler' => []]);

        // Açık gün: yeni saat aralığı
        $acik = $gun->addDay();
        $this->getJson('/magaza-randevusu/saatler?tarih='.$acik->toDateString())
            ->assertJson(['saatler' => ['12:00', '12:30', '13:00']]);

        // Kapasite 1: dolunca saat kalkar
        Randevu::create(['ad' => 'A', 'telefon' => '5551112233', 'tarih' => $acik->toDateString(), 'saat' => '12:30', 'kisi_sayisi' => 1, 'konu' => 'diger']);
        $this->getJson('/magaza-randevusu/saatler?tarih='.$acik->toDateString())
            ->assertJson(['saatler' => ['12:00', '13:00']]);
    }

    public function test_kapali_gunler_bosaltilinca_tum_gunler_acilir(): void
    {
        $gun = CarbonImmutable::today()->addDays(3);

        $this->kaydet($this->temel(['randevu_kapali_gunler' => [(string) $gun->dayOfWeek]]));
        $this->getJson('/magaza-randevusu/saatler?tarih='.$gun->toDateString())->assertJson(['saatler' => []]);

        $this->kaydet($this->temel(['randevu_kapali_gunler' => []]));
        $this->assertNotEmpty($this->getJson('/magaza-randevusu/saatler?tarih='.$gun->toDateString())->json('saatler'));
    }

    public function test_randevu_saat_kurallari_dogrulanir(): void
    {
        Livewire::actingAs($this->yonetici)->test(SayfaMetinleri::class)
            ->fillForm($this->temel(['randevu_baslangic' => '25:99']))
            ->call('save')->assertHasFormErrors(['randevu_baslangic']);

        Livewire::actingAs($this->yonetici)->test(SayfaMetinleri::class)
            ->fillForm($this->temel(['randevu_baslangic' => '15:00', 'randevu_bitis' => '10:00']))
            ->call('save')->assertHasFormErrors(['randevu_bitis']);
    }

    public function test_randevu_iletisim_ve_alt_bilgi_metinleri_degisir(): void
    {
        $this->kaydet($this->temel([
            'randevu_giris' => 'Randevu giriş yazısı değişti',
            'randevu_maddeler' => "Birinci madde\nİkinci madde",
            'iletisim_giris' => 'İletişim girişi değişti',
            'iletisim_whatsapp_not' => 'WhatsApp notu değişti',
            'iletisim_maddeler' => 'Tek madde',
            'iletisim_calisma_saatleri' => 'Her gün 10-20',
            'alt_aciklama' => 'Yeni marka açıklaması',
            'alt_slogan' => 'Yeni slogan',
            'alt_odeme' => "VISA\nMastercard",
        ]));

        $this->get('/magaza-randevusu')->assertSee('Randevu giriş yazısı değişti')->assertSee('İkinci madde')->assertDontSee('Randevu ücretsizdir.');
        $this->get('/iletisim')->assertSee('İletişim girişi değişti')->assertSee('WhatsApp notu değişti')->assertSee('Tek madde')->assertSee('Her gün 10-20')->assertDontSee('Türkiye’nin her yerine kargo', false);

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('Yeni marka açıklaması', $html);
        $this->assertStringContainsString('Yeni slogan', $html);
        $this->assertStringContainsString('<b>Mastercard</b>', $html);
        $this->assertStringNotContainsString('<b>TROY</b>', $html);
    }

    public function test_alani_bosaltinca_varsayilana_donulur(): void
    {
        $this->kaydet($this->temel(['alt_slogan' => 'Geçici slogan']));
        $this->get('/')->assertSee('Geçici slogan');

        $this->kaydet($this->temel(['alt_slogan' => '']));
        $this->get('/')->assertSee('Her Özel Anda Parla.')->assertDontSee('Geçici slogan');
    }

    public function test_personel_ekrani_goremez(): void
    {
        $personel = User::factory()->create(['role' => 'staff']);

        $this->actingAs($personel)->get('/admin/sayfa-metinleri')->assertForbidden();
        $this->actingAs($this->yonetici)->get('/admin/sayfa-metinleri')->assertOk()->assertSee('Sayfa Metinleri');
    }
}
