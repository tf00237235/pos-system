<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSettings extends Page
{
    protected string $view = 'filament.pages.manage-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = '系統設定';

    protected static ?string $title = '商店設定';

    protected static ?string $navigationLabel = '商店設定';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage settings') ?? false;
    }

    /**
     * @var array<string, mixed>
     */
    public array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'store_name' => Setting::get('store_name'),
            'store_address' => Setting::get('store_address'),
            'store_phone' => Setting::get('store_phone'),
            'currency_symbol' => Setting::get('currency_symbol', 'NT$'),
            'receipt_footer' => Setting::get('receipt_footer'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('store_name')->label('商店名稱')->required(),
                TextInput::make('store_phone')->label('商店電話'),
                Textarea::make('store_address')->label('商店地址'),
                TextInput::make('currency_symbol')->label('幣別符號')->required(),
                Textarea::make('receipt_footer')->label('收據頁尾文字'),
            ])
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('儲存設定')
                ->action(function (): void {
                    foreach ($this->form->getState() as $key => $value) {
                        Setting::set($key, $value);
                    }

                    Notification::make()
                        ->title('設定已儲存')
                        ->success()
                        ->send();
                }),
        ];
    }
}
