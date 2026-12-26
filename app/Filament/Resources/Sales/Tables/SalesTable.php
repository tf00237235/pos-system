<?php

namespace App\Filament\Resources\Sales\Tables;

use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SalesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('發票/單號')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('交易時間')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('會員')
                    ->default('一般消費者')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('收銀員')
                    ->searchable(),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('品項數'),
                TextColumn::make('discount_amount')
                    ->label('折扣')
                    ->money('TWD')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('總金額')
                    ->money('TWD')
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('status')
                    ->label('狀態')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'held' => '保留中',
                        'completed' => '已完成',
                        'voided' => '已作廢',
                        'refunded' => '已退款',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'completed' => 'success',
                        'held' => 'warning',
                        'voided', 'refunded' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options([
                        'held' => '保留中',
                        'completed' => '已完成',
                        'voided' => '已作廢',
                        'refunded' => '已退款',
                    ]),
                Filter::make('created_at')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from')->label('開始日期'),
                        \Filament\Forms\Components\DatePicker::make('until')->label('結束日期'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('查看'),
                Action::make('void')
                    ->label('作廢')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status === 'completed' && auth()->user()->can('void sales'))
                    ->requiresConfirmation()
                    ->modalDescription('作廢後將會把商品數量退回庫存，且無法復原。')
                    ->action(function ($record): void {
                        foreach ($record->items as $item) {
                            $item->product?->adjustStock($item->quantity, 'return', "作廢訂單 {$record->invoice_number}", $record);
                        }
                        $record->update(['status' => 'voided']);

                        Notification::make()->title('訂單已作廢，庫存已回復')->success()->send();
                    }),
            ])
            ->toolbarActions([]);
    }
}
