<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('姓名')
                    ->required(),
                TextInput::make('phone')
                    ->label('電話')
                    ->tel(),
                TextInput::make('email')
                    ->label('電子郵件')
                    ->email(),
                Textarea::make('address')
                    ->label('地址')
                    ->columnSpanFull(),
                TextInput::make('loyalty_points')
                    ->label('紅利點數')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('credit_balance')
                    ->label('儲值/掛帳餘額')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('啟用')
                    ->default(true),
            ]);
    }
}
