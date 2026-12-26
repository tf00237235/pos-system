<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TopProducts extends TableWidget
{
    protected static ?string $heading = '熱銷商品排行（近 30 天）';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Product::query()
                ->withSum(['saleItems as sold_qty' => function ($query) {
                    $query->whereHas('sale', fn ($q) => $q->where('status', 'completed')->where('created_at', '>=', now()->subDays(30)));
                }], 'quantity')
                ->orderByDesc('sold_qty'))
            ->columns([
                TextColumn::make('name')->label('商品名稱'),
                TextColumn::make('sold_qty')->label('銷售數量')->default(0)->sortable(),
                TextColumn::make('price')->label('售價')->money('TWD'),
                TextColumn::make('stock_quantity')->label('目前庫存'),
            ])
            ->paginated([5]);
    }
}
