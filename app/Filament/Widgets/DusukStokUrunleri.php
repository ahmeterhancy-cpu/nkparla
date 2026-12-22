<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Toplam satılabilir stoğu "düşük stok eşiği" altında kalan, satıştaki ürünler (en azdan çoğa). */
class DusukStokUrunleri extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Stoğu azalan ürünler';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Product::query()
                ->where('is_active', true)
                ->where('total_stock', '<=', (int) config('shop.dusuk_stok_esigi') * 3)
                ->orderBy('total_stock')
                ->limit(8))
            ->paginated(false)
            ->recordUrl(fn (Product $kayit) => ProductResource::getUrl('edit', ['record' => $kayit]))
            ->columns([
                TextColumn::make('name')->label('Ürün')->weight('medium')->limit(46),
                TextColumn::make('base_sku')->label('Kod'),
                TextColumn::make('total_stock')
                    ->label('Satılabilir stok')
                    ->badge()
                    ->alignEnd()
                    ->color(fn (int $state) => match (true) {
                        $state < 1 => 'danger',
                        $state <= (int) config('shop.dusuk_stok_esigi') => 'warning',
                        default => 'gray',
                    }),
            ])
            ->emptyStateHeading('Stoğu azalan ürün yok')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
