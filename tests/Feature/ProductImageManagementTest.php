<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProductImageManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string ImagesEndpoint = '/api/admin/categories/products/images';

    public function test_upload_stores_the_file_and_links_it_to_a_product_unit(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $upload = $this->pngUpload('carton.png');

        $this->actingAs($actor)->post(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $unit->encrypted_id,
            'image' => $upload,
            'alt_text' => 'Carton de bouteilles',
            'is_primary' => '1',
            'is_active' => '1',
            'sort_order' => '3',
        ], ['Accept' => 'application/json'])->assertCreated();

        $image = $product->images()->sole();
        $this->assertSame('carton.png', $image->original_name);
        $this->assertSame('image/png', $image->mime_type);
        $this->assertSame($unit->id, $image->product_unit_id);
        $this->assertSame('Carton de bouteilles', $image->alt_text);
        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->path);
        $this->assertImageActivity('create', $image, $actor);
    }

    public function test_images_tab_lists_the_selected_products_images_in_order_and_uses_the_product_cover(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $product->update(['image' => 'products/ancienne.jpg']);
        $otherProduct = $this->product($actor, 'JUS-02');
        $unit = $this->carton($product);
        $cover = $product->images()->create([
            'disk' => 'public', 'path' => 'products/gallery/couverture.jpg', 'sort_order' => 2, 'is_primary' => true,
        ]);
        $product->images()->create([
            'disk' => 'public', 'path' => 'products/gallery/carton.jpg', 'sort_order' => 1, 'is_primary' => true,
            'product_unit_id' => $unit->id, 'original_name' => 'carton.jpg',
        ]);
        $otherProduct->images()->create(['path' => 'products/gallery/autre.jpg']);

        $this->actingAs($actor)->getJson('/api/admin/categories/products/manage?'.http_build_query([
            'product_encrypted_id' => $product->encrypted_id,
            'tab' => 'images',
        ]))->assertOk()
            ->assertJsonCount(2, 'entries')
            ->assertJsonPath('entries.0.original_name', 'carton.jpg')
            ->assertJsonPath('entries.0.product_unit.code', $unit->code)
            ->assertJsonPath('product.image_url', Storage::disk('public')->url($cover->path))
            ->assertJsonPath('product.fallback_image_url', Storage::disk('public')->url('products/ancienne.jpg'))
            ->assertJsonCount(1, 'image_unit_options')
            ->assertJsonPath('image_unit_options.0.name', 'Carton');
    }

    public function test_replacing_a_cover_updates_the_image_and_only_clears_the_previous_primary_in_its_scope(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $unit = $this->carton($product);
        $cover = $product->images()->create(['disk' => 'public', 'path' => 'products/gallery/couverture.jpg', 'is_primary' => true]);
        $carton = $product->images()->create([
            'disk' => 'public', 'path' => 'products/gallery/carton.jpg', 'product_unit_id' => $unit->id, 'is_primary' => true,
        ]);
        $oldPath = 'products/gallery/photo.jpg';
        $image = $product->images()->create(['disk' => 'public', 'path' => $oldPath]);
        Storage::disk('public')->put($oldPath, 'image précédente');

        $this->actingAs($actor)->post(self::ImagesEndpoint, [
            '_method' => 'PUT',
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $image->encrypted_id,
            'image' => $this->pngUpload('nouvelle.png'),
            'alt_text' => 'Nouvelle vue de face',
            'is_primary' => '1',
            'is_active' => '1',
            'sort_order' => '3',
        ], ['Accept' => 'application/json'])->assertOk();

        $image->refresh();
        $this->assertSame('nouvelle.png', $image->original_name);
        $this->assertSame('Nouvelle vue de face', $image->alt_text);
        $this->assertTrue($image->is_primary);
        $this->assertFalse($cover->refresh()->is_primary);
        $this->assertTrue($carton->refresh()->is_primary);
        Storage::disk('public')->assertExists($image->path);
        Storage::disk('public')->assertMissing($oldPath);
        $this->assertImageActivity('update', $image, $actor);
        $this->assertImageActivity('update', $cover, $actor);
    }

    public function test_editing_image_metadata_keeps_the_existing_file(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $path = 'products/gallery/photo.jpg';
        $image = $product->images()->create(['disk' => 'public', 'path' => $path, 'is_primary' => true, 'is_active' => true]);
        Storage::disk('public')->put($path, 'image');

        $this->actingAs($actor)->putJson(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $image->encrypted_id,
            'alt_text' => 'Vue du produit',
            'is_primary' => false,
            'is_active' => false,
            'sort_order' => 4,
        ])->assertOk();

        $this->assertDatabaseHas('product_images', [
            'id' => $image->id,
            'path' => $path,
            'alt_text' => 'Vue du produit',
            'is_active' => false,
            'is_primary' => false,
            'sort_order' => 4,
        ]);
        Storage::disk('public')->assertExists($path);
        $this->assertImageActivity('update', $image, $actor);
    }

    public function test_deleting_an_image_removes_its_uploaded_file_and_records_the_action_once(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor(canDelete: true);
        $product = $this->product($actor, 'JUS-01');
        $image = $product->images()->create(['disk' => 'public', 'path' => 'products/gallery/photo.jpg']);
        Storage::disk('public')->put($image->path, 'image');

        $this->actingAs($actor)->deleteJson(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $image->encrypted_id,
        ])->assertOk();

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
        $this->assertImageActivity('delete', $image, $actor);
    }

    public function test_deleting_an_image_preserves_its_file_if_the_product_still_uses_it_as_a_fallback(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor(canDelete: true);
        $product = $this->product($actor, 'JUS-01');
        $path = 'products/gallery/photo.jpg';
        $product->update(['image' => $path]);
        $image = $product->images()->create(['disk' => 'public', 'path' => $path]);
        Storage::disk('public')->put($path, 'image');

        $this->actingAs($actor)->deleteJson(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $image->encrypted_id,
        ])->assertOk();

        $this->assertModelMissing($image);
        Storage::disk('public')->assertExists($path);
    }

    public function test_attachments_reject_units_from_another_product_and_discard_the_upload(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $otherUnit = $this->carton($this->product($actor, 'JUS-02'));

        $this->actingAs($actor)->post(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_unit_encrypted_id' => $otherUnit->encrypted_id,
            'image' => $this->pngUpload('photo.png'),
            'is_primary' => '0',
            'is_active' => '1',
            'sort_order' => '0',
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product_unit_encrypted_id');

        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('public')->assertDirectoryEmpty('products/gallery');
    }

    public function test_non_image_files_are_refused_before_the_upload_is_stored(): void
    {
        Storage::fake('public');
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');

        $this->actingAs($actor)->post(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'image' => UploadedFile::fake()->create('document.pdf', 20, 'application/pdf'),
            'is_primary' => '0',
            'is_active' => '1',
            'sort_order' => '0',
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('product_images', 0);
        Storage::disk('public')->assertDirectoryEmpty('products/gallery');
    }

    public function test_deletion_is_scoped_to_the_product(): void
    {
        $actor = $this->catalogueEditor(canDelete: true);
        $product = $this->product($actor, 'JUS-01');
        $otherProduct = $this->product($actor, 'JUS-02');
        $otherImage = $otherProduct->images()->create(['path' => 'products/gallery/autre.jpg']);

        $this->actingAs($actor)->deleteJson(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $otherImage->encrypted_id,
        ])->assertNotFound();

        $this->assertModelExists($otherImage);
    }

    public function test_editors_without_delete_permission_cannot_remove_images(): void
    {
        $actor = $this->catalogueEditor();
        $product = $this->product($actor, 'JUS-01');
        $image = $product->images()->create(['path' => 'products/gallery/photo.jpg']);

        $this->actingAs($actor)->deleteJson(self::ImagesEndpoint, [
            'product_encrypted_id' => $product->encrypted_id,
            'product_image_encrypted_id' => $image->encrypted_id,
        ])->assertForbidden();

        $this->assertModelExists($image);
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

    private function carton(Product $product): ProductUnit
    {
        return $product->productUnits()->create([
            'unit_id' => $product->base_unit_id,
            'code' => 'CARTON-'.$product->code,
            'name' => 'Carton',
            'conversion_factor' => '12',
        ]);
    }

    private function pngUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lHsAAAAASUVORK5CYII='),
        );
    }

    private function assertImageActivity(string $action, ProductImage $image, User $actor): void
    {
        $this->assertSame(1, DB::table('audit_logs')->where([
            'action' => 'product_images.'.$action,
            'entity_type' => ProductImage::class,
            'entity_id' => $image->id,
            'user_id' => $actor->id,
        ])->count());
    }
}
