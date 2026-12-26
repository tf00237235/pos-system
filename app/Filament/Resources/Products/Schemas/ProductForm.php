<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('基本資料')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('商品名稱')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('category_id')
                            ->label('分類')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label('分類名稱')->required()
                                    ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state)))
                                    ->live(onBlur: true),
                                TextInput::make('slug')->label('代稱'),
                            ]),
                        Select::make('tax_id')
                            ->label('適用稅別')
                            ->relationship('tax', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('sku')
                            ->label('SKU 貨號')
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('barcode')
                            ->label('條碼')
                            ->unique(ignoreRecord: true),
                        TextInput::make('unit')
                            ->label('單位')
                            ->required()
                            ->default('pcs'),
                        Toggle::make('is_active')
                            ->label('上架啟用')
                            ->default(true),
                        Textarea::make('description')
                            ->label('商品描述')
                            ->columnSpanFull(),
                    ]),
                Section::make('價格與庫存')
                    ->columns(2)
                    ->components([
                        TextInput::make('cost_price')
                            ->label('成本價')
                            ->required()
                            ->numeric()
                            ->default(0)
                            ->prefix('NT$'),
                        TextInput::make('price')
                            ->label('售價')
                            ->required()
                            ->numeric()
                            ->prefix('NT$'),
                        TextInput::make('stock_quantity')
                            ->label('目前庫存')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('reorder_level')
                            ->label('安全庫存量(低於此量提醒補貨)')
                            ->required()
                            ->numeric()
                            ->default(5),
                    ]),
                FileUpload::make('image')
                    ->label('商品圖片')
                    ->image()
                    ->directory('products'),
            ]);
    }
}
