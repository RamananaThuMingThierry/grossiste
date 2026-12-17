<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductStockManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products/stocks';

    private const string MovementsEndpoint = '/api/admin/categories/products/movements';

    public function test_initializing_stock_records_an_opening_movement_and_audits_each_record_once(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        Warehouse::query()->create(['code' => 'FERME', 'name' => 'Dépôt fermé', 'is_active' => false]);
        $payload = [...$this->amounts($product), 'warehouse_encrypted_id' => $warehouse->encrypted_id];

        $this->actingAs($actor)->getJson($this->manageUrl($product))->assertOk()
            ->assertJsonCount(1, 'stock_warehouse_options')
            ->assertJsonPath('stock_warehouse_options.0.code', 'DEPOT');
        $this->postJson(self::Endpoint, $payload)->assertCreated();

        $stock = Stock::query()->sole();
        $movement = StockMovement::query()->sole();
        $this->assertSame('10.123456', $stock->quantity);
        $this->assertSame('2.000000', $stock->damaged_quantity);
        $this->assertSame('OPENING_BALANCE', $movement->type);
        $this->assertSame('0.000000', $movement->quantity_before);
        $this->assertSame('10.123456', $movement->quantity_after);
        $this->assertSame($actor->id, $movement->created_by);
        $this->assertActivityOnce('stocks.create', $stock, $actor);
        $this->assertActivityOnce('stock_movements.create', $movement, $actor);

        $this->getJson($this->manageUrl($product))->assertOk()
            ->assertJsonPath('entries.0.warehouse.code', 'DEPOT')
            ->assertJsonPath('entries.0.quantity', '10.123456')
            ->assertJsonCount(0, 'stock_warehouse_options');
        $this->postJson(self::Endpoint, $payload)->assertUnprocessable()->assertJsonValidationErrors('warehouse_encrypted_id');
        $this->assertDatabaseCount('stocks', 1);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_corrections_require_a_reason_and_record_the_exact_delta_once_even_on_retry(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $stock = $this->existingStock($product, $warehouse);
        $payload = [
            ...$this->amounts($product),
            'stock_encrypted_id' => $stock->encrypted_id,
            'stock_version' => $stock->version(),
            'quantity' => '7.123455',
            'damaged_quantity' => '3',
        ];

        $this->actingAs($actor)->putJson(self::Endpoint, $payload)->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertDatabaseEmpty('stock_movements');
        $payload['reason'] = 'Écart constaté au dépôt';
        $this->putJson(self::Endpoint, $payload)->assertOk();
        $this->putJson(self::Endpoint, $payload)->assertOk();

        $movement = StockMovement::query()->sole();
        $this->assertSame('7.123455', $stock->refresh()->quantity);
        $this->assertSame('3.000000', $stock->damaged_quantity);
        $this->assertActivityOnce('stocks.update', $stock, $actor);
        $this->assertActivityOnce('stock_movements.create', $movement, $actor);
        $this->getJson($this->manageUrl($product, 'movements'))->assertOk()
            ->assertJsonPath('entries.0.type', 'CORRECTION')
            ->assertJsonPath('entries.0.quantity_before', '10.123456')
            ->assertJsonPath('entries.0.quantity_after', '7.123455')
            ->assertJsonPath('entries.0.quantity_delta', '-3.000001')
            ->assertJsonPath('entries.0.reason', 'Écart constaté au dépôt')
            ->assertJsonPath('entries.0.notes', 'Quantité endommagée de 2.000000 à 3.000000.');
    }

    public function test_threshold_edits_create_no_movement_and_reject_stale_or_invalid_values(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $stock = $this->existingStock($product, $warehouse);
        $payload = [...$this->amounts($product), 'stock_encrypted_id' => $stock->encrypted_id, 'stock_version' => $stock->version()];

        $this->actingAs($actor)->putJson(self::Endpoint, [...$payload, 'minimum_quantity' => '5', 'maximum_quantity' => '4'])
            ->assertUnprocessable()->assertJsonValidationErrors('maximum_quantity');
        $this->putJson(self::Endpoint, [...$payload, 'minimum_quantity' => '5', 'maximum_quantity' => null])->assertOk();
        $this->putJson(self::Endpoint, $payload)->assertConflict();

        $this->assertSame('5.000000', $stock->refresh()->minimum_quantity);
        $this->assertNull($stock->maximum_quantity);
        $this->assertDatabaseEmpty('stock_movements');
        $this->assertActivityOnce('stocks.update', $stock, $actor);
    }

    public function test_initialization_rejects_disabled_tracking_and_archived_warehouses(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $payload = [...$this->amounts($product), 'warehouse_encrypted_id' => $warehouse->encrypted_id];
        $product->update(['track_stock' => false]);

        $this->actingAs($actor)->postJson(self::Endpoint, $payload)->assertUnprocessable()->assertJsonValidationErrors('product_encrypted_id');
        $product->update(['track_stock' => true]);
        $warehouse->delete();
        $this->postJson(self::Endpoint, $payload)->assertUnprocessable()->assertJsonValidationErrors('warehouse_encrypted_id');

        $this->assertDatabaseEmpty('stocks');
        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_stock_updates_require_catalogue_edit_permission_and_the_matching_product(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $otherProduct = $product->replicate();
        $otherProduct->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $stock = $this->existingStock($otherProduct, $warehouse);
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $payload = [...$this->amounts($product), 'stock_encrypted_id' => $stock->encrypted_id, 'stock_version' => $stock->version()];

        $this->actingAs($viewer)->putJson(self::Endpoint, $payload)->assertForbidden();
        $this->actingAs($actor)->putJson(self::Endpoint, $payload)->assertNotFound();

        $this->assertDatabaseEmpty('stock_movements');
    }

    public function test_stock_movements_can_be_paginated_for_one_warehouse_even_after_it_is_archived(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $stock = $this->existingStock($product, $warehouse);
        $secondary = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Dépôt secondaire']);
        $otherStock = $this->existingStock($product, $secondary);

        foreach (range(1, 16) as $number) {
            $this->recordMovement($stock, $actor, "MVT-{$number}");
        }
        $this->recordMovement($otherStock, $actor, 'MVT-SECOND');
        $warehouse->delete();
        $url = $this->manageUrl($product, 'movements');
        $filteredUrl = $url.'&'.http_build_query(['stock_encrypted_id' => $stock->encrypted_id]);

        $this->actingAs($actor)->getJson($filteredUrl)->assertOk()
            ->assertJsonCount(15, 'entries')
            ->assertJsonPath('entries.0.reference', 'MVT-16')
            ->assertJsonPath('entries.0.warehouse.code', 'DEPOT')
            ->assertJsonPath('pagination.has_more', true)
            ->assertJsonMissing(['reference' => 'MVT-SECOND']);
        $this->getJson($filteredUrl.'&page=2')->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.reference', 'MVT-1')
            ->assertJsonPath('pagination.page', 2)
            ->assertJsonPath('pagination.has_more', false);
        $this->getJson($url)->assertOk()->assertJsonPath('entries.0.reference', 'MVT-SECOND');
    }

    public function test_stock_movement_filter_cannot_reveal_another_products_movements(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $otherProduct = $product->replicate();
        $otherProduct->fill(['code' => 'JUS-02', 'slug' => 'jus-02'])->save();
        $otherStock = $this->existingStock($otherProduct, $warehouse);
        $this->recordMovement($otherStock, $actor, 'MVT-OTHER-PRODUCT');

        $this->actingAs($actor)->getJson($this->manageUrl($product, 'movements').'&'.http_build_query([
            'stock_encrypted_id' => $otherStock->encrypted_id,
        ]))->assertOk()->assertJsonCount(0, 'entries');
    }

    public function test_stock_movement_filter_returns_422_for_an_invalid_stock_identifier(): void
    {
        [$actor, $product] = $this->stockContext();

        $this->actingAs($actor)->getJson($this->manageUrl($product, 'movements').'&stock_encrypted_id=invalide')
            ->assertUnprocessable()->assertJsonValidationErrors('stock_encrypted_id');
    }

    public function test_stock_movement_search_counts_and_paginates_only_matches_for_the_selected_stock(): void
    {
        [$actor, $product, $warehouse] = $this->stockContext();
        $stock = $this->existingStock($product, $warehouse);
        $secondary = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Dépôt secondaire']);
        $otherStock = $this->existingStock($product, $secondary);

        foreach (range(1, 10) as $number) {
            $this->recordMovement($stock, $actor, "MVT-COMPTAGE-{$number}");
        }
        $this->recordMovement($stock, $actor, 'MVT-MOTIF', reason: 'Comptage de décembre');
        $this->recordMovement($stock, $actor, 'MVT-NOTE', notes: 'Écart de comptage');
        $this->recordMovement($stock, $actor, 'MVT-AUTRE');
        $this->recordMovement($otherStock, $actor, 'MVT-SECOND', reason: 'Comptage hors entrepôt');
        $url = $this->manageUrl($product, 'movements').'&'.http_build_query([
            'stock_encrypted_id' => $stock->encrypted_id,
            'search' => 'comptage',
        ]);

        $this->actingAs($actor)->getJson($url.'&per_page=10')->assertOk()
            ->assertJsonCount(10, 'entries')
            ->assertJsonPath('entries.0.reference', 'MVT-NOTE')
            ->assertJsonPath('entries.1.reference', 'MVT-MOTIF')
            ->assertJsonPath('pagination.total', 12)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.has_more', true);
        $this->getJson($url.'&per_page=10&page=2')->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.1.reference', 'MVT-COMPTAGE-1')
            ->assertJsonPath('pagination.page', 2)
            ->assertJsonPath('pagination.has_more', false);
        $this->getJson($url.'&per_page=20')->assertOk()->assertJsonPath('pagination.per_page', 20)->assertJsonPath('pagination.last_page', 1);
        $this->getJson($url.'&per_page=50')->assertOk()->assertJsonPath('pagination.per_page', 50)->assertJsonPath('pagination.last_page', 1);
    }

    public function test_stock_movements_return_422_for_an_unsupported_page_size(): void
    {
        [$actor, $product] = $this->stockContext();

        $this->actingAs($actor)->getJson($this->manageUrl($product, 'movements').'&per_page=100')
            ->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_stock_movements_list_products_and_recorded_users_across_warehouses(): void
    {
        [$manager, $product, $warehouse] = $this->stockContext();
        $stock = $this->existingStock($product, $warehouse);
        $this->recordMovement($stock, $manager, 'MVT-ENTREE');

        $archivedProduct = $product->replicate();
        $archivedProduct->fill(['code' => 'JUS-02', 'name' => 'Jus d’orange', 'slug' => 'jus-02'])->save();
        $secondary = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Dépôt secondaire']);
        $secondaryStock = $this->existingStock($archivedProduct, $secondary);
        $operator = User::factory()->create(['name' => 'Opérateur stock']);
        $secondaryStock->movements()->create([
            'reference' => 'MVT-SORTIE',
            'type' => 'LOSS',
            'quantity_delta' => '-2.123456',
            'quantity_before' => '10.123456',
            'quantity_after' => '8',
            'created_by' => $operator->id,
            'occurred_at' => '2026-12-17 10:00:00',
        ]);
        $operator->delete();
        $archivedProduct->delete();
        $secondary->delete();

        $this->actingAs($manager)->getJson(self::MovementsEndpoint)->assertOk()
            ->assertJsonPath('meta', ['current_page' => 1, 'last_page' => 1, 'total' => 2])
            ->assertJsonPath('data.0.reference', 'MVT-SORTIE')
            ->assertJsonPath('data.0.product', ['code' => 'JUS-02', 'name' => 'Jus d’orange', 'encrypted_id' => null])
            ->assertJsonPath('data.0.type_label', 'Perte')
            ->assertJsonPath('data.0.warehouse', ['code' => 'SECOND', 'name' => 'Dépôt secondaire'])
            ->assertJsonPath('data.0.quantity_delta', '-2.123456')
            ->assertJsonPath('data.0.created_by', 'Opérateur stock')
            ->assertJsonPath('data.1.product.code', 'JUS-01')
            ->assertJsonPath('data.1.quantity_delta', '1.000000')
            ->assertJsonPath('data.1.created_by', $manager->name);

        $this->getJson(self::MovementsEndpoint.'?search=JUS-02')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.reference', 'MVT-SORTIE');

        $filterOptions = $this->getJson(self::MovementsEndpoint)->assertOk()->json('filter_options');
        $operatorOption = collect($filterOptions['users'])->firstWhere('matricule', $operator->matricule);
        $filters = [
            ['warehouse_code' => 'SECOND'],
            ['user_encrypted_id' => $operatorOption['encrypted_id']],
            ['type' => 'LOSS'],
            ['date_from' => '2026-12-17', 'date_to' => '2026-12-17'],
        ];

        foreach ($filters as $filter) {
            $this->getJson(self::MovementsEndpoint.'?'.http_build_query($filter))->assertOk()
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.reference', 'MVT-SORTIE');
        }

        $combined = $this->getJson(self::MovementsEndpoint.'?'.http_build_query(array_merge(...$filters)))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.reference', 'MVT-SORTIE');
        $combinedUsers = collect($combined->json('filter_options.users'));
        $this->assertSame($operatorOption['encrypted_id'], $combinedUsers->firstWhere('matricule', $operator->matricule)['encrypted_id']);

        $this->getJson(self::MovementsEndpoint.'?warehouse_code=SECOND&type=CORRECTION')->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_stock_movement_list_preserves_stock_permissions_and_validates_pagination(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));

        $this->getJson(self::MovementsEndpoint)->assertUnauthorized();
        $this->actingAs($viewer)->getJson(self::MovementsEndpoint)->assertForbidden();

        $viewer->givePermissionTo(Permission::findOrCreate('categories.update', 'web'));
        $this->getJson(self::MovementsEndpoint.'?per_page=15&page=0')->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'page']);
        $this->getJson(self::MovementsEndpoint.'?type=INCONNU&date_from=2026-12-17&date_to=2026-12-16')->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'date_to']);
        $this->getJson(self::MovementsEndpoint.'?user_encrypted_id=invalide')->assertUnprocessable()
            ->assertJsonValidationErrors('user_encrypted_id');
    }

    /** @return array{User, Product, Warehouse} */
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

        return [$actor, $product, Warehouse::query()->create(['code' => 'DEPOT', 'name' => 'Dépôt principal'])];
    }

    private function existingStock(Product $product, Warehouse $warehouse): Stock
    {
        $id = DB::table('stocks')->insertGetId([
            'product_id' => $product->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => '10.123456',
            'damaged_quantity' => '2',
            'minimum_quantity' => '1',
        ]);

        return Stock::query()->findOrFail($id);
    }

    private function recordMovement(Stock $stock, User $actor, string $reference, ?string $reason = null, ?string $notes = null): void
    {
        $stock->movements()->create([
            'reference' => $reference,
            'type' => 'CORRECTION',
            'quantity_before' => '0',
            'quantity_after' => '1',
            'quantity_delta' => '1',
            'reason' => $reason,
            'notes' => $notes,
            'created_by' => $actor->id,
            'occurred_at' => '2026-12-16 10:00:00',
        ]);
    }

    /** @return array<string, string> */
    private function amounts(Product $product): array
    {
        return [
            'product_encrypted_id' => $product->encrypted_id,
            'quantity' => '10.123456',
            'damaged_quantity' => '2',
            'minimum_quantity' => '1',
            'maximum_quantity' => '30',
        ];
    }

    private function manageUrl(Product $product, string $tab = 'stock'): string
    {
        return '/api/admin/categories/products/manage?'.http_build_query(['product_encrypted_id' => $product->encrypted_id, 'tab' => $tab]);
    }

    private function assertActivityOnce(string $action, Stock|StockMovement $record, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => $action,
            'entity_id' => $record->id,
            'entity_type' => $record::class,
            'user_id' => $actor->id,
        ])->count());
    }
}
