<?php

namespace App\Filament\Resources\Registers\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RegistersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('opened_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('收銀員'),
                TextColumn::make('opened_at')->label('開班時間')->dateTime(),
                TextColumn::make('closed_at')->label('結班時間')->dateTime()->placeholder('班次進行中'),
                TextColumn::make('opening_balance')->label('開班金額')->money('TWD'),
                TextColumn::make('expected_balance')->label('預期金額')->money('TWD'),
                TextColumn::make('closing_balance')->label('實際點值')->money('TWD'),
                TextColumn::make('variance')
                    ->label('差異')
                    ->money('TWD')
                    ->color(fn ($state) => $state === null ? 'gray' : ($state == 0 ? 'success' : 'danger')),
                TextColumn::make('status')
                    ->label('狀態')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'open' ? '營業中' : '已結班')
                    ->color(fn (string $state) => $state === 'open' ? 'warning' : 'success'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('狀態')
                    ->options(['open' => '營業中', 'closed' => '已結班']),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
