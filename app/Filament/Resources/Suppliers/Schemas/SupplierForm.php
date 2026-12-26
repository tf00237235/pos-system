<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('供應商名稱')
                    ->required(),
                TextInput::make('contact_person')
                    ->label('聯絡人'),
                TextInput::make('phone')
                    ->label('電話')
                    ->tel(),
                TextInput::make('email')
                    ->label('電子郵件')
                    ->email(),
                Textarea::make('address')
                    ->label('地址')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('啟用')
                    ->default(true),
            ]);
    }
}
