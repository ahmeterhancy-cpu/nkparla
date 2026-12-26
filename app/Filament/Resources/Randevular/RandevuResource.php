<?php

namespace App\Filament\Resources\Randevular;

use App\Filament\Resources\Randevular\Pages\EditRandevu;
use App\Filament\Resources\Randevular\Pages\ListRandevular;
use App\Models\Randevu;
use App\Support\Yetki;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Mağaza (prova) randevu talepleri.
 *
 * Kayıtları müşteri açar; panelden yalnız durum ve iç not değişir.
 * Günlük iş olduğu için personel de görür ve durumu güncelleyebilir;
 * silmek yalnız yöneticide.
 */
class RandevuResource extends Resource
{
    protected static ?string $model = Randevu::class;

    protected static ?string $slug = 'randevular';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Randevular';

    protected static ?string $modelLabel = 'randevu';

    protected static ?string $pluralModelLabel = 'randevular';

    protected static ?int $navigationSort = 1;

    protected static string|\UnitEnum|null $navigationGroup = 'Satış';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Müşteri')
                ->columns(2)
                ->schema([
                    TextInput::make('ad')->label('Ad soyad')->disabled(),
                    TextInput::make('telefon')->label('Telefon')->disabled(),
                    TextInput::make('eposta')->label('E-posta')->disabled(),
                    Select::make('konu')->label('Konu')->options(Randevu::KONULAR)->disabled(),
                    TextInput::make('kisi_sayisi')->label('Kişi sayısı')->disabled(),
                    Textarea::make('not')->label('Müşteri notu')->rows(2)->disabled()->columnSpanFull(),
                ]),

            Section::make('Randevu')
                ->columns(3)
                ->schema([
                    TextInput::make('tarih')->label('Tarih')->disabled()
                        ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('d.m.Y') : null),
                    TextInput::make('saat')->label('Saat')->disabled(),
                    Select::make('durum')->label('Durum')->options(Randevu::DURUMLAR)->required(),
                    Textarea::make('yonetici_notu')
                        ->label('İç not (müşteri görmez)')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderBy('tarih')->orderBy('saat'))
            ->columns([
                TextColumn::make('tarih')->label('Tarih')->date('d.m.Y')->sortable()
                    ->description(fn (Randevu $r) => $r->tarih->translatedFormat('l')),
                TextColumn::make('saat')->label('Saat')->sortable()->weight('medium'),
                TextColumn::make('ad')->label('Müşteri')->searchable()->description(fn (Randevu $r) => $r->konu_adi),
                TextColumn::make('telefon')->label('Telefon')->searchable()->copyable(),
                TextColumn::make('kisi_sayisi')->label('Kişi')->alignCenter(),
                TextColumn::make('durum')->label('Durum')->badge()
                    ->formatStateUsing(fn (string $state) => Randevu::DURUMLAR[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'beklemede' => 'warning',
                        'onaylandi' => 'info',
                        'tamamlandi' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Talep')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('durum')->label('Durum')->options(Randevu::DURUMLAR)
                    ->default('beklemede'),
                SelectFilter::make('konu')->label('Konu')->options(Randevu::KONULAR),
            ])
            ->recordActions([
                Action::make('onayla')
                    ->label('Onayla')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->visible(fn (Randevu $r) => $r->durum === 'beklemede')
                    ->action(fn (Randevu $r) => $r->update(['durum' => 'onaylandi'])),

                Action::make('tamamla')
                    ->label('Geldi')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Randevu $r) => in_array($r->durum, ['beklemede', 'onaylandi'], true))
                    ->action(fn (Randevu $r) => $r->update(['durum' => 'tamamlandi'])),

                Action::make('iptal')
                    ->label('İptal')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (Randevu $r) => in_array($r->durum, ['beklemede', 'onaylandi'], true))
                    ->action(fn (Randevu $r) => $r->update(['durum' => 'iptal'])),

                EditAction::make()->label('Aç'),
                DeleteAction::make()->authorize(fn () => Yetki::yonetici())->label('Sil'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorize(fn () => Yetki::yonetici())->label('Sil'),
                ]),
            ])
            ->emptyStateHeading('Bekleyen randevu yok')
            ->emptyStateDescription('Müşteriler "Mağaza Randevusu" sayfasından talep gönderdiğinde burada görünür.');
    }

    public static function getNavigationBadge(): ?string
    {
        $bekleyen = Randevu::where('durum', 'beklemede')->count();

        return $bekleyen > 0 ? (string) $bekleyen : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRandevular::route('/'),
            'edit' => EditRandevu::route('/{record}/edit'),
        ];
    }
}
