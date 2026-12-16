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
