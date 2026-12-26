<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'store_name' => '我的便利商店',
            'store_address' => '台北市中正區忠孝西路一段1號',
            'store_phone' => '02-1234-5678',
            'currency_symbol' => 'NT$',
            'receipt_footer' => '感謝您的惠顧，歡迎再次光臨！',
        ];

        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
