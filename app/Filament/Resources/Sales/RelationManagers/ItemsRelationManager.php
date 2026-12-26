<?php

namespace App\Filament\Resources\Sales\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = '銷售明細';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product_name')
            ->columns([
                TextColumn::make('product_name')->label('商品名稱'),
                TextColumn::make('quantity')->label('數量')->numeric(),
                TextColumn::make('unit_price')->label('單價')->money('TWD'),
                TextColumn::make('discount_amount')->label('折扣')->money('TWD'),
                TextColumn::make('subtotal')->label('小計')->money('TWD'),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
