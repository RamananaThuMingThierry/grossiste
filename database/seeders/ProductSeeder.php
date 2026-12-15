<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $productGroups = [
            [
                'parent_code' => 'BOISSONS',
                'category_code' => 'DEMO-JUS',
                'category_name' => 'Jus de fruits',
                'unit_code' => 'BOTTLE',
                'products' => [
                    'DEMO-JUS-MANGUE-1L' => 'Jus de mangue 1 L',
                    'DEMO-JUS-ANANAS-1L' => 'Jus d’ananas 1 L',
                ],
            ],
            [
                'parent_code' => 'ALIMENTATION',
                'category_code' => 'DEMO-CEREALES',
                'category_name' => 'Céréales et farines',
                'unit_code' => 'BAG',
                'products' => [
                    'DEMO-RIZ-5KG' => 'Riz blanc 5 kg',
                    'DEMO-FARINE-1KG' => 'Farine de blé 1 kg',
                ],
            ],
        ];

        foreach ($productGroups as $group) {
            $parent = Category::query()->where('code', $group['parent_code'])->firstOrFail();
            $unit = Unit::query()->where('code', $group['unit_code'])->firstOrFail();
            $category = Category::withTrashed()->firstOrCreate(
                ['code' => $group['category_code']],
                [
                    'parent_id' => $parent->id,
                    'name' => $group['category_name'],
                    'slug' => str($group['category_code'])->slug()->toString(),
                    'is_active' => true,
                ],
            );

            if ($category->trashed() || ! $category->is_active) {
                continue;
            }

            foreach ($group['products'] as $code => $name) {
                Product::withTrashed()->firstOrCreate(
                    ['code' => $code],
                    [
                        'category_id' => $category->id,
                        'base_unit_id' => $unit->id,
                        'name' => $name,
                        'slug' => str($code)->slug()->toString(),
                    ],
                );
            }
        }
    }
}
