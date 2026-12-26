<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference_no')
                    ->label('採購單號')
                    ->searchable(),
                TextColumn::make('supplier.name')
                    ->label('供應商')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('採購人員')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('狀態')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'pending' => '待進貨',
                        'received' => '已進貨',
                        'cancelled' => '已取消',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning',
                        'received' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('order_date')
                    ->label('訂購日期')
                    ->date()
                    ->sortable(),
                TextColumn::make('received_at')
                    ->label('進貨時間')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('總金額')
                    ->money('TWD')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options([
                        'pending' => '待進貨',
                        'received' => '已進貨',
                        'cancelled' => '已取消',
                    ]),
            ])
            ->recordActions([
                Action::make('receive')
                    ->label('確認進貨')
                    ->icon('heroicon-o-truck')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->modalDescription('確認後將會把採購項目數量加入庫存，且無法復原。')
                    ->action(function ($record): void {
                        $record->receive();

                        Notification::make()
                            ->title('已完成進貨，庫存已更新')
                            ->success()
                            ->send();
                    }),
                EditAction::make()->label('編輯'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
