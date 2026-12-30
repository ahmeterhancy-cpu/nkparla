<?php

namespace App\Filament\Resources\Sayfalar;

use App\Filament\Concerns\YalnizYonetici;
use App\Filament\Resources\Sayfalar\Pages\CreateSayfa;
use App\Filament\Resources\Sayfalar\Pages\EditSayfa;
use App\Filament\Resources\Sayfalar\Pages\ListSayfalar;
use App\Models\LegalDocument;
use App\Models\Sayfa;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Kurumsal sayfalar (Hakkımızda gibi): metin, fotoğraf ve galeri panelden
 * düzenlenir. Yeni sayfa eklenince adresi /sayfa/{adres} olur; istenirse
 * alt bilgide de bağlantısı çıkar.
 */
class SayfaResource extends Resource
{
    use YalnizYonetici;

    protected static ?string $model = Sayfa::class;

    protected static ?string $slug = 'sayfalar';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Sayfalar';

    protected static ?string $modelLabel = 'sayfa';

    protected static ?string $pluralModelLabel = 'sayfalar';

    protected static string|\UnitEnum|null $navigationGroup = 'Vitrin';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sayfa')
                ->columns(2)
                ->schema([
                    TextInput::make('baslik')
                        ->label('Sayfa adı')
                        ->helperText('Alt bilgideki bağlantıda ve tarayıcı sekmesinde görünür. Örn: Hakkımızda')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                            if ($operation === 'create' && blank($get('slug'))) {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        }),

                    TextInput::make('slug')
                        ->label('Adres')
                        ->prefix('/sayfa/')
                        ->helperText('Küçük harf, rakam ve tire. Yayınlandıktan sonra değiştirmeyin; bağlantılar bozulur. "hakkimizda" ayrıca /hakkimizda adresinde de açılır.')
                        ->required()
                        ->maxLength(120)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->unique(ignoreRecord: true)
                        ->rule(Rule::notIn(LegalDocument::query()->pluck('slug')->all()))
                        ->validationMessages([
                            'regex' => 'Yalnızca küçük harf, rakam ve tire kullanın (ör. kurumsal-bilgiler).',
                            'not_in' => 'Bu adres yasal metinlerde kullanılıyor, başka bir adres seçin.',
                        ]),

                    TextInput::make('ust_baslik')
                        ->label('Kapak: küçük etiket')
                        ->placeholder('PARLA NK')
                        ->maxLength(80),

                    TextInput::make('kapak_baslik')
                        ->label('Kapak: büyük başlık')
                        ->helperText('Boş bırakılırsa sayfa adı kullanılır.')
                        ->maxLength(160),

                    Textarea::make('ozet')
                        ->label('Kapak: giriş metni')
                        ->helperText('Başlığın hemen altında, büyükçe görünen 2-3 cümle.')
                        ->rows(3)
                        ->maxLength(600)
                        ->columnSpanFull(),
                ]),

            Section::make('İçerik')
                ->schema([
                    RichEditor::make('icerik')
                        ->label('Sayfa metni')
                        ->helperText('Başlık, kalın/italik, liste, alıntı ve fotoğraf ekleyebilirsiniz. Fotoğraf için araç çubuğundaki ataç (dosya) düğmesini kullanın.')
                        ->toolbarButtons([
                            ['bold', 'italic', 'underline', 'link'],
                            ['h2', 'h3'],
                            ['blockquote', 'bulletList', 'orderedList'],
                            ['attachFiles'],
                            ['undo', 'redo'],
                        ])
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('sayfalar')
                        ->fileAttachmentsAcceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                        ->fileAttachmentsMaxSize(6144)
                        ->columnSpanFull(),
                ]),

            Section::make('Fotoğraflar')
                ->columns(2)
                ->schema([
                    FileUpload::make('kapak')
                        ->label('Kapak fotoğrafı')
                        ->helperText('Yatay, en az 1920×1000 px. Üstüne koyu bir örtü biner. Boşsa ana sayfadaki fotoğraf kullanılır.')
                        ->disk('public')->directory('sayfalar')->image()->maxSize(6144),

                    FileUpload::make('galeri')
                        ->label('Galeri')
                        ->helperText('Sayfanın altında fotoğraf ızgarası olarak görünür. Sürükleyerek sıralayın.')
                        ->disk('public')->directory('sayfalar')->image()->multiple()->reorderable()->maxFiles(12)->maxSize(6144),
                ]),

            Section::make('Yayın')
                ->columns(4)
                ->schema([
                    Toggle::make('yayinda')->label('Yayında')->default(true)->inline(false),
                    Toggle::make('footerda_goster')->label('Alt bilgide bağlantı')->default(true)->inline(false),
                    Toggle::make('cta_goster')->label('Altta randevu bandı')->default(true)->inline(false),
                    TextInput::make('sira')->label('Sıra')->numeric()->default(0)->helperText('Küçük olan önce.'),
                    TextInput::make('meta_aciklama')
                        ->label('Arama motoru açıklaması')
                        ->helperText('Google sonuçlarında görünen kısa özet (en çok 300 karakter).')
                        ->maxLength(300)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sira')
            ->reorderable('sira')
            ->columns([
                TextColumn::make('baslik')->label('Sayfa')->searchable()->weight('medium'),
                TextColumn::make('slug')->label('Adres')->prefix('/')->color('gray')->copyable(),
                ToggleColumn::make('yayinda')->label('Yayında'),
                ToggleColumn::make('footerda_goster')->label('Alt bilgide'),
                TextColumn::make('updated_at')->label('Güncellendi')->dateTime('d.m.Y H:i')->sortable(),
            ])
            ->recordActions([
                Action::make('ac')
                    ->label('Sayfayı aç')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Sayfa $kayit) => $kayit->adres())
                    ->openUrlInNewTab(),
                EditAction::make()->label('Düzenle'),
                DeleteAction::make()->label('Sil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()->label('Sil')]),
            ])
            ->emptyStateHeading('Henüz sayfa yok')
            ->emptyStateDescription('"Yeni sayfa" ile Hakkımızda gibi kurumsal sayfalar ekleyin.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSayfalar::route('/'),
            'create' => CreateSayfa::route('/create'),
            'edit' => EditSayfa::route('/{record}/edit'),
        ];
    }
}
