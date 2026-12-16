<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Packaging;
use App\Models\PackagingType;
use App\Models\Product;
use App\Models\ProductPackaging;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductPackagingManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string Endpoint = '/api/admin/categories/products/packagings';

    public function test_the_packagings_tab_shows_only_the_products_associations_and_available_catalogue_options(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $linked = $this->packaging('CARTON', 'Carton');
        $linked->update([
            'image' => 'packagings/carton.png',
            'is_reusable' => true,
            'is_deposit_required' => true,
            'deposit_amount' => '1500.50',
        ]);
        $available = $this->packaging('CAISSE', 'Caisse');
        $unavailable = $this->packaging('BAC', 'Bac');
        $unavailable->delete();
        $product->productPackagings()->create([
            'packaging_id' => $linked->id,
            'quantity_per_packaging' => '12.25',
            'description' => 'Carton de transport',
            'is_primary' => true,
        ]);
        $product->productPackagings()->create(['packaging_id' => $unavailable->id]);
        $otherProduct->productPackagings()->create(['packaging_id' => $available->id]);

        $this->actingAs($actor)->getJson('/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => 'packagings',
        ]))->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.packaging.code', 'CARTON')
            ->assertJsonPath('entries.0.packaging.name', 'Carton')
            ->assertJsonPath('entries.0.packaging.image_url', Storage::disk('public')->url('packagings/carton.png'))
            ->assertJsonPath('entries.0.packaging.packaging_type_name', 'Transport')
            ->assertJsonPath('entries.0.packaging.is_deposit_required', true)
            ->assertJsonPath('entries.0.packaging.deposit_amount', '1500.50')
            ->assertJsonPath('entries.0.packaging.is_reusable', true)
            ->assertJsonPath('entries.0.quantity_per_packaging', '12.250000')
            ->assertJsonPath('entries.0.description', 'Carton de transport')
            ->assertJsonPath('entries.0.is_primary', true)
            ->assertJsonPath('entries.0.is_active', true)
            ->assertJsonPath('entries.1.packaging.code', 'BAC')
            ->assertJsonPath('entries.1.packaging.is_available', false)
            ->assertJsonPath('entries.1.quantity_per_packaging', null)
            ->assertJsonCount(1, 'packaging_options')
            ->assertJsonPath('packaging_options.0.code', 'CAISSE');
    }

    public function test_adding_a_primary_packaging_demotes_the_previous_primary_and_records_both_changes(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $carton = $this->packaging('CARTON', 'Carton');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $previousPrimary = $product->productPackagings()->create(['packaging_id' => $carton->id, 'is_primary' => true]);

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'quantity_per_packaging' => '6',
            'description' => 'Caisse réutilisable pour les bouteilles',
            'is_active' => true,
            'is_primary' => true,
        ])->assertCreated();

        $association = $product->productPackagings()->where('packaging_id', $crate->id)->sole();
        $this->assertTrue($association->is_primary);
        $this->assertTrue($association->is_active);
        $this->assertSame('6.000000', $association->quantity_per_packaging);
        $this->assertSame('Caisse réutilisable pour les bouteilles', $association->description);
        $this->assertFalse($previousPrimary->refresh()->is_primary);
        $this->assertAssociationActivity('create', $association, $actor);
        $this->assertAssociationActivity('update', $previousPrimary, $actor);
    }

    public function test_an_association_can_be_edited_after_its_catalogue_packaging_has_been_archived(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $association = $product->productPackagings()->create([
            'packaging_id' => $crate->id, 'quantity_per_packaging' => '24.500000', 'is_primary' => true,
        ]);
        $crate->delete();

        $this->actingAs($actor)->putJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_packaging_encrypted_id' => $association->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'description' => 'Ancien emballage',
            'is_active' => false,
            'is_primary' => false,
        ])->assertOk();

        $this->assertDatabaseHas('product_packagings', [
            'id' => $association->id,
            'packaging_id' => $crate->id,
            'description' => 'Ancien emballage',
            'is_active' => false,
            'is_primary' => false,
        ]);
        $this->assertSame('24.500000', $association->refresh()->quantity_per_packaging);
        $this->assertAssociationActivity('update', $association, $actor);
    }

    public function test_the_quantity_per_packaging_can_be_updated_with_decimal_precision(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $association = $product->productPackagings()->create(['packaging_id' => $crate->id]);

        $this->actingAs($actor)->putJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_packaging_encrypted_id' => $association->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'quantity_per_packaging' => '2.123456',
            'is_active' => true,
            'is_primary' => false,
        ])->assertOk();

        $this->assertSame('2.123456', $association->refresh()->quantity_per_packaging);
        $this->assertAssociationActivity('update', $association, $actor);
    }

    public function test_a_non_positive_quantity_per_packaging_is_rejected(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'quantity_per_packaging' => '0',
            'is_active' => true,
            'is_primary' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity_per_packaging');

        $this->assertDatabaseCount('product_packagings', 0);
    }

    public function test_the_same_packaging_cannot_be_associated_twice_to_the_same_product(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $product->productPackagings()->create(['packaging_id' => $crate->id]);

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'is_active' => true,
            'is_primary' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('packaging_encrypted_id');

        $this->assertDatabaseCount('product_packagings', 1);
    }

    public function test_an_inactive_packaging_cannot_be_newly_associated(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $crate->update(['is_active' => false]);

        $this->actingAs($actor)->postJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'packaging_encrypted_id' => $crate->encrypted_id,
            'is_active' => true,
            'is_primary' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('packaging_encrypted_id');

        $this->assertDatabaseCount('product_packagings', 0);
    }

    public function test_removing_an_association_preserves_the_catalogue_packaging_and_other_products_associations(): void
    {
        $actor = $this->catalogueEditor(canDelete: true);
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $association = $product->productPackagings()->create(['packaging_id' => $crate->id]);
        $otherAssociation = $otherProduct->productPackagings()->create(['packaging_id' => $crate->id]);

        $this->actingAs($actor)->deleteJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_packaging_encrypted_id' => $association->encrypted_id,
        ])->assertOk();

        $this->assertModelMissing($association);
        $this->assertModelExists($otherAssociation);
        $this->assertNotSoftDeleted($crate);
        $this->assertAssociationActivity('delete', $association, $actor);
    }

    public function test_an_association_cannot_be_removed_from_another_product(): void
    {
        $actor = $this->catalogueEditor(canDelete: true);
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $association = $otherProduct->productPackagings()->create(['packaging_id' => $crate->id]);

        $this->actingAs($actor)->deleteJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_packaging_encrypted_id' => $association->encrypted_id,
        ])->assertNotFound();

        $this->assertModelExists($association);
    }

    public function test_removing_an_association_requires_delete_permission(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $crate = $this->packaging('CAISSE', 'Caisse');
        $association = $product->productPackagings()->create(['packaging_id' => $crate->id]);

        $this->actingAs($actor)->deleteJson(self::Endpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_packaging_encrypted_id' => $association->encrypted_id,
        ])->assertForbidden();

        $this->assertModelExists($association);
    }

    private function catalogueEditor(bool $canDelete = false): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo([
            Permission::findOrCreate('categories.view', 'web'),
            Permission::findOrCreate('categories.update', 'web'),
        ]);
        if ($canDelete) {
            $user->givePermissionTo(Permission::findOrCreate('categories.delete', 'web'));
        }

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

    private function packaging(string $code, string $name): Packaging
    {
        $type = PackagingType::query()->firstOrCreate(['code' => 'TRANSPORT'], ['name' => 'Transport']);

        return Packaging::query()->create(['packaging_type_id' => $type->id, 'code' => $code, 'name' => $name]);
    }

    private function assertAssociationActivity(string $action, ProductPackaging $association, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'product_packagings.'.$action,
            'entity_type' => ProductPackaging::class,
            'entity_id' => $association->id,
            'user_id' => $actor->id,
        ])->count());
    }
}
