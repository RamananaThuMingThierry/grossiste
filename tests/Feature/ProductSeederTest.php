<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Unit;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeds_products_in_subcategories_without_duplicates(): void
    {
        $this->seed([CategorySeeder::class, UnitSeeder::class]);

        $this->seed(ProductSeeder::class);

        $category = Category::query()->where('code', 'DEMO-JUS')->firstOrFail();
        $this->assertSame('BOISSONS', $category->parent->code);
        $this->assertDatabaseHas('products', [
            'code' => 'DEMO-JUS-MANGUE-1L',
            'category_id' => $category->id,
            'base_unit_id' => Unit::query()->where('code', 'BOTTLE')->value('id'),
        ]);
        $this->assertDatabaseCount('products', 4);

        $this->seed(ProductSeeder::class);

        $this->assertDatabaseCount('products', 4);
    }
}
