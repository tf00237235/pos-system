<?php

namespace App\Filament\Resources\Registers;

use App\Filament\Resources\Registers\Pages\ListRegisters;
use App\Filament\Resources\Registers\Tables\RegistersTable;
use App\Models\Register;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class RegisterResource extends Resource
{
    protected static ?string $model = Register::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = '銷售管理';

    protected static ?string $modelLabel = '收銀班次';

    protected static ?string $pluralModelLabel = '收銀班次';

    public static function table(Table $table): Table
    {
        return RegistersTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view reports') ?? false;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegisters::route('/'),
        ];
    }
}
