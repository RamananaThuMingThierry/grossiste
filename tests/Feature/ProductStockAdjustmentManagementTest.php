<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductStockAdjustmentManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products/adjustments';

    public function test_a_correction_can_be_edited_as_a_draft_and_applies_its_line_to_stock_once(): void
    {
        [$actor, $product, $warehouse, $stock] = $this->stockContext();
        $this->actingAs($actor);
        $target = $this->createAdjustment($product, $warehouse);
        $fields = [...$this->fields(), 'quantity_after' => '13.000002', 'reason' => 'Écart de saisie corrigé'];

        $this->putJson(self::Endpoint, [...$target, ...$fields, 'action' => 'edit'])->assertOk()
            ->assertJsonPath('adjustment.quantity_after', '13.000002');
        $this->putJson(self::Endpoint, [...$target, ...$fields, 'action' => 'submit'])->assertOk()
            ->assertJsonPath('adjustment.status', 'PENDING_VALIDATION');
        $this->assertSame('10.000001', $stock->refresh()->quantity);
        $this->assertDatabaseEmpty('stock_movements');

        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk()->assertJsonPath('adjustment.status', 'VALIDATED');
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();

        $adjustment = StockAdjustment::query()->sole();
        $item = StockAdjustmentItem::query()->sole();
        $movement = StockMovement::query()->sole();
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame($actor->id, $adjustment->validated_by);
        $this->assertSame('10.000001', $item->quantity_before);
        $this->assertSame('13.000002', $stock->refresh()->quantity);
        $this->assertSame('3.000001', $movement->quantity_delta);
        $this->assertSame('CORRECTION', $movement->type);
        $this->assertSame($adjustment->reference, $movement->document_reference);
        $this->assertActivityOnce('stock_adjustments.create', $adjustment, $actor);
        $this->assertActivityOnce('stock_adjustment_items.create', $item, $actor);
        $this->assertActivityOnce('stock_adjustment_items.update', $item, $actor);
        $this->assertActivityOnce('stocks.update', $stock, $actor);
        $this->assertActivityOnce('stock_movements.create', $movement, $actor);

        $this->getJson('/api/admin/categories/products/manage?'.http_build_query(['product_encrypted_id' => $product->encrypted_id, 'tab' => 'adjustments']))
            ->assertOk()->assertJsonPath('entries.0.reference', $adjustment->reference)
            ->assertJsonPath('adjustment_warehouse_options.0.available_quantity', '13.000002');
    }

    public function test_a_damage_adjustment_transfers_the_reduction_into_damaged_stock(): void
    {
        [$actor, $product, $warehouse, $stock] = $this->stockContext();
        $this->actingAs($actor);
        $fields = [...$this->fields(), 'type' => 'DAMAGE', 'quantity_after' => '7.000001'];
        $target = $this->createAdjustment($product, $warehouse, $fields);

        $this->putJson(self::Endpoint, [...$target, ...$fields, 'action' => 'submit'])->assertOk();
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();

        $this->assertSame('7.000001', $stock->refresh()->quantity);
        $this->assertSame('5.000000', $stock->damaged_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => 'DAMAGE', 'quantity_delta' => -3]);
    }

    public function test_stale_adjustments_can_be_reopened_without_overwriting_new_stock(): void
    {
        [$actor, $product, $warehouse, $stock] = $this->stockContext();
        $this->actingAs($actor);
        $fields = [...$this->fields(), 'type' => 'LOSS', 'quantity_after' => '8'];
        $target = $this->createAdjustment($product, $warehouse, $fields);

        $this->putJson(self::Endpoint, [...$target, ...$fields, 'action' => 'submit'])->assertOk();
        $stock->update(['quantity' => '9']);
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertConflict();
        $this->assertDatabaseEmpty('stock_movements');

        $this->putJson(self::Endpoint, [...$target, 'action' => 'reopen'])->assertOk()
            ->assertJsonPath('adjustment.status', 'DRAFT')->assertJsonPath('adjustment.quantity_before', '9.000000');
        $this->putJson(self::Endpoint, [...$target, ...$fields, 'action' => 'submit'])->assertOk();
        $this->putJson(self::Endpoint, [...$target, 'action' => 'validate'])->assertOk();

        $this->assertSame('8.000000', $stock->refresh()->quantity);
        $this->assertSame('2.000000', $stock->damaged_quantity);
        $this->assertDatabaseHas('stock_movements', ['type' => 'LOSS', 'quantity_delta' => -1]);
    }

    public function test_a_loss_cannot_add_stock_and_inventory_adjustments_are_created_by_inventory_validation(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $payload = [...$this->fields(), 'product_encrypted_id' => $product->encrypted_id, 'warehouse_encrypted_id' => $warehouse->encrypted_id];

        $this->actingAs($actor)->postJson(self::Endpoint, [...$payload, 'type' => 'LOSS'])->assertUnprocessable()
            ->assertJsonValidationErrors('quantity_after');
        $this->postJson(self::Endpoint, [...$payload, 'type' => 'INVENTORY'])->assertUnprocessable()
            ->assertJsonValidationErrors('type');

        $this->assertDatabaseEmpty('stock_adjustments');
    }

    public function test_cancellation_is_product_scoped_and_requires_a_reason_without_changing_stock(): void
    {
        [$actor, $product, $warehouse, $stock] = $this->stockContext();
        $otherProduct = $product->replicate();
        $otherProduct->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $this->actingAs($actor);
        $target = $this->createAdjustment($product, $warehouse);
        $cancel = [...$target, 'action' => 'cancel', 'cancellation_reason' => 'Saisie en double'];

        $this->putJson(self::Endpoint, [...$cancel, 'product_encrypted_id' => $otherProduct->encrypted_id])->assertNotFound();
        $this->actingAs($viewer)->putJson(self::Endpoint, $cancel)->assertForbidden();
        $this->actingAs($actor)->putJson(self::Endpoint, [...$target, 'action' => 'cancel'])->assertUnprocessable()
            ->assertJsonValidationErrors('cancellation_reason');
        $this->putJson(self::Endpoint, $cancel)->assertOk()->assertJsonPath('adjustment.status', 'CANCELLED');

        $this->assertSame('10.000001', $stock->refresh()->quantity);
        $this->assertDatabaseEmpty('stock_movements');
    }

    /** @return array{User, Product, Warehouse, Stock} */
    private function stockContext(): array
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
        $warehouse = Warehouse::query()->create(['code' => 'DEPOT', 'name' => 'Dépôt principal']);
        $stock = Stock::query()->create([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => '10.000001',
            'damaged_quantity' => '2',
        ]);

        return [$actor, $product, $warehouse, $stock];
    }

    /** @return array{type: string, adjustment_date: string, quantity_after: string, reason: string} */
    private function fields(): array
    {
        return ['type' => 'CORRECTION', 'adjustment_date' => '2026-12-16', 'quantity_after' => '12', 'reason' => 'Écart de saisie'];
    }

    /**
     * @param  array<string, string>  $fields
     * @return array{product_encrypted_id: string, adjustment_encrypted_id: string}
     */
    private function createAdjustment(Product $product, Warehouse $warehouse, array $fields = []): array
    {
        $response = $this->postJson(self::Endpoint, [
            ...$this->fields(),
            ...$fields,
            'product_encrypted_id' => $product->encrypted_id,
            'warehouse_encrypted_id' => $warehouse->encrypted_id,
        ])->assertCreated()->assertJsonPath('adjustment.status', 'DRAFT');

        return ['product_encrypted_id' => $product->encrypted_id, 'adjustment_encrypted_id' => $response->json('adjustment.adjustment_encrypted_id')];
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
