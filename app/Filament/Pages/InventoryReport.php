<?php

namespace App\Filament\Pages;

use App\Models\Product;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.inventory-report';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|\UnitEnum|null $navigationGroup = '報表';

    protected static ?string $title = '庫存報表';

    protected static ?string $navigationLabel = '庫存報表';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view reports') ?? false;
    }

    public function getTotalCostValue(): float
    {
        return (float) Product::query()->selectRaw('SUM(cost_price * stock_quantity) as v')->value('v');
    }

    public function getTotalRetailValue(): float
    {
        return (float) Product::query()->selectRaw('SUM(price * stock_quantity) as v')->value('v');
    }

    public function getLowStockCount(): int
    {
        return Product::query()->whereColumn('stock_quantity', '<=', 'reorder_level')->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Product::query()->where('is_active', true))
            ->columns([
                TextColumn::make('name')->label('商品名稱')->searchable(),
                TextColumn::make('category.name')->label('分類'),
                TextColumn::make('stock_quantity')->label('庫存量')->sortable(),
                TextColumn::make('reorder_level')->label('安全庫存'),
                TextColumn::make('cost_price')->label('成本價')->money('TWD'),
                TextColumn::make('cost_value')
                    ->label('庫存成本總值')
                    ->state(fn (Product $record) => $record->cost_price * $record->stock_quantity)
                    ->money('TWD'),
                TextColumn::make('retail_value')
                    ->label('庫存零售總值')
                    ->state(fn (Product $record) => $record->price * $record->stock_quantity)
                    ->money('TWD'),
            ])
            ->filters([
                Filter::make('low_stock')
                    ->label('僅顯示低庫存')
                    ->query(fn (Builder $query) => $query->whereColumn('stock_quantity', '<=', 'reorder_level')),
            ])
            ->defaultSort('stock_quantity');
    }
}
