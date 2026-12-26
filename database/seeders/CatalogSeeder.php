<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tax;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $standardTax = Tax::firstOrCreate(
            ['name' => 'Standard Tax'],
            ['rate' => 5, 'is_inclusive' => false, 'is_default' => true]
        );

        $categories = [
            'beverage' => [
                'name' => '飲料',
                'products' => [
                    ['name' => '可口可樂 330ml', 'price' => 25, 'cost' => 15],
                    ['name' => '礦泉水 600ml', 'price' => 15, 'cost' => 8],
                    ['name' => '無糖綠茶', 'price' => 20, 'cost' => 12],
                    ['name' => '鮮奶咖啡', 'price' => 45, 'cost' => 28],
                ],
            ],
            'snack' => [
                'name' => '零食',
                'products' => [
                    ['name' => '洋芋片', 'price' => 35, 'cost' => 20],
                    ['name' => '巧克力棒', 'price' => 30, 'cost' => 18],
                    ['name' => '堅果綜合包', 'price' => 55, 'cost' => 32],
                ],
            ],
            'household' => [
                'name' => '日用品',
                'products' => [
                    ['name' => '衛生紙 10包', 'price' => 120, 'cost' => 85],
                    ['name' => '洗手乳', 'price' => 65, 'cost' => 40],
                ],
            ],
            'stationery' => [
                'name' => '文具',
                'products' => [
                    ['name' => '原子筆', 'price' => 15, 'cost' => 6],
                    ['name' => '筆記本 A5', 'price' => 45, 'cost' => 25],
                ],
            ],
        ];

        $skuCounter = 1;

        foreach ($categories as $slug => $data) {
            $category = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $data['name'], 'is_active' => true]
            );

            foreach ($data['products'] as $product) {
                Product::firstOrCreate(
                    ['sku' => 'SKU-'.str_pad((string) $skuCounter, 4, '0', STR_PAD_LEFT)],
                    [
                        'category_id' => $category->id,
                        'tax_id' => $standardTax->id,
                        'name' => $product['name'],
                        'barcode' => '690'.random_int(1000000000, 9999999999),
                        'unit' => 'pcs',
                        'cost_price' => $product['cost'],
                        'price' => $product['price'],
                        'stock_quantity' => random_int(20, 120),
                        'reorder_level' => 10,
                        'is_active' => true,
                    ]
                );

                $skuCounter++;
            }
        }

        $suppliers = [
            ['name' => '大東亞食品批發', 'contact_person' => '陳先生', 'phone' => '0912-345-678'],
            ['name' => '永昌日用品供應商', 'contact_person' => '林小姐', 'phone' => '0922-111-222'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::firstOrCreate(['name' => $supplier['name']], $supplier + ['is_active' => true]);
        }

        $customers = [
            ['name' => '王小明', 'phone' => '0933-123-456'],
            ['name' => '李美華', 'phone' => '0955-987-654'],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(['phone' => $customer['phone']], $customer + ['is_active' => true]);
        }
    }
}
