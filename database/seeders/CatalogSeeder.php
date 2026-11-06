<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Pria'   => ['Kemeja', 'Kaos', 'Celana'],
            'Wanita' => ['Dress', 'Blouse', 'Rok'],
        ];

        $categories = [];
        foreach ($tree as $parentName => $children) {
            $parent = Category::firstOrCreate(
                ['slug' => Str::slug($parentName)],
                ['name' => $parentName]
            );
            foreach ($children as $child) {
                $categories[$child] = Category::firstOrCreate(
                    ['slug' => Str::slug("$parentName $child")],
                    ['name' => $child, 'parent_id' => $parent->id]
                );
            }
        }

        $products = [
            ['Kemeja', 'Kemeja Flannel Kotak', 189000],
            ['Kaos', 'Kaos Oversize Polos', 99000],
            ['Celana', 'Celana Chino Slim', 249000],
            ['Dress', 'Dress Midi Floral', 279000],
            ['Blouse', 'Blouse Satin Lengan Panjang', 169000],
            ['Rok', 'Rok Plisket Panjang', 149000],
        ];

        $sizes  = ['S', 'M', 'L', 'XL'];
        $colors = ['Hitam', 'Putih', 'Navy'];

        foreach ($products as [$cat, $name, $price]) {
            $product = Product::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $categories[$cat]->id,
                    'name'        => $name,
                    'description' => "$name dengan bahan nyaman dan potongan modern.",
                    'base_price'  => $price,
                ]
            );

            foreach ($sizes as $size) {
                foreach ($colors as $color) {
                    $product->variants()->firstOrCreate(
                        ['size' => $size, 'color' => $color],
                        [
                            'sku'         => strtoupper(Str::slug($name)) . "-$size-" . strtoupper(substr($color, 0, 3)),
                            'price'       => $price + ($size === 'XL' ? 10000 : 0),
                            'stock'       => rand(5, 50),
                            'weight_gram' => 300,
                        ]
                    );
                }
            }
        }
    }
}