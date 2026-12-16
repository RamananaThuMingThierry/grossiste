<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductBarcodeManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products/barcodes';

    public function test_a_primary_barcode_keeps_its_leading_zeros_and_replaces_only_the_primary_in_its_scope(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $generalBarcode = $product->barcodes()->create(['barcode' => 'GENERAL', 'is_primary' => true]);
        $oldPrimary = $product->barcodes()->create([
            'barcode' => 'OLD-CARTON', 'product_unit_id' => $unit->id, 'is_primary' => true,
        ]);

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $unit->encrypted_id,
            'barcode' => '0012345678905',
            'type' => 'EAN-13',
            'is_active' => true,
            'is_primary' => true,
        ])->assertCreated();

        $barcode = $product->barcodes()->where('barcode', '0012345678905')->sole();
        $this->assertSame($unit->id, $barcode->product_unit_id);
        $this->assertSame('EAN-13', $barcode->type);
        $this->assertTrue($barcode->is_primary);
        $this->assertFalse($oldPrimary->refresh()->is_primary);
        $this->assertTrue($generalBarcode->refresh()->is_primary);
        $this->assertBarcodeActivity('create', $barcode, $actor);
        $this->assertBarcodeActivity('update', $oldPrimary, $actor);
    }

    public function test_the_barcodes_tab_lists_only_the_selected_products_codes_for_the_requested_archive_view(): void
    {
        $actor = $this->catalogueEditor('categories.restore');
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $unit = $this->carton($product);
        $unitWithoutImage = $product->productUnits()->create([
            'unit_id' => $product->base_unit_id, 'code' => 'LOT-JUS-01', 'name' => 'Lot', 'conversion_factor' => '6',
        ]);
        $product->update(['image' => 'products/couverture.jpg']);
        $product->images()->create(['path' => 'products/carton-cote.jpg', 'product_unit_id' => $unit->id]);
        $product->images()->create([
            'path' => 'products/carton.jpg', 'product_unit_id' => $unit->id,
            'is_primary' => true, 'alt_text' => 'Carton de bouteilles',
        ]);
        $current = $product->barcodes()->create(['barcode' => 'CURRENT', 'product_unit_id' => $unit->id, 'is_active' => false]);
        $addedAt = CarbonImmutable::parse('2026-12-15 10:15:00', config('app.timezone'));
        $current->forceFill(['created_at' => $addedAt])->save();
        $product->barcodes()->create(['barcode' => 'GENERAL']);
        $product->barcodes()->create(['barcode' => 'ARCHIVED', 'product_unit_id' => $unitWithoutImage->id])->delete();
        $otherProduct->barcodes()->create(['barcode' => 'OTHER']);
        $url = '/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => 'barcodes',
        ]);

        $this->actingAs($actor)->getJson($url)->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.barcode', 'CURRENT')
            ->assertJsonPath('entries.0.is_active', false)
            ->assertJsonPath('entries.0.created_at', $addedAt->format(DATE_ATOM))
            ->assertJsonPath('entries.0.product_unit.name', 'Carton')
            ->assertJsonPath('entries.0.image', [
                'url' => Storage::disk('public')->url('products/carton.jpg'),
                'alt_text' => 'Carton de bouteilles',
            ])
            ->assertJsonPath('entries.1.barcode', 'GENERAL')
            ->assertJsonPath('entries.1.image.url', Storage::disk('public')->url('products/couverture.jpg'))
            ->assertJsonCount(2, 'barcode_unit_options');
        $this->getJson($url.'&archived=1')->assertOk()
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.barcode', 'ARCHIVED')
            ->assertJsonPath('entries.0.image', null)
            ->assertJsonPath('abilities.restore', true)
            ->assertJsonPath('abilities.delete', false);
    }

    public function test_editing_a_barcode_preserves_its_code_and_records_the_update_once(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $barcode = $product->barcodes()->create(['barcode' => '00123', 'type' => 'Interne', 'is_primary' => true]);

        $this->actingAs($actor)->putJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_barcode_encrypted_id' => $barcode->encrypted_id,
            'barcode' => '00123',
            'type' => 'Code 128',
            'is_active' => false,
            'is_primary' => false,
        ])->assertOk();

        $this->assertDatabaseHas('product_barcodes', [
            'id' => $barcode->id, 'barcode' => '00123', 'type' => 'Code 128', 'is_active' => false, 'is_primary' => false,
        ]);
        $this->assertBarcodeActivity('update', $barcode, $actor);
    }

    public function test_an_archived_barcode_cannot_be_reused_by_another_product(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $otherProduct->barcodes()->create(['barcode' => '00042'])->delete();

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'barcode' => '00042',
            'is_active' => true,
            'is_primary' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('barcode');

        $this->assertDatabaseMissing('product_barcodes', ['product_id' => $product->id]);
    }

    public function test_a_barcode_cannot_be_attached_to_another_products_unit(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($this->product($actor, 'JUS-02'));

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $unit->encrypted_id,
            'barcode' => 'MANGUE-01',
            'is_active' => true,
            'is_primary' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('product_unit_encrypted_id');

        $this->assertDatabaseCount('product_barcodes', 0);
    }

    public function test_archiving_a_barcode_soft_deletes_it_and_records_the_action_once(): void
    {
        $actor = $this->catalogueEditor('categories.delete');
        $product = $this->product($actor, 'JUS-01');
        $barcode = $product->barcodes()->create(['barcode' => '01234']);

        $this->actingAs($actor)->deleteJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_barcode_encrypted_id' => $barcode->encrypted_id,
        ])->assertOk();

        $this->assertSoftDeleted($barcode);
        $this->assertBarcodeActivity('delete', $barcode, $actor);
    }

    public function test_restoring_an_archived_primary_keeps_the_current_primary_and_records_only_one_action(): void
    {
        $actor = $this->catalogueEditor('categories.restore');
        $product = $this->product($actor, 'JUS-01');
        $archived = $product->barcodes()->create(['barcode' => 'OLD', 'is_primary' => true, 'is_active' => true]);
        $archived->delete();
        $current = $product->barcodes()->create(['barcode' => 'CURRENT', 'is_primary' => true, 'is_active' => true]);

        $this->actingAs($actor)->postJson(self::Endpoint.'/restore', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_barcode_encrypted_id' => $archived->encrypted_id,
        ])->assertOk();

        $this->assertNotSoftDeleted($archived);
        $this->assertFalse($archived->refresh()->is_primary);
        $this->assertTrue($current->refresh()->is_primary);
        $this->assertBarcodeActivity('restore', $archived, $actor);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'product_barcodes.update', 'entity_type' => ProductBarcode::class, 'entity_id' => $archived->id,
        ]);
    }

    public function test_a_barcode_from_another_product_cannot_be_archived(): void
    {
        $actor = $this->catalogueEditor('categories.delete');
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $barcode = $otherProduct->barcodes()->create(['barcode' => 'OTHER']);

        $this->actingAs($actor)->deleteJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_barcode_encrypted_id' => $barcode->encrypted_id,
        ])->assertNotFound();

        $this->assertNotSoftDeleted($barcode);
    }

    public function test_restoring_a_barcode_requires_restore_permission(): void
    {
        $actor = $this->catalogueEditor('categories.delete');
        $product = $this->product($actor, 'JUS-01');
        $barcode = $product->barcodes()->create(['barcode' => 'ARCHIVED']);
        $barcode->delete();

        $this->actingAs($actor)->postJson(self::Endpoint.'/restore', [
            'product_encrypted_id' => $product->encrypted_id,
            'product_barcode_encrypted_id' => $barcode->encrypted_id,
        ])->assertForbidden();

        $this->assertSoftDeleted($barcode);
    }

    private function catalogueEditor(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(array_map(
            fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'),
            ['categories.view', 'categories.update', ...$permissions],
        ));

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

    private function assertBarcodeActivity(string $action, ProductBarcode $barcode, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'product_barcodes.'.$action,
            'entity_type' => ProductBarcode::class,
            'entity_id' => $barcode->id,
            'user_id' => $actor->id,
        ])->count());
    }
}
