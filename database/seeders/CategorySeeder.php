<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ([
            ['code' => 'ALIMENTATION', 'name' => 'Alimentation', 'description' => 'Produits alimentaires.'],
            ['code' => 'BOISSONS', 'name' => 'Boissons', 'description' => 'Boissons et rafraîchissements.'],
            ['code' => 'HYGIENE', 'name' => 'Hygiène', 'description' => 'Produits d’hygiène et de soin.'],
            ['code' => 'ENTRETIEN', 'name' => 'Entretien', 'description' => 'Produits de nettoyage et d’entretien.'],
        ] as $sortOrder => $attributes) {
            Category::query()->firstOrCreate(
                ['code' => $attributes['code']],
                [
                    ...$attributes,
                    'slug' => str($attributes['name'])->slug()->toString(),
                    'sort_order' => $sortOrder + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
