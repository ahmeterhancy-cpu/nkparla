<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Support\Yetki;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/**
 * Son 14 günün ödemesi alınan siparişleri. Yönetici ciroyu (TL), personel yalnız adedi görür.
 */
class SatisGrafigi extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public function getHeading(): ?string
    {
        return Yetki::yonetici() ? 'Son 14 gün: ciro (TL)' : 'Son 14 gün: sipariş adedi';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $gunler = collect(range(13, 0))->map(fn (int $g) => Carbon::today()->subDays($g));

        $siparisler = Order::query()
            ->where('payment_status', 'paid')
            ->where('paid_at', '>=', $gunler->first())
            ->get(['paid_at', 'grand_total'])
            ->groupBy(fn (Order $o) => $o->paid_at->format('Y-m-d'));

        $deger = fn (Carbon $gun) => Yetki::yonetici()
            ? round((float) ($siparisler[$gun->format('Y-m-d')] ?? collect())->sum('grand_total'), 2)
            : ($siparisler[$gun->format('Y-m-d')] ?? collect())->count();

        return [
            'datasets' => [[
                'label' => Yetki::yonetici() ? 'Ciro' : 'Sipariş',
                'data' => $gunler->map($deger)->all(),
                'borderColor' => '#a38a50',
                'backgroundColor' => 'rgba(196, 166, 100, 0.18)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => $gunler->map(fn (Carbon $g) => $g->format('d.m'))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true]]];
    }
}
