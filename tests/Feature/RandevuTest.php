<?php

namespace Tests\Feature;

use App\Mail\RandevuAlindi;
use App\Mail\RandevuTalebi;
use App\Models\Randevu;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RandevuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config([
            'shop.siparis_bildirim_epostasi' => 'magaza@example.test',
            'shop.randevu.kapali_gunler' => [],
            'shop.randevu.kapasite' => 2,
            'shop.randevu.baslangic' => '10:00',
            'shop.randevu.bitis' => '12:00',
            'shop.randevu.aralik' => 30,
        ]);
    }

    private function gun(int $ileri = 3): string
    {
        return CarbonImmutable::today()->addDays($ileri)->toDateString();
    }

    private function veri(array $ek = []): array
    {
        return array_merge([
            'ad' => 'Ayşe Yılmaz',
            'telefon' => '0541 307 71 59',
            'eposta' => 'ayse@example.test',
            'tarih' => $this->gun(),
            'saat' => '10:30',
            'kisi_sayisi' => 2,
            'konu' => 'damatlik',
            'not' => 'Lacivert düşünüyoruz',
            'kvkk_onay' => '1',
        ], $ek);
    }

    public function test_sayfa_acilir_ve_menude_baglanti_var(): void
    {
        $this->get('/magaza-randevusu')->assertOk()->assertSee('Mağaza Randevusu')->assertSee('Randevu talebi gönder');
        $this->get('/')->assertOk()->assertSee(route('appointment.form'), false);
    }

    public function test_randevu_kaydedilir_ve_iki_yone_mail_gider(): void
    {
        $this->post('/magaza-randevusu', $this->veri())->assertRedirect('/magaza-randevusu');

        $r = Randevu::sole();
        $this->assertSame('beklemede', $r->durum);
        $this->assertSame('10:30', $r->saat);
        $this->assertNotNull($r->kvkk_onay_at);

        Mail::assertSent(RandevuTalebi::class, fn ($m) => $m->hasTo('magaza@example.test'));
        Mail::assertSent(RandevuAlindi::class, fn ($m) => $m->hasTo('ayse@example.test'));

        $this->get('/magaza-randevusu')->assertSee('Talebiniz alındı');
    }

    public function test_eposta_birakilmazsa_musteriye_mail_gitmez(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['eposta' => '']))->assertSessionHasNoErrors();

        Mail::assertSent(RandevuTalebi::class, 1);
        Mail::assertNotSent(RandevuAlindi::class);
    }

    public function test_gecmis_tarih_reddedilir(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['tarih' => $this->gun(-1)]))->assertSessionHasErrors('tarih');
        $this->assertSame(0, Randevu::count());
    }

    public function test_cok_ileri_tarih_reddedilir(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['tarih' => $this->gun(400)]))->assertSessionHasErrors('tarih');
    }

    public function test_kapali_gun_reddedilir(): void
    {
        $gun = CarbonImmutable::today()->addDays(3);
        config(['shop.randevu.kapali_gunler' => [(string) $gun->dayOfWeek]]);

        $this->post('/magaza-randevusu', $this->veri(['tarih' => $gun->toDateString()]))->assertSessionHasErrors('tarih');
    }

    public function test_calisma_saati_disindaki_saat_reddedilir(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['saat' => '03:00']))->assertSessionHasErrors('saat');
    }

    public function test_dolu_dilim_alinmaz_iptal_edilen_yer_acar(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['ad' => 'Bir']))->assertSessionHasNoErrors();
        $this->post('/magaza-randevusu', $this->veri(['ad' => 'İki']))->assertSessionHasNoErrors();
        $this->post('/magaza-randevusu', $this->veri(['ad' => 'Üç']))->assertSessionHasErrors('saat');
        $this->assertSame(2, Randevu::count());

        Randevu::first()->update(['durum' => 'iptal']);

        $this->post('/magaza-randevusu', $this->veri(['ad' => 'Üç']))->assertSessionHasNoErrors();
        $this->assertSame(3, Randevu::count());
    }

    public function test_saat_listesi_dolu_dilimi_gostermez(): void
    {
        $this->post('/magaza-randevusu', $this->veri());
        $this->post('/magaza-randevusu', $this->veri(['ad' => 'İki']));

        $saatler = $this->getJson('/magaza-randevusu/saatler?tarih='.$this->gun())->assertOk()->json('saatler');

        $this->assertNotContains('10:30', $saatler);
        $this->assertContains('10:00', $saatler);
        $this->assertContains('12:00', $saatler);
    }

    public function test_gecersiz_tarih_icin_saat_listesi_bos_doner(): void
    {
        $this->getJson('/magaza-randevusu/saatler?tarih=abc')->assertOk()->assertJson(['saatler' => []]);
        $this->getJson('/magaza-randevusu/saatler?tarih='.$this->gun(-2))->assertOk()->assertJson(['saatler' => []]);
    }

    public function test_kvkk_onayi_ve_telefon_zorunlu(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['kvkk_onay' => null]))->assertSessionHasErrors('kvkk_onay');
        $this->post('/magaza-randevusu', $this->veri(['telefon' => 'abc']))->assertSessionHasErrors('telefon');
        $this->assertSame(0, Randevu::count());
    }

    public function test_bot_tuzagi_dolarsa_kayit_acilmaz(): void
    {
        $this->post('/magaza-randevusu', $this->veri(['web_sitesi' => 'http://spam.test']))->assertRedirect('/magaza-randevusu');

        $this->assertSame(0, Randevu::count());
        Mail::assertNothingSent();
    }

    public function test_panelde_listelenir_ve_durum_degisir(): void
    {
        $this->post('/magaza-randevusu', $this->veri());
        $yonetici = User::factory()->create(['role' => 'admin']);

        $this->actingAs($yonetici)->get('/admin/randevular')->assertOk();

        $r = Randevu::sole();
        \Livewire\Livewire::actingAs($yonetici)
            ->test(\App\Filament\Resources\Randevular\Pages\EditRandevu::class, ['record' => $r->getKey()])
            ->fillForm(['durum' => 'onaylandi', 'yonetici_notu' => 'Arandı'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('onaylandi', $r->fresh()->durum);
        $this->assertSame('Ayşe Yılmaz', $r->fresh()->ad); // müşteri alanları değişmez
    }

    public function test_site_haritasinda_var(): void
    {
        $this->get('/sitemap.xml')->assertSee('magaza-randevusu', false);
    }
}
