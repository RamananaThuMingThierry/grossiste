<?php

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductUnit;
use App\Models\Role;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CategoryProductTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_without_authentication(): void
    {
        $this->postJson('/api/admin/categories/products')->assertUnauthorized();
    }

    public function test_returns_403_for_a_user_who_can_only_view_categories(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));

        $this->actingAs($user)
            ->postJson('/api/admin/categories/products')
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }

    public function test_super_admin_can_open_category_details_and_create_products_without_individual_permissions(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate(RoleEnum::SUPER_ADMIN->value, 'web'));
        $root = $this->category('Boissons');
        $child = $this->category('Jus', $root);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $this->actingAs($user);

        $this->getJson('/api/admin/categories/details?'.http_build_query(['encrypted_id' => $root->encrypted_id]))
            ->assertOk()
            ->assertJsonPath('abilities.update', true)
            ->assertJsonCount(1, 'product_unit_options');

        $this->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
        ])->assertCreated();

        $this->assertDatabaseHas('products', [
            'category_id' => $child->id,
            'code' => 'JUS-01',
            'created_by' => $user->id,
        ]);
    }

    public function test_creates_a_product_in_a_nested_subcategory_and_includes_it_in_category_details(): void
    {
        $user = $this->categoryEditor();
        $root = $this->category('Boissons');
        $child = $this->category('Sans alcool', $root);
        $grandchild = $this->category('Jus', $child);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        Unit::query()->create(['code' => 'OLD', 'name' => 'Ancienne unité', 'symbol' => 'old', 'is_active' => false]);
        $this->actingAs($user);

        $this->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $grandchild->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'created_by' => 999,
        ])->assertCreated();

        $this->assertDatabaseHas('products', [
            'category_id' => $grandchild->id,
            'base_unit_id' => $unit->id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'created_by' => $user->id,
            'track_stock' => true,
            'is_active' => true,
        ]);

        $this->getJson('/api/admin/categories/details?'.http_build_query(['encrypted_id' => $root->encrypted_id]))
            ->assertOk()
            ->assertJsonPath('category.products_count', 1)
            ->assertJsonPath('category.direct_products_count', 0)
            ->assertJsonPath('children.0.products_count', 1)
            ->assertJsonPath('children.0.children.0.products.0.code', 'JUS-01')
            ->assertJsonPath('children.0.children.0.products.0.name', 'Jus de mangue')
            ->assertJsonCount(1, 'product_unit_options')
            ->assertJsonPath('product_unit_options.0.name', 'Bouteille');
    }

    public function test_saves_the_complete_product_form_and_records_the_creation_in_the_activity_log(): void
    {
        $disk = Storage::fake('public');
        $user = $this->categoryEditor();
        $root = $this->category('Boissons');
        $child = $this->category('Jus', $root);
        $unit = Unit::query()->create(['code' => 'UNIT', 'name' => 'Unité', 'symbol' => 'U']);
        $brand = Brand::query()->create(['code' => 'MANGUE', 'name' => 'Mangue', 'slug' => 'mangue']);
        Brand::query()->create(['code' => 'OLD', 'name' => 'Ancienne marque', 'slug' => 'ancienne-marque', 'is_active' => false]);
        $image = UploadedFile::fake()->createWithContent(
            'mangue.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lHsAAAAASUVORK5CYII='),
        );

        $this->actingAs($user)->post('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'brand_encrypted_id' => $brand->encrypted_id,
            'code' => 'JUS-42',
            'name' => 'Jus de mangue 1 L',
            'slug' => 'mangue-1l',
            'description' => 'Jus pressé en bouteille.',
            'reference' => 'REF-MANGUE',
            'image' => $image,
            'track_stock' => '0',
            'is_active' => '0',
        ], ['Accept' => 'application/json'])->assertCreated();

        $product = Product::query()->where('code', 'JUS-42')->firstOrFail();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'category_id' => $child->id,
            'base_unit_id' => $unit->id,
            'brand_id' => $brand->id,
            'created_by' => $user->id,
            'name' => 'Jus de mangue 1 L',
            'slug' => 'mangue-1l',
            'description' => 'Jus pressé en bouteille.',
            'reference' => 'REF-MANGUE',
            'track_stock' => false,
            'is_active' => false,
        ]);
        $this->assertStringStartsWith('products/', $product->image);
        $disk->assertExists($product->image);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'products.create',
            'entity_type' => Product::class,
            'entity_id' => $product->id,
            'user_id' => $user->id,
        ]);

        $this->getJson('/api/admin/categories/details?'.http_build_query(['encrypted_id' => $root->encrypted_id]))
            ->assertOk()
            ->assertJsonPath('children.0.products.0.image_url', $disk->url($product->image))
            ->assertJsonPath('product_unit_options.0.code', 'UNIT')
            ->assertJsonCount(1, 'product_brand_options')
            ->assertJsonPath('product_brand_options.0.name', 'Mangue');
    }

    public function test_returns_422_for_a_file_that_is_not_a_product_image(): void
    {
        $disk = Storage::fake('public');
        $user = $this->categoryEditor();
        $child = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);

        $this->actingAs($user)->post('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-42',
            'name' => 'Jus de mangue',
            'image' => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('products', 0);
        $disk->assertDirectoryEmpty('products');
        $this->assertDatabaseMissing('audit_logs', ['action' => 'products.create']);
    }

    public function test_returns_422_for_a_duplicate_product_code(): void
    {
        $user = $this->categoryEditor();
        $child = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $payload = [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
        ];
        $this->actingAs($user)->postJson('/api/admin/categories/products', $payload)->assertCreated();

        $this->postJson('/api/admin/categories/products', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.code.0', 'Ce code produit est déjà utilisé.');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_returns_422_for_a_duplicate_product_slug_with_a_different_code(): void
    {
        $user = $this->categoryEditor();
        $child = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $payload = [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'slug' => 'jus-de-mangue',
        ];
        $this->actingAs($user)->postJson('/api/admin/categories/products', $payload)->assertCreated();

        $this->postJson('/api/admin/categories/products', [...$payload, 'code' => 'JUS-02'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.slug.0', 'Ce slug produit est déjà utilisé.');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_returns_422_for_an_inactive_base_unit(): void
    {
        $user = $this->categoryEditor();
        $child = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'OLD', 'name' => 'Ancienne unité', 'symbol' => 'old', 'is_active' => false]);

        $this->actingAs($user)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
        ])->assertUnprocessable()->assertJsonValidationErrors('base_unit_encrypted_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_creates_a_product_directly_in_the_active_root_category_and_logs_it_once(): void
    {
        $user = $this->categoryEditor();
        $root = $this->category('Boissons');
        $this->category('Jus', $root);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);

        $this->actingAs($user)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $root->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
        ])->assertCreated();

        $product = Product::query()->where('code', 'JUS-01')->sole();
        $this->assertSame($root->id, $product->category_id);
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'products.create',
            'entity_type' => Product::class,
            'entity_id' => $product->id,
            'user_id' => $user->id,
        ])->count());

        $this->getJson('/api/admin/categories/details?'.http_build_query(['encrypted_id' => $root->encrypted_id]))
            ->assertOk()
            ->assertJsonPath('category.direct_products_count', 1)
            ->assertJsonPath('category.direct_products.0.code', 'JUS-01')
            ->assertJsonCount(0, 'children.0.products');
    }

    public function test_returns_422_for_an_inactive_root_category(): void
    {
        $user = $this->categoryEditor();
        $root = $this->category('Boissons');
        $root->update(['is_active' => false]);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);

        $this->actingAs($user)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $root->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
        ])->assertUnprocessable()->assertJsonValidationErrors('category_encrypted_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_saves_and_updates_base_unit_prices_with_one_history_entry_per_change(): void
    {
        $user = $this->categoryEditor();
        $root = $this->category('Boissons');
        $child = $this->category('Jus', $root);
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        DB::table('warehouses')->insert(['code' => 'DEPOT', 'name' => 'Dépôt principal', 'is_main' => true]);
        CompanySetting::query()->create(['name' => 'Grossiste', 'currency' => 'EUR']);

        $this->actingAs($user)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'purchase_price' => '12.40',
            'reference_price' => '16.50',
        ])->assertCreated();

        $product = Product::query()->firstOrFail();
        $this->assertSame($unit->id, $product->baseProductUnit->unit_id);
        $price = $product->baseProductUnit->price;
        $this->assertSame('EUR', $price->currency);

        $payload = [
            'product_encrypted_id' => $product->encrypted_id,
            'purchase_price' => '12.4',
            'reference_price' => '18.00',
            'reason' => 'Nouveau tarif',
        ];
        $this->putJson('/api/admin/categories/products/prices', $payload)->assertOk();
        $this->putJson('/api/admin/categories/products/prices', $payload)->assertOk();

        $this->assertDatabaseCount('product_price_histories', 3);
        $this->assertDatabaseHas('product_price_histories', [
            'product_price_id' => $price->id,
            'price_type' => 'REFERENCE',
            'old_price' => '16.50',
            'new_price' => '18.00',
            'reason' => 'Nouveau tarif',
            'changed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'product_prices.update',
            'entity_type' => ProductPrice::class,
            'entity_id' => $price->id,
            'user_id' => $user->id,
        ]);

        $viewer = User::factory()->create();
        $viewer->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));
        $this->actingAs($viewer)
            ->getJson('/api/admin/categories/details?'.http_build_query(['encrypted_id' => $root->encrypted_id]))
            ->assertOk()
            ->assertJsonPath('children.0.products.0.base_unit', 'Bouteille')
            ->assertJsonPath('children.0.products.0.reference_price', '18.00')
            ->assertJsonMissingPath('children.0.products.0.purchase_price');
    }

    public function test_edits_and_soft_deletes_a_product_and_journals_both_actions(): void
    {
        $user = $this->categoryEditor();
        $child = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $this->actingAs($user)->postJson('/api/admin/categories/products', [
            'category_encrypted_id' => $child->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue',
            'slug' => 'jus-de-mangue',
        ])->assertCreated();
        $product = Product::query()->firstOrFail();

        $this->post('/api/admin/categories/products', [
            '_method' => 'PUT',
            'product_encrypted_id' => $product->encrypted_id,
            'code' => 'JUS-01',
            'name' => 'Jus de mangue 1 L',
            'slug' => 'jus-de-mangue',
            'is_active' => '0',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'base_unit_id' => $unit->id,
            'name' => 'Jus de mangue 1 L',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'products.update', 'entity_id' => $product->id, 'user_id' => $user->id]);

        $target = ['product_encrypted_id' => $product->encrypted_id];
        $this->deleteJson('/api/admin/categories/products', $target)->assertForbidden();
        $user->givePermissionTo(Permission::findOrCreate('categories.delete', 'web'));
        $this->deleteJson('/api/admin/categories/products', $target)->assertOk();

        $this->assertSoftDeleted($product);
        $this->assertDatabaseHas('audit_logs', ['action' => 'products.delete', 'entity_id' => $product->id, 'user_id' => $user->id]);
    }

    public function test_product_management_requires_permission_to_update_the_catalogue(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('categories.view', 'web'));

        $this->actingAs($user)->getJson('/api/admin/categories/products/manage')
            ->assertForbidden();
    }

    public function test_product_management_shows_the_selected_products_stock_movements_and_price_history(): void
    {
        $user = $this->categoryEditor();
        $category = $this->category('Jus', $this->category('Boissons'));
        $unit = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $warehouseId = DB::table('warehouses')->insertGetId(['code' => 'DEPOT', 'name' => 'Dépôt principal', 'is_main' => true]);
        $productFields = [
            'category_encrypted_id' => $category->encrypted_id,
            'base_unit_encrypted_id' => $unit->encrypted_id,
            'name' => 'Jus de mangue',
            'purchase_price' => '12.40',
            'reference_price' => '16.50',
        ];
        $this->actingAs($user)->postJson('/api/admin/categories/products', [...$productFields, 'code' => 'JUS-01'])->assertCreated();
        $this->postJson('/api/admin/categories/products', [...$productFields, 'code' => 'JUS-02'])->assertCreated();
        $product = Product::query()->where('code', 'JUS-01')->firstOrFail();
        $otherProduct = Product::query()->where('code', 'JUS-02')->firstOrFail();
        foreach ([$product->id => 'MVT-01', $otherProduct->id => 'MVT-02'] as $productId => $reference) {
            $stockId = DB::table('stocks')->insertGetId([
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => '24.500000',
            ]);
            DB::table('stock_movements')->insert([
                'stock_id' => $stockId,
                'reference' => $reference,
                'type' => 'OPENING_BALANCE',
                'quantity_delta' => '24.500000',
                'quantity_before' => 0,
                'quantity_after' => '24.500000',
                'created_by' => $user->id,
                'occurred_at' => '2026-12-15 12:30:00',
            ]);
        }
        $url = '/api/admin/categories/products/manage?'.http_build_query(['product_encrypted_id' => $product->encrypted_id]);

        $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('product.code', 'JUS-01')
            ->assertJsonPath('product.category.name', 'Jus')
            ->assertJsonPath('product.purchase_price', '12.40');
        $this->getJson($url.'&tab=stock')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.warehouse.name', 'Dépôt principal')
            ->assertJsonPath('entries.0.quantity', '24.500000');
        $this->getJson($url.'&tab=movements')
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.reference', 'MVT-01')
            ->assertJsonPath('pagination.has_more', false);
        $this->getJson($url.'&tab=price-history')
            ->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.changed_by', $user->name)
            ->assertJsonPath('entries.0.new_price', '16.50');
    }

    public function test_product_summary_shows_the_base_tariff_and_barcode_with_stock_across_active_warehouses(): void
    {
        $user = $this->categoryEditor();
        $category = $this->category('Jus');
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $category, $bottle, 'JUS-01');
        $otherProduct = $this->productForUnits($user, $category, $bottle, 'JUS-02');
        $baseUnit = $product->productUnits()->create(['unit_id' => $bottle->id, 'code' => 'BASE-JUS', 'name' => 'Bouteille', 'is_base' => true]);
        $carton = $this->cartonForProduct($product, 'CARTON-JUS');

        $main = Warehouse::query()->create(['code' => 'MAIN', 'name' => 'Principal', 'is_main' => true]);
        $secondary = Warehouse::query()->create(['code' => 'SECOND', 'name' => 'Secondaire']);
        $inactive = Warehouse::query()->create(['code' => 'INACTIVE', 'name' => 'Inactif', 'is_active' => false]);
        $archived = Warehouse::query()->create(['code' => 'ARCHIVED', 'name' => 'Archivé']);
        $archived->delete();
        foreach ([[$main, '24.500001'], [$secondary, '8.125000'], [$inactive, '100'], [$archived, '400']] as [$warehouse, $quantity]) {
            Stock::query()->create(['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'quantity' => $quantity, 'damaged_quantity' => '4']);
        }
        Stock::query()->create(['product_id' => $otherProduct->id, 'warehouse_id' => $main->id, 'quantity' => '500']);

        $baseUnit->prices()->create(['warehouse_id' => $secondary->id, 'purchase_price' => '10', 'reference_price' => '13', 'created_by' => $user->id]);
        $baseUnit->prices()->create(['warehouse_id' => $main->id, 'purchase_price' => '12.40', 'reference_price' => '16.50', 'currency' => 'EUR', 'created_by' => $user->id]);
        $carton->prices()->create(['warehouse_id' => $main->id, 'purchase_price' => '90', 'reference_price' => '100', 'created_by' => $user->id]);

        $product->barcodes()->create(['barcode' => 'GEN-001', 'is_primary' => true]);
        $product->barcodes()->create(['barcode' => 'CTN-001', 'product_unit_id' => $carton->id, 'is_primary' => true]);
        $product->barcodes()->create(['barcode' => '00001', 'type' => 'Interne', 'product_unit_id' => $baseUnit->id]);
        $primary = $product->barcodes()->create(['barcode' => '0012345', 'type' => 'Code 128', 'product_unit_id' => $baseUnit->id, 'is_primary' => true]);

        $url = '/api/admin/categories/products/manage?'.http_build_query(['product_encrypted_id' => $product->encrypted_id]);
        $this->actingAs($user)->getJson($url)->assertOk()
            ->assertJsonPath('product.available_stock', '32.625001')
            ->assertJsonPath('product.purchase_price', '12.40')
            ->assertJsonPath('product.reference_price', '16.50')
            ->assertJsonPath('product.currency', 'EUR')
            ->assertJsonPath('product.base_barcode', ['barcode' => '0012345', 'type' => 'Code 128']);

        $primary->update(['is_active' => false]);
        $product->update(['track_stock' => false]);
        $this->getJson($url.'&tab=units')->assertOk()
            ->assertJsonPath('product.available_stock', '32.625001')
            ->assertJsonPath('product.base_barcode.barcode', '00001');
    }

    public function test_units_tab_lists_only_the_selected_products_non_deleted_units(): void
    {
        $user = $this->categoryEditor();
        $category = $this->category('Jus', $this->category('Boissons'));
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $category, $bottle, 'JUS-01');
        $otherProduct = $this->productForUnits($user, $category, $bottle, 'JUS-02');
        $productUnit = $this->cartonForProduct($product, 'CARTON-01');
        $this->cartonForProduct($product, 'CARTON-02', ['conversion_factor' => '24'])->delete();
        $this->cartonForProduct($otherProduct, 'CARTON-03');

        $this->actingAs($user)->getJson('/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => 'units',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.code', $productUnit->code)
            ->assertJsonPath('entries.0.conversion_factor', '12.000000')
            ->assertJsonPath('entries.0.unit.name', 'Bouteille')
            ->assertJsonPath('product_unit_options.0.symbol', 'bt');
    }

    public function test_units_tab_returns_one_active_image_per_unit_preferring_the_primary_image(): void
    {
        $user = $this->categoryEditor();
        $category = $this->category('Jus', $this->category('Boissons'));
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $category, $bottle, 'JUS-01');
        $carton = $this->cartonForProduct($product, 'CARTON-12');
        $pack = $this->cartonForProduct($product, 'CARTON-24', ['conversion_factor' => '24']);
        $pallet = $this->cartonForProduct($product, 'CARTON-48', ['conversion_factor' => '48']);

        $product->images()->createMany([
            ['product_unit_id' => $carton->id, 'path' => 'products/carton-autre.jpg', 'sort_order' => 1],
            [
                'product_unit_id' => $carton->id, 'path' => 'products/carton-principale.jpg',
                'is_primary' => true, 'sort_order' => 3, 'alt_text' => 'Carton de 12 bouteilles',
            ],
            ['product_unit_id' => $pack->id, 'path' => 'products/pack-autre.jpg', 'sort_order' => 4],
            ['product_unit_id' => $pack->id, 'path' => 'products/pack-premiere.jpg', 'sort_order' => 2],
            ['product_unit_id' => $pack->id, 'path' => 'products/pack-suivante.jpg', 'sort_order' => 2],
            ['product_unit_id' => $pallet->id, 'path' => 'products/palette-inactive.jpg', 'is_active' => false],
            ['path' => 'products/couverture.jpg', 'is_primary' => true],
        ]);

        $this->actingAs($user)->getJson('/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => 'units',
        ]))
            ->assertOk()
            ->assertJsonCount(3, 'entries')
            ->assertJsonPath('entries.0.image', [
                'url' => Storage::disk('public')->url('products/carton-principale.jpg'),
                'alt_text' => 'Carton de 12 bouteilles',
            ])
            ->assertJsonPath('entries.1.image.url', Storage::disk('public')->url('products/pack-premiere.jpg'))
            ->assertJsonPath('entries.2.image', null);
    }

    public function test_adding_a_default_product_unit_creates_the_missing_base_and_logs_the_addition_once(): void
    {
        $user = $this->categoryEditor();
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $this->category('Jus', $this->category('Boissons')), $bottle, 'JUS-01');

        $this->actingAs($user)->postJson('/api/admin/categories/products/units', [
            'product_encrypted_id' => $product->encrypted_id,
            'unit_encrypted_id' => $bottle->encrypted_id,
            'code' => 'CARTON-01',
            'name' => 'Carton de 12',
            'conversion_factor' => '12',
            'is_active' => true,
            'is_default' => true,
            'sort_order' => 5,
        ])->assertCreated();

        $this->assertFalse($product->baseProductUnit->is_default);
        $this->assertSame('1.000000', $product->baseProductUnit->conversion_factor);
        $carton = $product->productUnits()->where('code', 'CARTON-01')->firstOrFail();
        $this->assertTrue($carton->is_default);
        $this->assertProductUnitActivity('create', $carton, $user);
    }

    public function test_deactivating_the_default_product_unit_switches_the_default_back_to_the_base(): void
    {
        $user = $this->categoryEditor();
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $this->category('Jus', $this->category('Boissons')), $bottle, 'JUS-01');
        $carton = $this->cartonForProduct($product, 'CARTON-01', ['is_default' => true]);

        $this->actingAs($user)->putJson('/api/admin/categories/products/units', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $carton->encrypted_id,
            'unit_encrypted_id' => $bottle->encrypted_id,
            'code' => 'CARTON-01',
            'name' => 'Carton de 12',
            'conversion_factor' => '12',
            'is_active' => false,
            'is_default' => false,
            'sort_order' => 5,
        ])->assertOk();

        $this->assertTrue($product->baseProductUnit->is_default);
        $this->assertDatabaseHas('product_units', ['id' => $carton->id, 'is_active' => false, 'is_default' => false]);
        $this->assertProductUnitActivity('update', $carton, $user);
    }

    public function test_deleting_a_product_unit_soft_deletes_it_and_records_the_action_once(): void
    {
        $user = $this->categoryEditor();
        $user->givePermissionTo(Permission::findOrCreate('categories.delete', 'web'));
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $this->category('Jus', $this->category('Boissons')), $bottle, 'JUS-01');
        $carton = $this->cartonForProduct($product, 'CARTON-01', ['is_default' => true]);

        $this->actingAs($user)->deleteJson('/api/admin/categories/products/units', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $carton->encrypted_id,
        ])->assertOk();

        $this->assertSoftDeleted($carton);
        $this->assertTrue($product->baseProductUnit->is_default);
        $this->assertProductUnitActivity('delete', $carton, $user);
    }

    public function test_product_unit_deletion_is_scoped_to_the_product_and_protects_the_base(): void
    {
        $user = $this->categoryEditor();
        $user->givePermissionTo(Permission::findOrCreate('categories.delete', 'web'));
        $category = $this->category('Jus', $this->category('Boissons'));
        $bottle = Unit::query()->create(['code' => 'BT', 'name' => 'Bouteille', 'symbol' => 'bt']);
        $product = $this->productForUnits($user, $category, $bottle, 'JUS-01');
        $otherProduct = $this->productForUnits($user, $category, $bottle, 'JUS-02');
        $base = $product->productUnits()->create(['unit_id' => $bottle->id, 'code' => 'BASE-JUS', 'name' => 'Bouteille', 'is_base' => true]);
        $otherCarton = $this->cartonForProduct($otherProduct, 'CARTON-01');
        $this->actingAs($user);

        $this->deleteJson('/api/admin/categories/products/units', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $otherCarton->encrypted_id,
        ])->assertNotFound();
        $this->deleteJson('/api/admin/categories/products/units', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $base->encrypted_id,
        ])->assertUnprocessable()->assertJsonValidationErrors('product_unit_encrypted_id');

        $this->assertNotSoftDeleted($base);
        $this->assertNotSoftDeleted($otherCarton);
    }

    private function productForUnits(User $user, Category $category, Unit $baseUnit, string $code): Product
    {
        return Product::query()->create([
            'category_id' => $category->id,
            'base_unit_id' => $baseUnit->id,
            'code' => $code,
            'name' => 'Jus de mangue',
            'slug' => strtolower($code),
            'created_by' => $user->id,
        ]);
    }

    /** @param array{conversion_factor?: string, is_default?: bool} $attributes */
    private function cartonForProduct(Product $product, string $code, array $attributes = []): ProductUnit
    {
        return $product->productUnits()->create($attributes + [
            'unit_id' => $product->base_unit_id,
            'code' => $code,
            'name' => 'Carton',
            'conversion_factor' => '12',
        ]);
    }

    private function assertProductUnitActivity(string $action, ProductUnit $productUnit, User $user): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'product_units.'.$action,
            'entity_type' => ProductUnit::class,
            'entity_id' => $productUnit->id,
            'user_id' => $user->id,
        ])->count());
    }

    private function categoryEditor(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permission::findOrCreate('categories.view', 'web'),
            Permission::findOrCreate('categories.update', 'web'),
        ]);

        return $user;
    }

    private function category(string $name, ?Category $parent = null): Category
    {
        return Category::query()->create([
            'parent_id' => $parent?->id,
            'code' => $name,
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
        ]);
    }
}
