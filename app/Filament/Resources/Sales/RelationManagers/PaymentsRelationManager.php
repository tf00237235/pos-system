<?php

namespace App\Filament\Resources\Sales\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = '付款紀錄';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('method')
            ->columns([
                TextColumn::make('method')
                    ->label('付款方式')
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'cash' => '現金',
                        'card' => '信用卡',
                        'ewallet' => '電子錢包',
                        'bank_transfer' => '銀行轉帳',
                        'store_credit' => '儲值金',
                        default => $state,
                    }),
                TextColumn::make('amount')->label('金額')->money('TWD'),
                TextColumn::make('reference_no')->label('參考號碼'),
                TextColumn::make('paid_at')->label('付款時間')->dateTime(),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
