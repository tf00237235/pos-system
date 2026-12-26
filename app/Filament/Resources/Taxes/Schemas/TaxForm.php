<?php

namespace App\Filament\Resources\Taxes\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TaxForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('稅別名稱')
                    ->required(),
                TextInput::make('rate')
                    ->label('稅率 (%)')
                    ->required()
                    ->numeric()
                    ->suffix('%')
                    ->default(0),
                Toggle::make('is_inclusive')
                    ->label('內含稅 (稅金已包含於售價)'),
                Toggle::make('is_default')
                    ->label('設為預設稅別'),
            ]);
    }
}
