<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use App\Models\Sale;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = Sale::query()->whereDate('created_at', today())->where('status', 'completed');
        $todaySalesTotal = (clone $today)->sum('total');
        $todayTransactions = (clone $today)->count();

        $todayProfit = Sale::query()
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->with('items')
            ->get()
            ->sum(fn (Sale $sale) => $sale->profit());

        $lowStockCount = Product::query()->whereColumn('stock_quantity', '<=', 'reorder_level')->count();

        return [
            Stat::make('今日營業額', 'NT$ '.number_format($todaySalesTotal, 0))
                ->description("{$todayTransactions} 筆交易")
                ->color('success')
                ->icon('heroicon-o-banknotes'),
            Stat::make('今日毛利', 'NT$ '.number_format($todayProfit, 0))
                ->color('info')
                ->icon('heroicon-o-chart-bar'),
            Stat::make('低庫存商品', (string) $lowStockCount)
                ->description('需要補貨的商品數量')
                ->color($lowStockCount > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-exclamation-triangle'),
        ];
    }
}
