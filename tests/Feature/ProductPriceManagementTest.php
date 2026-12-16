<?php

namespace Tests\Feature;

use App\Enums\ProductPriceType;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductPriceManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string PricesEndpoint = '/api/admin/categories/products/prices';

    public function test_the_same_unit_can_have_different_prices_and_separate_history_in_two_warehouses(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $main = $this->warehouse('MAIN');
        $second = $this->warehouse('SECOND');
        CompanySetting::query()->create(['name' => 'Grossiste', 'currency' => 'EUR']);
        $this->actingAs($actor);

        $this->postJson(self::PricesEndpoint, $this->newPricePayload($product, $unit, $main))->assertCreated();
        $this->postJson(self::PricesEndpoint, [
            ...$this->newPricePayload($product, $unit, $second),
            'purchase_price' => '48.50',
            'reference_price' => '65.00',
        ])->assertCreated();

        $firstPrice = $unit->prices()->where('warehouse_id', $main->id)->sole();
        $secondPrice = $unit->prices()->where('warehouse_id', $second->id)->sole();
        $this->assertSame('60.00', $firstPrice->reference_price);
        $this->assertSame('65.00', $secondPrice->reference_price);
        $this->assertSame('EUR', $secondPrice->currency);
        $this->assertSame(2, $firstPrice->history()->count());
        $this->assertSame(2, $secondPrice->history()->count());
        $this->assertPriceActivity('create', $firstPrice, $actor);
        $this->assertPriceActivity('create', $secondPrice, $actor);

        $this->getJson($this->manageUrl($product, 'prices'))->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.product_unit.name', 'Carton')
            ->assertJsonPath('entries.1.warehouse.code', 'SECOND')
            ->assertJsonPath('entries.1.reference_price', '65.00');
        $this->getJson($this->manageUrl($product, 'price-history'))->assertOk()
            ->assertJsonCount(4, 'entries')
            ->assertJsonPath('entries.0.product_unit.name', 'Carton')
            ->assertJsonPath('entries.0.warehouse.code', 'SECOND')
            ->assertJsonPath('entries.0.new_price', '65.00');
    }

    public function test_prices_can_be_filtered_by_warehouse_status_and_effective_date(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $carton = $this->carton($product);
        $main = $this->warehouse('MAIN');
        $second = $this->warehouse('SECOND');
        $this->warehouse('UNUSED');

        $price = [
            'reference_price' => '60.00',
            'created_by' => $actor->id,
            'effective_at' => '2026-12-16 23:59:59',
            'is_active' => true,
        ];
        $carton->prices()->create([...$price, 'warehouse_id' => $main->id]);
        $carton->prices()->create([...$price, 'warehouse_id' => $second->id]);

        $inactiveUnit = $product->productUnits()->create([
            'unit_id' => $product->base_unit_id,
            'code' => 'PACK-JUS-01',
            'name' => 'Pack',
            'conversion_factor' => '6',
        ]);
        $inactiveUnit->prices()->create([...$price, 'warehouse_id' => $main->id, 'is_active' => false]);

        $earlierUnit = $product->productUnits()->create([
            'unit_id' => $product->base_unit_id,
            'code' => 'PALETTE-JUS-01',
            'name' => 'Palette',
            'conversion_factor' => '24',
        ]);
        $earlierUnit->prices()->create([...$price, 'warehouse_id' => $main->id, 'effective_at' => '2026-12-15 12:00:00']);

        $main->delete();
        $this->actingAs($actor);
        $url = $this->manageUrl($product, 'prices');

        $this->getJson($url.'&'.http_build_query([
            'warehouse_code' => 'MAIN',
            'status' => 'active',
            'date_from' => '2026-12-16',
            'date_to' => '2026-12-16',
        ]))->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.product_unit.name', 'Carton')
            ->assertJsonPath('entries.0.warehouse.code', 'MAIN')
            ->assertJsonPath('entries.0.is_active', true)
            ->assertJsonPath('price_filter_warehouse_options', [
                ['code' => 'MAIN', 'name' => 'MAIN'],
                ['code' => 'SECOND', 'name' => 'SECOND'],
            ]);

        $this->getJson($url.'&status=inactive')->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.product_unit.name', 'Pack');

        $this->getJson($url.'&date_to=2026-12-15')->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.product_unit.name', 'Palette');
    }

    public function test_price_history_search_paginates_matching_entries_in_newest_order(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $warehouse = $this->warehouse('MAIN');
        $price = $this->carton($product)->prices()->create(['warehouse_id' => $warehouse->id, 'created_by' => $actor->id]);
        $otherPrice = $this->carton($this->product($actor, 'JUS-02'))->prices()->create(['warehouse_id' => $warehouse->id, 'created_by' => $actor->id]);
        $change = [
            'price_type' => ProductPriceType::REFERENCE->value,
            'new_price' => '50.00',
            'changed_by' => $actor->id,
            'effective_at' => '2026-12-16 10:30:00',
        ];
        foreach (range(1, 12) as $number) {
            $price->history()->create([...$change, 'reason' => "Promotion {$number}"]);
        }
        $price->history()->create([...$change, 'reason' => 'Correction manuelle']);
        $otherPrice->history()->create([...$change, 'reason' => 'Promotion hors produit']);

        $this->actingAs($actor);
        $url = $this->manageUrl($product, 'price-history').'&search=Promotion';

        $this->getJson($url)->assertOk()
            ->assertJsonCount(10, 'entries')
            ->assertJsonPath('entries.0.reason', 'Promotion 12')
            ->assertJsonPath('pagination.total', 12)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.has_more', true);

        $this->getJson($url.'&page=2&per_page=10')->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.reason', 'Promotion 2')
            ->assertJsonPath('entries.1.reason', 'Promotion 1')
            ->assertJsonPath('pagination.page', 2)
            ->assertJsonPath('pagination.has_more', false);

        $this->getJson($url.'&per_page=20')->assertOk()
            ->assertJsonCount(12, 'entries')
            ->assertJsonPath('pagination.last_page', 1);
    }

    public function test_price_history_combines_date_unit_and_user_filters_with_search(): void
    {
        $actor = $this->editor();
        $author = User::factory()->create(['name' => 'Nadia Test']);
        $product = $this->product($actor, 'JUS-01');
        $warehouse = $this->warehouse('MAIN');
        $carton = $this->carton($product);
        $pack = $product->productUnits()->create([
            'unit_id' => $product->base_unit_id,
            'code' => 'PACK-JUS-01',
            'name' => 'Pack',
            'conversion_factor' => '6',
        ]);
        $price = ['warehouse_id' => $warehouse->id, 'created_by' => $actor->id];
        $cartonPrice = $carton->prices()->create($price);
        $packPrice = $pack->prices()->create($price);
        $change = [
            'price_type' => ProductPriceType::REFERENCE->value,
            'new_price' => '50.00',
            'changed_by' => $author->id,
            'effective_at' => '2026-12-16 23:59:59',
            'reason' => 'Promotion test',
        ];
        $matchingEntry = $cartonPrice->history()->create($change);
        $cartonPrice->history()->create([...$change, 'changed_by' => $actor->id]);
        $cartonPrice->history()->create([...$change, 'effective_at' => '2026-12-17 00:00:00']);
        $packPrice->history()->create($change);
        $cartonPrice->history()->create([...$change, 'reason' => 'Correction manuelle']);
        $author->delete();
        $carton->delete();
        $userToken = $author->encrypted_id;

        $this->actingAs($actor)->getJson($this->manageUrl($product, 'price-history').'&'.http_build_query([
            'search' => 'Promotion',
            'unit_code' => $carton->code,
            'user_encrypted_id' => $userToken,
            'date_from' => '2026-12-16',
            'date_to' => '2026-12-16',
        ]))->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.id', $matchingEntry->id)
            ->assertJsonPath('entries.0.changed_by', 'Nadia Test')
            ->assertJsonPath('history_unit_options.0.code', $carton->code)
            ->assertJsonFragment(['name' => 'Nadia Test', 'encrypted_id' => $userToken]);

        $this->getJson($this->manageUrl($product, 'price-history').'&'.http_build_query([
            'search' => 'Nadia',
            'unit_code' => $carton->code,
            'user_encrypted_id' => $userToken,
            'date_to' => '2026-12-16',
        ]))->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('pagination.total', 2);
    }

    public function test_price_history_returns_422_for_invalid_pagination_dates_and_user(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $url = $this->manageUrl($product, 'price-history');

        $this->actingAs($actor)
            ->getJson($url.'&per_page=15&date_from=2026-12-17&date_to=2026-12-16')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'date_to']);

        $this->getJson($url.'&user_encrypted_id=invalid')->assertUnprocessable()
            ->assertJsonValidationErrors('user_encrypted_id');
    }

    public function test_price_filters_reject_an_end_date_before_the_start_date(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');

        $this->actingAs($actor)
            ->getJson($this->manageUrl($product, 'prices').'&date_from=2026-12-17&date_to=2026-12-16')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_creating_a_second_price_for_the_same_unit_and_warehouse_does_not_overwrite_it(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $warehouse = $this->warehouse('MAIN');
        $this->actingAs($actor)->postJson(self::PricesEndpoint, $this->newPricePayload($product, $unit, $warehouse))->assertCreated();

        $this->postJson(self::PricesEndpoint, [
            ...$this->newPricePayload($product, $unit, $warehouse),
            'reference_price' => '99.00',
        ])->assertUnprocessable()->assertJsonValidationErrors('warehouse_encrypted_id');

        $price = $unit->prices()->sole();
        $this->assertSame('60.00', $price->reference_price);
        $this->assertSame(2, $price->history()->count());
    }

    public function test_deactivating_a_tariff_keeps_its_amounts_and_records_the_status_change_once(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $warehouse = $this->warehouse('MAIN');
        $this->actingAs($actor)->postJson(self::PricesEndpoint, $this->newPricePayload($product, $unit, $warehouse))->assertCreated();
        $price = $unit->prices()->sole();

        $this->putJson(self::PricesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_price_encrypted_id' => $price->encrypted_id,
            'purchase_price' => '45.00',
            'reference_price' => '60.00',
            'is_active' => false,
        ])->assertOk();

        $price->refresh();
        $this->assertFalse($price->is_active);
        $this->assertSame('60.00', $price->reference_price);
        $this->assertSame(2, $price->history()->count());
        $this->assertPriceActivity('update', $price, $actor);
    }

    public function test_a_tariff_cannot_be_created_for_another_products_unit(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($this->product($actor, 'JUS-02'));
        $warehouse = $this->warehouse('MAIN');

        $this->actingAs($actor)->postJson(self::PricesEndpoint, $this->newPricePayload($product, $unit, $warehouse))->assertNotFound();

        $this->assertDatabaseCount('product_prices', 0);
    }

    public function test_an_existing_tariff_cannot_be_edited_from_another_products_page(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $unit = $this->carton($otherProduct);
        $warehouse = $this->warehouse('MAIN');
        $this->actingAs($actor)->postJson(self::PricesEndpoint, $this->newPricePayload($otherProduct, $unit, $warehouse))->assertCreated();
        $price = $unit->prices()->sole();

        $this->putJson(self::PricesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_price_encrypted_id' => $price->encrypted_id,
            'purchase_price' => '1.00',
            'reference_price' => '2.00',
        ])->assertNotFound();

        $this->assertSame('60.00', $price->refresh()->reference_price);
    }

    public function test_adding_a_base_unit_tariff_creates_the_missing_product_unit_in_the_selected_warehouse(): void
    {
        $actor = $this->editor();
        $product = $this->product($actor, 'JUS-01');
        $warehouse = $this->warehouse('MAIN');

        $this->actingAs($actor)->postJson(self::PricesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
            'purchase_price' => null,
            'reference_price' => '9.20',
        ])->assertCreated();

        $price = $product->baseProductUnit->prices()->sole();
        $this->assertSame($warehouse->id, $price->warehouse_id);
        $this->assertSame('9.20', $price->reference_price);
        $this->assertSame(1, $price->history()->count());
    }

    public function test_the_initial_product_price_uses_the_warehouse_selected_at_creation(): void
    {
        $actor = $this->editor();
        $family = Category::query()->create(['code' => 'BOISSONS', 'slug' => 'boissons', 'name' => 'Boissons']);
        $category = Category::query()->create(['parent_id' => $family->id, 'code' => 'JUS', 'slug' => 'jus', 'name' => 'Jus']);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $main = $this->warehouse('MAIN');
        $main->update(['is_main' => true]);
        $selected = $this->warehouse('SECOND');

        $this->actingAs($actor)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $category->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'warehouse_encrypted_id' => $selected->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'reference_price' => '9.20',
        ])->assertCreated();

        $price = ProductPrice::query()->sole();
        $this->assertSame($selected->id, $price->warehouse_id);
        $this->assertSame('9.20', $price->reference_price);
    }

    private function newPricePayload(Product $product, ProductUnit $unit, Warehouse $warehouse): array
    {
        return [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $unit->encrypted_id,
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
            'purchase_price' => '45.00',
            'reference_price' => '60.00',
            'is_active' => true,
        ];
    }

    private function manageUrl(Product $product, string $tab): string
    {
        return '/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => $tab,
        ]);
    }

    private function editor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permission::findOrCreate('categories.view', 'web'),
            Permission::findOrCreate('categories.update', 'web'),
        ]);

        return $user;
    }

    private function product(User $actor, string $code): Product
    {
        $category = Category::query()->firstOrCreate(['code' => 'JUS'], ['slug' => 'jus', 'name' => 'Jus']);
        $unit = Unit::query()->firstOrCreate(['code' => 'BT'], ['name' => 'Bouteille', 'symbol' => 'bt']);

        return Product::query()->create([
            'category_id' => $category->id,
            'base_unit_id' => $unit->id,
            'code' => $code,
            'name' => 'Jus de mangue',
            'slug' => strtolower($code),
            'created_by' => $actor->id,
        ]);
    }

    private function carton(Product $product): ProductUnit
    {
        return $product->productUnits()->create([
            'unit_id' => $product->base_unit_id,
            'code' => 'CARTON-'.$product->code,
            'name' => 'Carton',
            'conversion_factor' => '12',
        ]);
    }

    private function warehouse(string $code): Warehouse
    {
        return Warehouse::query()->create(['code' => $code, 'name' => $code]);
    }

    private function assertPriceActivity(string $action, ProductPrice $price, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'product_prices.'.$action,
            'entity_type' => ProductPrice::class,
            'entity_id' => $price->id,
            'user_id' => $actor->id,
        ])->count());
    }
}
