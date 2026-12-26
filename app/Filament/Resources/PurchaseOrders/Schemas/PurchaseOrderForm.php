<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('採購單資訊')
                    ->columns(3)
                    ->components([
                        Select::make('supplier_id')
                            ->label('供應商')
                            ->relationship('supplier', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        DatePicker::make('order_date')
                            ->label('訂購日期')
                            ->required()
                            ->default(now()),
                        Select::make('status')
                            ->label('狀態')
                            ->options([
                                'pending' => '待進貨',
                                'received' => '已進貨',
                                'cancelled' => '已取消',
                            ])
                            ->default('pending')
                            ->disabled(fn (?string $operation) => $operation === 'edit')
                            ->dehydrated()
                            ->required(),
                        Hidden::make('user_id')->default(fn () => auth()->id()),
                        Textarea::make('notes')
                            ->label('備註')
                            ->columnSpanFull(),
                    ]),
                Section::make('採購項目')
                    ->components([
                        Repeater::make('items')
                            ->relationship()
                            ->label('商品項目')
                            ->columns(4)
                            ->components([
                                Select::make('product_id')
                                    ->label('商品')
                                    ->options(Product::query()->pluck('name', 'id'))
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $set('unit_cost', Product::find($state)?->cost_price ?? 0);
                                        $set('subtotal', 0);
                                    }),
                                TextInput::make('quantity')
                                    ->label('數量')
                                    ->numeric()
                                    ->default(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set) {
                                        $set('subtotal', round((float) $get('quantity') * (float) $get('unit_cost'), 2));
                                        $set('../../total', round(collect($get('../../items'))->sum('subtotal'), 2));
                                    }),
                                TextInput::make('unit_cost')
                                    ->label('單價成本')
                                    ->numeric()
                                    ->prefix('NT$')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set) {
                                        $set('subtotal', round((float) $get('quantity') * (float) $get('unit_cost'), 2));
                                        $set('../../total', round(collect($get('../../items'))->sum('subtotal'), 2));
                                    }),
                                TextInput::make('subtotal')
                                    ->label('小計')
                                    ->numeric()
                                    ->prefix('NT$')
                                    ->required()
                                    ->dehydrated(),
                            ])
                            ->defaultItems(1)
                            ->addActionLabel('新增項目')
                            ->live()
                            ->deleteAction(fn ($action) => $action->after(
                                fn (Get $get, Set $set) => $set('total', round(collect($get('items'))->sum('subtotal'), 2))
                            )),
                        TextInput::make('total')
                            ->label('採購總額')
                            ->numeric()
                            ->prefix('NT$')
                            ->required()
                            ->readOnly(),
                    ]),
            ]);
    }
}
