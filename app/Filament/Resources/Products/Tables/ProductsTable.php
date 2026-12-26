<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->circular(),
                TextColumn::make('name')
                    ->label('商品名稱')
                    ->searchable()
                    ->description(fn ($record) => $record->sku),
                TextColumn::make('category.name')
                    ->label('分類')
                    ->badge()
                    ->searchable(),
                TextColumn::make('barcode')
                    ->label('條碼')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('cost_price')
                    ->label('成本價')
                    ->money('TWD')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->label('售價')
                    ->money('TWD')
                    ->sortable(),
                TextColumn::make('stock_quantity')
                    ->label('庫存')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn ($record) => $record->stock_quantity <= $record->reorder_level ? 'danger' : 'success'),
                IconColumn::make('is_active')
                    ->label('啟用')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('建立時間')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('分類')
                    ->relationship('category', 'name'),
                Filter::make('low_stock')
                    ->label('低庫存商品')
                    ->query(fn (Builder $query) => $query->whereColumn('stock_quantity', '<=', 'reorder_level')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('adjustStock')
                    ->label('調整庫存')
                    ->icon('heroicon-o-archive-box')
                    ->color('gray')
                    ->schema([
                        Select::make('type')
                            ->label('調整類型')
                            ->options([
                                'adjustment' => '盤點調整',
                                'return' => '退貨入庫',
                            ])
                            ->default('adjustment')
                            ->required(),
                        TextInput::make('quantity')
                            ->label('異動數量 (正數為增加，負數為減少)')
                            ->numeric()
                            ->required(),
                        TextInput::make('note')
                            ->label('備註'),
                    ])
                    ->action(function (array $data, $record): void {
                        $record->adjustStock((int) $data['quantity'], $data['type'], $data['note'] ?? null);

                        Notification::make()
                            ->title('庫存已更新')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->label('編輯'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
