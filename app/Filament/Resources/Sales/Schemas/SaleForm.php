<?php

namespace App\Filament\Resources\Sales\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SaleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('訂單資訊')
                    ->columns(3)
                    ->components([
                        TextInput::make('invoice_number')->label('單號')->disabled(),
                        TextInput::make('customer.name')->label('會員')->disabled(),
                        TextInput::make('user.name')->label('收銀員')->disabled(),
                        TextInput::make('subtotal')->label('小計')->prefix('NT$')->disabled(),
                        TextInput::make('discount_amount')->label('折扣金額')->prefix('NT$')->disabled(),
                        TextInput::make('tax_amount')->label('稅金')->prefix('NT$')->disabled(),
                        TextInput::make('total')->label('總金額')->prefix('NT$')->disabled(),
                        TextInput::make('paid_amount')->label('實收金額')->prefix('NT$')->disabled(),
                        TextInput::make('change_amount')->label('找零')->prefix('NT$')->disabled(),
                        TextInput::make('status')->label('狀態')->disabled(),
                    ]),
            ]);
    }
}
