<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\YalnizYonetici;
use App\Models\Setting;
use App\Support\Metin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Vitrindeki sabit yazılar: ana sayfa girişi, bölüm başlıkları, randevu ve
 * iletişim sayfası metinleri, alt bilgi ve randevu kuralları.
 *
 * Bir alan BOŞ bırakılırsa varsayılan metin kullanılır (config/metinler.php);
 * alanda varsayılan soluk yazıyla görünür. Metinler her zaman düz yazı olarak
 * gösterilir (HTML çalışmaz).
 */
class SayfaMetinleri extends Page
{
    use YalnizYonetici;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?string $navigationLabel = 'Sayfa Metinleri';

    protected static ?string $title = 'Sayfa Metinleri';

    protected static string|\UnitEnum|null $navigationGroup = 'Vitrin';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'sayfa-metinleri';

    public ?array $data = [];

    public function mount(): void
    {
        $veri = Setting::etkinDegerler();
        $veri['randevu_kapali_gunler'] = array_map('strval', (array) ($veri['randevu_kapali_gunler'] ?? []));

        $this->form->fill($veri);
    }

    /** Boş bırakılınca kullanılan metni alanda soluk yazı olarak göster. */
    private function metin(string $ad, string $etiket, int $satir = 0): TextInput|Textarea
    {
        $alan = $satir > 0
            ? Textarea::make($ad)->rows($satir)->maxLength(1200)
            : TextInput::make($ad)->maxLength(300);

        return $alan->label($etiket)->placeholder(Metin::varsayilan($ad));
    }

    private function adresAlani(string $ad, string $etiket): TextInput
    {
        return TextInput::make($ad)
            ->label($etiket)
            ->placeholder(Metin::varsayilan($ad))
            ->helperText('Sitedeki sayfa için "/" ile başlayın (ör. /koleksiyonlar), başka site için https://… yazın.')
            ->rule('regex:/^(\/(?!\/)|https?:\/\/)/')
            ->validationMessages(['regex' => 'Bağlantı "/" ya da "https://" ile başlamalı.'])
            ->maxLength(255);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Metinler')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Ana sayfa')->icon('heroicon-o-home')->schema([
                            Section::make('Giriş bölümü (koyu açılış alanı)')
                                ->description('Boş bıraktığınız alan, soluk yazıyla görünen varsayılan metni kullanır.')
                                ->columns(2)
                                ->schema([
                                    $this->metin('ana_baslik', 'Büyük başlık', 2)
                                        ->helperText('Her satır ayrı bir satır olarak görünür. Örn: "Her özel" ve "anda parla."'),
                                    $this->metin('ana_alt', 'Giriş metni', 3)
                                        ->helperText('Başlığın altındaki açıklama.'),
                                    $this->metin('ana_dugme1_yazi', '1. düğme yazısı'),
                                    $this->adresAlani('ana_dugme1_adres', '1. düğme bağlantısı'),
                                    $this->metin('ana_dugme2_yazi', '2. düğme yazısı'),
                                    $this->adresAlani('ana_dugme2_adres', '2. düğme bağlantısı'),
                                    $this->metin('ana_not_baslik', 'Sağ alt not: büyük kelime')
                                        ->helperText('Örn: 3 kat'),
                                    $this->metin('ana_not_metin', 'Sağ alt not: açıklama'),
                                    FileUpload::make('ana_gorsel')
                                        ->label('Arka plan fotoğrafı')
                                        ->helperText('Yatay veya dikey olabilir; en az 1920 px genişlik. Üstüne koyu örtü biner, yazılar okunur kalır. Boşsa sitedeki varsayılan fotoğraf kullanılır.')
                                        ->disk('public')->directory('anasayfa')->image()->maxSize(6144)
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Bölüm başlıkları')
                                ->description('Ürün şeritlerinin üstündeki başlıklar.')
                                ->columns(2)
                                ->schema([
                                    $this->metin('bolum_one_cikanlar', 'Öne çıkan ürünler'),
                                    $this->metin('bolum_yeni', 'Yeni gelenler'),
                                    $this->metin('bolum_firsat', 'İndirimdeki ürünler'),
                                    $this->metin('bolum_kategoriler', 'Kategoriler'),
                                ]),
                        ]),

                        Tab::make('Mağaza randevusu')->icon('heroicon-o-calendar-days')->schema([
                            Section::make('Sayfa metni')
                                ->schema([
                                    $this->metin('randevu_giris', 'Giriş yazısı', 3),
                                    $this->metin('randevu_maddeler', 'Yan paneldeki maddeler', 4)
                                        ->helperText('Her satır ayrı bir madde olur.'),
                                ]),

                            Section::make('Randevu kuralları')
                                ->description('Müşteri yalnızca burada açık olan gün ve saatlerde randevu alabilir.')
                                ->columns(3)
                                ->schema([
                                    TextInput::make('randevu_baslangic')->label('İlk randevu saati')->placeholder('10:00')
                                        ->required()->regex('/^([01]\d|2[0-3]):[0-5]\d$/')
                                        ->validationMessages(['regex' => 'Saati 10:00 biçiminde yazın.']),
                                    TextInput::make('randevu_bitis')->label('Son randevu saati')->placeholder('19:30')
                                        ->required()->regex('/^([01]\d|2[0-3]):[0-5]\d$/')
                                        ->validationMessages(['regex' => 'Saati 19:30 biçiminde yazın.'])
                                        ->rule(fn (\Filament\Schemas\Components\Utilities\Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                                            if (preg_match('/^\d\d:\d\d$/', (string) $get('randevu_baslangic')) && $value <= $get('randevu_baslangic')) {
                                                $fail('Son saat, ilk saatten sonra olmalı.');
                                            }
                                        }),
                                    Select::make('randevu_aralik')->label('Randevu aralığı')
                                        ->options([15 => '15 dakika', 20 => '20 dakika', 30 => '30 dakika', 45 => '45 dakika', 60 => '1 saat'])
                                        ->required(),
                                    TextInput::make('randevu_kapasite')->label('Aynı saate en fazla')->numeric()->minValue(1)->maxValue(20)->suffix('randevu')->required()
                                        ->helperText('Mağazada aynı anda kaç müşteriyle ilgilenebilirsiniz.'),
                                    TextInput::make('randevu_ileri_gun')->label('En fazla kaç gün sonrasına')->numeric()->minValue(1)->maxValue(365)->suffix('gün')->required(),
                                    CheckboxList::make('randevu_kapali_gunler')
                                        ->label('Kapalı günler')
                                        ->options(['1' => 'Pazartesi', '2' => 'Salı', '3' => 'Çarşamba', '4' => 'Perşembe', '5' => 'Cuma', '6' => 'Cumartesi', '0' => 'Pazar'])
                                        ->columns(2)
                                        ->helperText('İşaretlenen günlerde randevu alınamaz.'),
                                ]),
                        ]),

                        Tab::make('İletişim sayfası')->icon('heroicon-o-phone')->schema([
                            Section::make()->schema([
                                $this->metin('iletisim_giris', 'Giriş yazısı', 3),
                                $this->metin('iletisim_whatsapp_not', 'WhatsApp kartındaki not'),
                                TextInput::make('iletisim_calisma_saatleri')
                                    ->label('Çalışma saatleri')
                                    ->placeholder('Hafta içi 09:30–21:00, Pazar 11:00–20:00')
                                    ->helperText('Boşsa sayfada "Çalışma saatleri" kartı görünmez.')
                                    ->maxLength(200),
                                $this->metin('iletisim_maddeler', 'Mağaza kutusundaki maddeler', 4)
                                    ->helperText('Her satır ayrı madde. Ücretsiz kargo satırı Site Ayarları\'ndaki eşikten kendiliğinden eklenir.'),
                            ]),
                        ]),

                        Tab::make('Alt bilgi')->icon('heroicon-o-rectangle-group')->schema([
                            Section::make()->schema([
                                $this->metin('alt_aciklama', 'Marka açıklaması', 3),
                                $this->metin('alt_slogan', 'Slogan'),
                                $this->metin('alt_odeme', 'Ödeme rozetleri', 4)
                                    ->helperText('Her satır bir rozet: VISA, Mastercard, TROY, PayTR… Yalnızca kabul ettiğiniz yöntemleri yazın.'),
                            ]),
                        ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->formIcerigi()]);
    }

    private function formIcerigi(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('save')
            ->footer([
                Actions::make([
                    Action::make('save')->label('Kaydet')->submit('save'),
                ]),
            ]);
    }

    public function save(): void
    {
        Setting::kaydet($this->form->getState());

        Notification::make()->title('Metinler kaydedildi')->success()->send();
    }
}
