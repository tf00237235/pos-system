<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesChart extends ChartWidget
{
    protected ?string $heading = '近 7 日營業額';

    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));

        $totals = $days->map(fn (Carbon $day) => Sale::query()
            ->where('status', 'completed')
            ->whereDate('created_at', $day)
            ->sum('total'));

        return [
            'datasets' => [
                [
                    'label' => '營業額',
                    'data' => $totals->toArray(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $days->map(fn (Carbon $day) => $day->format('m/d'))->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
