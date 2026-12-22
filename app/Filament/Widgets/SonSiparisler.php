<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Yetki;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Panoda son 8 sipariş; ödemesi alınmayanlar da görünür ama soluk renkte. */
class SonSiparisler extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Son siparişler';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Order::query()->latest()->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Order $kayit) => OrderResource::getUrl('edit', ['record' => $kayit]))
            ->columns([
                TextColumn::make('number')->label('Sipariş')->weight('medium'),
                TextColumn::make('customer_name')->label('Müşteri'),
                TextColumn::make('created_at')->label('Tarih')->dateTime('d.m.Y H:i'),
                TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (Order $kayit) => $kayit->status_label)
                    ->color(fn (Order $kayit) => match (true) {
                        $kayit->payment_status !== 'paid' => 'gray',
                        in_array($kayit->status, ['paid', 'preparing'], true) => 'warning',
                        $kayit->status === 'cancelled' => 'danger',
                        default => 'success',
                    }),
                TextColumn::make('grand_total')
                    ->label('Tutar')
                    ->money('TRY')
                    ->alignEnd()
                    ->visible(fn () => Yetki::yonetici()),
            ])
            ->emptyStateHeading('Henüz sipariş yok');
    }
}
