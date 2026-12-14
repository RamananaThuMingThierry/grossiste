<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Brand::query()->firstOrCreate(
            ['code' => 'SANS_MARQUE'],
            [
                'name' => 'Sans marque',
                'slug' => 'sans-marque',
                'description' => 'À utiliser lorsqu’aucune marque ne s’applique.',
                'is_active' => true,
            ],
        );
    }
}
