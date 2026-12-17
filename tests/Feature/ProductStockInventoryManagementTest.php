<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockInventory;
use App\Models\StockInventoryItem;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductStockInventoryManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products/inventories';

    private const string FullEndpoint = self::Endpoint.'/full';

    private const string DetailsEndpoint = self::Endpoint.'/details';

    public function test_validation_applies_the_product_count_once_and_records_the_linked_movement(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $stock = $this->stock($product, $warehouse);
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);
        $this->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertOk()
            ->assertJsonPath('inventory.status', 'IN_PROGRESS')
            ->assertJsonPath('inventory.expected_quantity', '18.500001')
            ->assertJsonPath('inventory.expected_damaged_quantity', '1.000000');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'count', 'counted_quantity' => '12.5', 'damaged_quantity' => '2'])->assertOk()
            ->assertJsonPath('inventory.status', 'IN_PROGRESS');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'submit', 'counted_quantity' => '12.5', 'damaged_quantity' => '2'])->assertOk()
            ->assertJsonPath('inventory.status', 'PENDING_VALIDATION');
        $this->assertSame('18.500001', $stock->refresh()->quantity);
        $this->assertDatabaseEmpty('stock_movements');

        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk()
            ->assertJsonPath('inventory.status', 'VALIDATED')
            ->assertJsonPath('inventory.variance', '-6.000001')
            ->assertJsonPath('inventory.damaged_variance', '1.000000');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();

        $inventory = StockInventory::query()->sole();
        $item = StockInventoryItem::query()->sole();
        $movement = StockMovement::query()->sole();
        $adjustment = StockAdjustment::query()->sole();
        $adjustmentItem = StockAdjustmentItem::query()->sole();
        $this->assertSame('PARTIAL', $inventory->type);
        $this->assertSame($actor->id, $inventory->validated_by);
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame($actor->id, $item->counted_by);
        $this->assertSame('12.500000', $stock->refresh()->quantity);
        $this->assertSame('2.000000', $stock->damaged_quantity);
        $this->assertSame($item->counted_at->toDateTimeString(), $stock->last_counted_at->toDateTimeString());
        $this->assertSame('INVENTORY_LOSS', $movement->type);
        $this->assertSame('-6.000001', $movement->quantity_delta);
        $this->assertSame($inventory->reference, $movement->document_reference);
        $this->assertSame($inventory->id, $adjustment->stock_inventory_id);
        $this->assertSame('INVENTORY', $adjustment->type->value);
        $this->assertSame('VALIDATED', $adjustment->status->value);
        $this->assertSame($item->id, $adjustmentItem->stock_inventory_item_id);
        $this->assertSame('-6.000001', (string) $adjustmentItem->variance());
        $this->assertActivityOnce('stock_inventories.create', $inventory, $actor);
        $this->assertActivityOnce('stock_inventory_items.create', $item, $actor);
        $this->assertActivityOnce('stock_inventory_items.update', $item, $actor);
        $this->assertActivityOnce('stocks.update', $stock, $actor);
        $this->assertActivityOnce('stock_movements.create', $movement, $actor);
        $this->assertActivityOnce('stock_adjustments.create', $adjustment, $actor);
        $this->assertActivityOnce('stock_adjustment_items.create', $adjustmentItem, $actor);

        $this->getJson('/api/admin/categories/products/manage?'.http_build_query(['product_encrypted_id' => $product->encrypted_id, 'tab' => 'inventories']))
            ->assertOk()->assertJsonPath('entries.0.reference', $inventory->reference)->assertJsonPath('entries.0.status', 'VALIDATED');
    }

    public function test_validation_rejects_a_changed_damaged_quantity_until_the_stock_is_recounted(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $stock = $this->stock($product, $warehouse);
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);
        $this->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertOk();
        $this->putJson(self::Endpoint, [...$target, 'action' => 'submit', 'counted_quantity' => '18.500001', 'damaged_quantity' => '1'])->assertOk();
        $stock->update(['damaged_quantity' => '3']);

        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertConflict();
        $this->assertSame('3.000000', $stock->refresh()->damaged_quantity);
        $this->assertDatabaseEmpty('stock_movements');

        $this->putJson(self::Endpoint, [...$target, 'action' => 'recount'])->assertOk()
            ->assertJsonPath('inventory.status', 'IN_PROGRESS')->assertJsonPath('inventory.counted_quantity', null)
            ->assertJsonPath('inventory.expected_damaged_quantity', '3.000000');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'submit', 'counted_quantity' => '18.500001', 'damaged_quantity' => '3'])->assertOk();
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertNotNull($stock->refresh()->last_counted_at);
        $this->assertDatabaseEmpty('stock_adjustments');
    }

    public function test_cancelling_a_draft_requires_a_reason_and_leaves_stock_unchanged(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);

        $this->putJson(self::Endpoint, [...$target, 'action' => 'cancel'])->assertUnprocessable()
            ->assertJsonValidationErrors('cancellation_reason');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'cancel', 'cancellation_reason' => 'Report du comptage'])->assertOk()
            ->assertJsonPath('inventory.status', 'CANCELLED')->assertJsonPath('inventory.cancellation_reason', 'Report du comptage');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertDatabaseEmpty('stocks');
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_an_inventory_can_discover_stock_in_an_entrepot_without_an_initialized_quantity(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);
        $this->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertOk()
            ->assertJsonPath('inventory.expected_quantity', '0.000000');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'submit', 'counted_quantity' => '2', 'damaged_quantity' => '0'])->assertOk();
        $this->assertDatabaseEmpty('stocks');

        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();

        $this->assertDatabaseHas('stocks', ['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'quantity' => 2]);
        $this->assertDatabaseHas('stock_movements', ['type' => 'INVENTORY_GAIN', 'quantity_before' => 0, 'quantity_after' => 2]);
    }

    public function test_an_inventory_action_is_scoped_to_the_selected_product_and_requires_catalogue_update_permission(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $otherProduct = $product->replicate();
        $otherProduct->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);

        $this->putJson(self::Endpoint, [...$target, 'action' => 'start', 'product_encrypted_id' => $otherProduct->encrypted_id])->assertNotFound();
        $this->actingAs($viewer)->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertForbidden();
        $this->assertDatabaseHas('stock_inventories', ['status' => 'DRAFT']);
    }

    public function test_inventory_list_paginates_inventories_and_loads_item_quantities_in_details(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $this->stock($product, $warehouse);
        $this->actingAs($actor);
        $target = $this->createInventory($product, $warehouse);
        $this->putJson(self::Endpoint, [...$target, 'action' => 'start'])->assertOk();
        $this->putJson(self::Endpoint, [...$target, 'action' => 'submit', 'counted_quantity' => '12.5', 'damaged_quantity' => '1'])->assertOk();

        $archivedProduct = $product->replicate();
        $archivedProduct->fill(['code' => 'JUS-02', 'name' => 'Jus d’orange', 'slug' => 'jus-02'])->save();
        $secondary = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Dépôt secondaire']);
        $fullInventory = StockInventory::query()->create([
            'reference' => 'INV-COMPLET',
            'warehouse_id' => $secondary->id,
            'inventory_date' => '2026-12-18',
            'created_by' => $actor->id,
        ]);
        $fullInventory->items()->create(['product_id' => $product->id]);
        $fullInventory->items()->create(['product_id' => $archivedProduct->id]);
        $archivedProduct->delete();
        $secondary->delete();

        $list = $this->getJson(self::Endpoint)->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.reference', 'INV-COMPLET')
            ->assertJsonPath('data.0.warehouse.code', 'SECOND')
            ->assertJsonMissingPath('data.0.product')
            ->assertJsonMissingPath('data.0.items')
            ->assertJsonMissingPath('data.1.expected_quantity')
            ->assertJsonPath('data.1.inventory_date', '2026-12-16')
            ->assertJsonPath('data.1.status', 'PENDING_VALIDATION')
            ->assertJsonCount(2, 'filter_options.warehouses');

        $this->getJson(self::Endpoint.'?warehouse_code=SECOND&status=DRAFT&date_from=2026-12-18&date_to=2026-12-18&search=JUS-02')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.reference', 'INV-COMPLET');
        $this->getJson(self::Endpoint.'?warehouse_code=SECOND&status=PENDING_VALIDATION')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson(self::Endpoint.'?warehouse_code=DEPOT&date_to=2026-12-15')->assertOk()->assertJsonPath('meta.total', 0);

        $this->getJson(self::DetailsEndpoint.'?'.http_build_query(['inventory_encrypted_id' => $list->json('data.0.inventory_encrypted_id')]))
            ->assertOk()->assertJsonPath('inventory.reference', 'INV-COMPLET')
            ->assertJsonCount(2, 'inventory.items')
            ->assertJsonPath('inventory.items.0.product.code', 'JUS-01')
            ->assertJsonPath('inventory.items.1.product.code', 'JUS-02')
            ->assertJsonPath('inventory.items.1.expected_quantity', '0.000000')
            ->assertJsonPath('inventory.items.1.counted_quantity', null)
            ->assertJsonPath('inventory.items.1.variance', null)
            ->assertJsonPath('entry', null);

        $detail = $this->getJson(self::DetailsEndpoint.'?'.http_build_query(['inventory_encrypted_id' => $list->json('data.1.inventory_encrypted_id')]))
            ->assertOk()
            ->assertJsonPath('entry.product.name', 'Jus de mangue')
            ->assertJsonPath('entry.expected_quantity', '18.500001')
            ->assertJsonPath('entry.counted_quantity', '12.500000')
            ->assertJsonPath('entry.variance', '-6.000001');

        $this->putJson(self::Endpoint, [
            'product_encrypted_id' => $detail->json('entry.product.encrypted_id'),
            'inventory_encrypted_id' => $detail->json('entry.inventory_encrypted_id'),
            'action' => 'validate',
        ])->assertOk()->assertJsonPath('inventory.status', 'VALIDATED');
    }

    public function test_inventory_list_preserves_inventory_permissions_and_validates_filters(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));

        $this->getJson(self::Endpoint)->assertUnauthorized();
        $this->getJson(self::DetailsEndpoint)->assertUnauthorized();
        $this->actingAs($viewer)->getJson(self::Endpoint)->assertForbidden();
        $this->getJson(self::DetailsEndpoint)->assertForbidden();

        $viewer->givePermissionTo(Permission::findOrCreate('categories.update', 'web'));
        $this->getJson(self::Endpoint.'?status=INCONNU&date_from=2026-12-18&date_to=2026-12-16')->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'date_to']);
    }

    public function test_full_inventory_counts_all_tracked_products_in_one_warehouse_and_applies_stock_once(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $stock = $this->stock($product, $warehouse);
        $otherWarehouse = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Dépôt secondaire']);
        $otherStock = $this->stock($product, $otherWarehouse);
        $uninitialized = $product->replicate();
        $uninitialized->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $untracked = $product->replicate();
        $untracked->fill(['code' => 'JUS-03', 'slug' => 'jus-03', 'track_stock' => false])->save();
        $archived = $product->replicate();
        $archived->fill(['code' => 'JUS-04', 'slug' => 'jus-04'])->save();
        $archived->delete();

        $created = $this->actingAs($actor)->postJson(self::FullEndpoint, [
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
            'inventory_date' => '2026-12-16',
        ])->assertCreated()->assertJsonPath('inventory.status', 'IN_PROGRESS')
            ->assertJsonCount(2, 'inventory.items')
            ->assertJsonPath('inventory.items.0.product.code', 'JUS-01')
            ->assertJsonPath('inventory.items.0.expected_quantity', '18.500001')
            ->assertJsonPath('inventory.items.1.product.code', 'JUS-02')
            ->assertJsonPath('inventory.items.1.expected_quantity', '0.000000');
        $inventoryId = ['inventory_encrypted_id' => $created->json('inventory.inventory_encrypted_id')];
        $first = ['id' => $created->json('inventory.items.0.id'), 'counted_quantity' => '12.5', 'damaged_quantity' => '2'];
        $second = ['id' => $created->json('inventory.items.1.id'), 'counted_quantity' => '3', 'damaged_quantity' => '0'];

        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'submit', 'counts' => [$first]])
            ->assertUnprocessable()->assertJsonValidationErrors('counted_quantity');
        $this->getJson(self::FullEndpoint.'?'.http_build_query($inventoryId))->assertOk()
            ->assertJsonPath('inventory.items.0.counted_quantity', null);

        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'count', 'counts' => [$first]])->assertOk()
            ->assertJsonPath('inventory.items.0.counted_quantity', '12.500000')
            ->assertJsonPath('inventory.items.1.counted_quantity', null);
        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'count', 'counts' => [[...$second, 'id' => 99999]]])
            ->assertUnprocessable()->assertJsonValidationErrors('counts');
        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'submit', 'counts' => [$second]])->assertOk()
            ->assertJsonPath('inventory.status', 'PENDING_VALIDATION');
        $this->assertDatabaseEmpty('stock_movements');

        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'validate'])->assertOk()->assertJsonPath('inventory.status', 'VALIDATED');
        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'validate'])->assertOk();

        $inventory = StockInventory::query()->sole();
        $this->assertSame('FULL', $inventory->type);
        $this->assertSame('12.500000', $stock->refresh()->quantity);
        $this->assertSame('2.000000', $stock->damaged_quantity);
        $this->assertSame('18.500001', $otherStock->refresh()->quantity);
        $this->assertDatabaseHas('stocks', ['product_id' => $uninitialized->id, 'warehouse_id' => $warehouse->id, 'quantity' => 3]);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseCount('stock_adjustments', 2);
        $this->assertActivityOnce('stock_inventories.create', $inventory, $actor);

        foreach ($inventory->items as $item) {
            $this->assertActivityOnce('stock_inventory_items.create', $item, $actor);
            $this->assertActivityOnce('stock_inventory_items.update', $item, $actor);
        }
    }

    public function test_full_inventory_validation_rolls_back_all_products_on_a_stock_conflict(): void
    {
        [$actor, $product, $warehouse] = $this->inventoryContext();
        $stock = $this->stock($product, $warehouse);
        $secondProduct = $product->replicate();
        $secondProduct->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $secondStock = $this->stock($secondProduct, $warehouse);

        $created = $this->actingAs($actor)->postJson(self::FullEndpoint, [
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
            'inventory_date' => '2026-12-16',
        ])->assertCreated();
        $inventoryId = ['inventory_encrypted_id' => $created->json('inventory.inventory_encrypted_id')];
        $counts = array_map(fn (array $item): array => ['id' => $item['id'], 'counted_quantity' => '9', 'damaged_quantity' => '1'], $created->json('inventory.items'));
        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'submit', 'counts' => $counts])->assertOk();
        $secondStock->update(['quantity' => 10]);

        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'validate'])->assertConflict();

        $this->assertSame('18.500001', $stock->refresh()->quantity);
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertDatabaseEmpty('stock_adjustments');
        $this->putJson(self::FullEndpoint, [...$inventoryId, 'action' => 'recount'])->assertOk()
            ->assertJsonPath('inventory.status', 'IN_PROGRESS')
            ->assertJsonPath('inventory.items.0.counted_quantity', null)
            ->assertJsonPath('inventory.items.1.expected_quantity', '10.000000');
    }

    /** @return array{User, Product, Warehouse} */
    private function inventoryContext(): array
    {
        $actor = User::factory()->create();
        $actor->givePermissionTo([
            Permission::findOrCreate('categories.view', 'web'),
            Permission::findOrCreate('categories.update', 'web'),
        ]);
        $category = Category::query()->create(['code' => 'JUS', 'slug' => 'jus', 'name' => 'Jus']);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'base_unit_id' => $unit->id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'slug' => 'jus-01',
            'track_stock' => true,
            'created_by' => $actor->id,
        ]);

        return [$actor, $product, Warehouse::query()->create(['code' => 'DEPOT', 'name' => 'Dépôt principal'])];
    }

    private function stock(Product $product, Warehouse $warehouse): Stock
    {
        return Stock::query()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => '18.500001',
            'damaged_quantity' => '1',
        ]);
    }

    /** @return array{product_encrypted_id: string, inventory_encrypted_id: string} */
    private function createInventory(Product $product, Warehouse $warehouse): array
    {
        $response = $this->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
            'inventory_date' => '2026-12-16',
        ])->assertCreated()->assertJsonPath('inventory.status', 'DRAFT');

        return ['product_encrypted_id' => $product->encrypted_id, 'inventory_encrypted_id' => $response->json('inventory.inventory_encrypted_id')];
    }

    private function assertActivityOnce(string $action, Model $record, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => $action,
            'entity_id' => $record->getKey(),
            'entity_type' => $record::class,
            'user_id' => $actor->id,
        ])->count());
    }
}
