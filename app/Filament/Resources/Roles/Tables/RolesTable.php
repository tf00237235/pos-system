<?php

namespace App\Filament\Resources\Roles\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('角色名稱'),
                TextColumn::make('permissions_count')
                    ->counts('permissions')
                    ->label('權限數量'),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->label('使用人數'),
            ])
            ->recordActions([
                EditAction::make()->label('編輯'),
                DeleteAction::make()->label('刪除'),
            ]);
    }
}
