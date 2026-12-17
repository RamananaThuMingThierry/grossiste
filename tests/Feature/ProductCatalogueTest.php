<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductCatalogueTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products';

    private const string StockEndpoint = '/api/admin/categories/products/stocks';

    public function test_catalogue_paginates_products_and_reports_global_totals_with_images_and_categories(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $root = Category::query()->create(['code' => 'BOISSONS', 'name' => 'Boissons', 'slug' => 'boissons']);
        $category = Category::query()->create(['code' => 'SANS-ALCOOL', 'name' => 'Sans alcool', 'slug' => 'sans-alcool', 'parent_id' => $root->id]);
        Category::query()->create(['code' => 'VIDE', 'name' => 'Épicerie', 'slug' => 'epicerie']);
        Category::query()->create(['code' => 'ARCHIVE', 'name' => 'Ancienne', 'slug' => 'ancienne'])->delete();

        $first = $this->product($viewer, $category, $unit, 'JUS-01', 'Jus 01', ['image' => 'products/ancienne.jpg']);
        $first->images()->create(['path' => 'products/jus.jpg', 'alt_text' => 'Bouteille de jus', 'is_primary' => true]);
        foreach (range(2, 11) as $number) {
            $code = sprintf('JUS-%02d', $number);
            $this->product($viewer, $number === 11 ? $root : $category, $unit, $code, sprintf('Jus %02d', $number));
        }
        $this->product($viewer, $category, $unit, 'ORANGE-01', 'Orange', ['is_active' => false, 'image' => 'products/orange.jpg']);
        $this->product($viewer, $category, $unit, 'ARCHIVED-01', 'Archivé')->delete();

        $this->actingAs($viewer)->getJson(self::Endpoint.'?per_page=10')->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.code', 'JUS-01')
            ->assertJsonPath('data.0.category.name', 'Sans alcool')
            ->assertJsonPath('data.0.category.parent_name', 'Boissons')
            ->assertJsonPath('data.0.image.url', Storage::disk('public')->url('products/jus.jpg'))
            ->assertJsonPath('data.0.image.alt_text', 'Bouteille de jus')
            ->assertJsonPath('meta', ['current_page' => 1, 'last_page' => 2, 'total' => 12])
            ->assertJsonPath('summary', ['total' => 12, 'active' => 11, 'inactive' => 1, 'categories' => 3])
            ->assertJsonPath('abilities.update', false);

        $this->getJson(self::Endpoint.'?per_page=10&page=2')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'JUS-11')
            ->assertJsonPath('data.0.category.parent_name', null)
            ->assertJsonPath('data.1.is_active', false)
            ->assertJsonPath('data.1.image.url', Storage::disk('public')->url('products/orange.jpg'));

        $this->getJson(self::Endpoint.'?'.http_build_query(['search' => 'sans alcool', 'status' => 'inactive']))->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'ORANGE-01')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('summary.total', 12);

        $this->getJson(self::Endpoint.'?'.http_build_query(['search' => 'boissons', 'status' => 'inactive']))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'ORANGE-01');
    }

    public function test_catalogue_requires_the_category_view_permission_and_validates_table_filters(): void
    {
        $viewer = User::factory()->create();

        $this->getJson(self::Endpoint)->assertUnauthorized();
        $this->actingAs($viewer)->getJson(self::Endpoint)->assertForbidden();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $this->getJson(self::Endpoint.'?per_page=15&status=archived')->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'status']);
    }

    public function test_catalogue_filters_by_inclusive_creation_dates_and_rejects_an_inverted_period(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $category = Category::query()->create(['code' => 'BOISSONS', 'name' => 'Boissons', 'slug' => 'boissons']);
        foreach ([
            'JUS-01' => '2026-12-16 23:59:59',
            'JUS-02' => '2026-12-17 00:00:00',
            'JUS-03' => '2026-12-17 23:59:59',
            'JUS-04' => '2026-12-18 00:00:00',
        ] as $code => $createdAt) {
            $this->product($viewer, $category, $unit, $code, $code)->forceFill(['created_at' => $createdAt])->save();
        }

        $this->actingAs($viewer)->getJson(self::Endpoint.'?date_from=2026-12-17&date_to=2026-12-17')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'JUS-02')
            ->assertJsonPath('data.0.created_at', '2026-12-17')
            ->assertJsonPath('data.1.code', 'JUS-03')
            ->assertJsonPath('summary.total', 4);
        $this->getJson(self::Endpoint.'?date_to=2026-12-16')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'JUS-01');
        $this->getJson(self::Endpoint.'?date_from=2026-12-18')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'JUS-04');
        $this->getJson(self::Endpoint.'?date_from=2026-12-18&date_to=2026-12-17')->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_stock_catalogue_lists_one_balance_per_warehouse_and_combines_filters(): void
    {
        $manager = User::factory()->create();
        $manager->givePermissionTo([
            Permission::findOrCreate('categories.view', 'web'),
            Permission::findOrCreate('categories.update', 'web'),
        ]);
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $drinks = Category::query()->create(['code' => 'BOISSONS', 'name' => 'Boissons', 'slug' => 'boissons']);
        $groceries = Category::query()->create(['code' => 'EPICERIE', 'name' => 'Épicerie', 'slug' => 'epicerie']);
        $north = Warehouse::query()->create(['code' => 'NORD', 'name' => 'Dépôt Nord']);
        $south = Warehouse::query()->create(['code' => 'SUD', 'name' => 'Dépôt Sud']);

        $juice = $this->product($manager, $drinks, $bottle, 'JUS', 'Jus');
        $juice->stocks()->create(['warehouse_id' => $north->id, 'quantity' => '10.123456']);
        $juice->stocks()->create(['warehouse_id' => $south->id, 'quantity' => '0']);
        $oil = $this->product($manager, $groceries, $bottle, 'HUILE', 'Huile');
        $oil->stocks()->create(['warehouse_id' => $north->id, 'quantity' => '5']);
        $this->product($manager, $drinks, $bottle, 'SODA', 'Soda');

        $this->actingAs($manager)->getJson(self::StockEndpoint)->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.1.code', 'JUS')
            ->assertJsonPath('data.1.base_unit', ['name' => 'Bouteille', 'symbol' => 'bt'])
            ->assertJsonPath('data.1.stock_quantity', '10.123456')
            ->assertJsonPath('data.1.warehouse', ['code' => 'NORD', 'name' => 'Dépôt Nord'])
            ->assertJsonPath('data.2.warehouse.code', 'SUD')
            ->assertJsonPath('data.2.stock_quantity', '0.000000')
            ->assertJsonPath('data.3.code', 'SODA')
            ->assertJsonPath('data.3.stock_quantity', null)
            ->assertJsonPath('data.3.warehouse', null)
            ->assertJsonCount(2, 'filter_options.warehouses')
            ->assertJsonCount(2, 'filter_options.categories');

        $this->getJson(self::StockEndpoint.'?warehouse_code=NORD')->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson(self::StockEndpoint.'?category_code=BOISSONS')->assertOk()
            ->assertJsonPath('meta.total', 3);

        $this->getJson(self::StockEndpoint.'?warehouse_code=NORD&category_code=BOISSONS')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.code', 'JUS')
            ->assertJsonPath('data.0.warehouse.code', 'NORD')
            ->assertJsonPath('data.0.stock_quantity', '10.123456');

        $this->getJson(self::StockEndpoint.'?search=jus&status=active')->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_stock_catalogue_requires_stock_management_access_and_valid_filter_codes(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));

        $this->getJson(self::StockEndpoint)->assertUnauthorized();
        $this->actingAs($viewer)->getJson(self::StockEndpoint)->assertForbidden();

        $viewer->givePermissionTo(Permission::findOrCreate('categories.update', 'web'));
        $query = http_build_query(['warehouse_code' => str_repeat('W', 31), 'category_code' => str_repeat('C', 51)]);
        $this->getJson(self::StockEndpoint.'?'.$query)->assertUnprocessable()
            ->assertJsonValidationErrors(['warehouse_code', 'category_code']);
    }

    /** @param array{image?: string, is_active?: bool} $attributes */
    private function product(User $owner, Category $category, Unit $unit, string $code, string $name, array $attributes = []): Product
    {
        return Product::query()->create([
            ...$attributes,
            'category_id' => $category->id,
            'base_unit_id' => $unit->id,
            'code' => $code,
            'name' => $name,
            'slug' => strtolower($code),
            'created_by' => $owner->id,
        ]);
    }
}
