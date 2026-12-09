<?php

namespace Tests\Feature;

use App\Models\Products\Category;
use App\Models\Products\Product;
use App\Models\Products\ProductImage;
use App\Models\Users\Role;
use App\Models\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductImagesAndCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::factory()->create(['role_id' => 1, 'role_name' => 'admin']);

        return User::factory()->create(['role_id' => 1, 'account_status' => 'active']);
    }

    public function test_external_product_images_can_be_listed_added_edited_reordered_primary_and_deleted(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $existing = ProductImage::factory()->create([
            'product_id' => $product->product_id,
            'image_url' => 'https://example.test/existing.jpg',
            'is_primary' => false,
            'sort_order' => 0,
        ]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/products/'.$product->product_id.'/images')
            ->assertStatus(200)
            ->assertJsonPath('data.0.image_url', 'https://example.test/existing.jpg');

        $createdRes = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products/'.$product->product_id.'/images', [
            'image_url' => 'https://example.test/new.jpg',
            'is_primary' => true,
            'sort_order' => 3,
        ])->assertStatus(201);

        $imageId = $createdRes->json('data.image_id');
        $this->assertDatabaseHas('product_images', [
            'image_id' => $imageId,
            'product_id' => $product->product_id,
            'image_url' => 'https://example.test/new.jpg',
            'is_primary' => true,
            'sort_order' => 3,
        ]);
        $this->assertFalse($existing->fresh()->is_primary);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/product-images/'.$imageId, [
            'image_url' => 'https://example.test/edited.jpg',
            'sort_order' => 1,
            'is_primary' => true,
        ])->assertStatus(200)->assertJsonPath('data.image_url', 'https://example.test/edited.jpg');

        $this->assertDatabaseHas('product_images', [
            'image_id' => $imageId,
            'image_url' => 'https://example.test/edited.jpg',
            'sort_order' => 1,
            'is_primary' => true,
        ]);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/product-images/'.$existing->image_id, ['is_primary' => true])
            ->assertStatus(200);
        $this->assertTrue($existing->fresh()->is_primary);
        $this->assertFalse(ProductImage::find($imageId)->is_primary);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/v1/product-images/'.$imageId)->assertStatus(200);
        $this->assertDatabaseMissing('product_images', ['image_id' => $imageId]);
    }

    public function test_product_can_have_no_primary_image_and_first_available_image_is_rendered_by_frontend(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create(['product_name' => 'No Primary Product']);
        ProductImage::factory()->create(['product_id' => $product->product_id, 'is_primary' => false, 'image_url' => 'https://example.test/fallback.jpg']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/v1/products?search='.urlencode($product->product_name));
        $response->assertStatus(200);
        $products = $response->json('data.data') ?? $response->json('data');
        $matching = collect($products)->firstWhere('product_name', 'No Primary Product');
        $this->assertNotNull($matching);
        $this->assertNull($matching['primary_image']);
        $this->assertSame('https://example.test/fallback.jpg', $matching['images'][0]['image_url'] ?? null);

        // The rendered shared customer templates select primary → first available → placeholder.
        $this->get(route('explore'))->assertStatus(200)->assertSee('images[0]', false);
        $this->get(route('home'))->assertStatus(200);
    }

    public function test_product_image_validation_and_admin_authorization(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create(['user_id' => $admin->user_id]);

        $this->postJson('/api/v1/products/'.$product->product_id.'/images', ['image_url' => 'x'])->assertStatus(401);

        $customerRole = Role::find(2);
        if (! $customerRole) {
            $customerRole = Role::factory()->create(['role_name' => 'customer']);
        }
        $customer = User::factory()->create(['role_id' => $customerRole->role_id, 'account_status' => 'active']);
        $this->actingAs($customer, 'sanctum')->postJson('/api/v1/products/'.$product->product_id.'/images', ['image_url' => 'https://example.test/a.jpg'])->assertStatus(403);

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products/'.$product->product_id.'/images', [])->assertStatus(422)->assertJsonValidationErrors(['image_url']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products/'.$product->product_id.'/images', [
            'image_url' => 'x',
            'is_primary' => 'nope',
            'sort_order' => -1,
        ])->assertStatus(422)->assertJsonValidationErrors(['is_primary', 'sort_order']);

        $image = ProductImage::factory()->create(['product_id' => $product->product_id]);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/product-images/'.$image->image_id, ['image_url' => 123])->assertStatus(422);
    }

    public function test_categories_can_be_created_updated_listed_and_deleted_when_unused(): void
    {
        $admin = $this->admin();

        $create = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/categories', [
            'category_name' => 'Kamera Bekas',
            'slug' => 'kamera-bekas',
            'description' => 'Kamera kondisi baik.',
            'is_active' => true,
        ])->assertStatus(201);
        $categoryId = $create->json('data.category_id');

        $this->assertDatabaseHas('categories', [
            'category_id' => $categoryId,
            'category_name' => 'Kamera Bekas',
            'slug' => 'kamera-bekas',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/categories')->assertStatus(200)->assertJsonFragment(['category_name' => 'Kamera Bekas']);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/categories/'.$categoryId, [
            'category_name' => 'Kamera',
            'slug' => 'kamera',
            'description' => 'Update',
            'is_active' => false,
        ])->assertStatus(200)->assertJsonPath('data.category_name', 'Kamera');

        $this->assertDatabaseHas('categories', ['category_id' => $categoryId, 'category_name' => 'Kamera', 'slug' => 'kamera', 'is_active' => false]);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/v1/categories/'.$categoryId)->assertStatus(200);
        $this->assertSoftDeleted('categories', ['category_id' => $categoryId]);
    }

    public function test_category_validation_and_referenced_category_cannot_be_deleted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/categories', [])->assertStatus(422)->assertJsonValidationErrors(['category_name']);
        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/categories', ['category_name' => 'X', 'is_active' => 'nope'])->assertStatus(422);

        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->category_id]);

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/v1/categories/'.$category->category_id)
            ->assertStatus(422)->assertJsonPath('message', 'Category cannot be deleted while products reference it.');
        $this->assertDatabaseHas('categories', ['category_id' => $category->category_id, 'deleted_at' => null]);
    }

    public function test_category_and_product_image_forms_render_and_no_file_upload_is_used(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->create();

        $productForm = $this->actingAs($admin, 'web')->get(route('admin.products.edit', $product));
        $productForm->assertStatus(200);
        $productForm->assertSee('id="admin-product-images"', false);
        $productForm->assertSee('id="add-product-image-form"', false);
        $productForm->assertSee('name="image_url"', false);
        $productForm->assertSee('name="is_primary"', false);
        $productForm->assertSee('name="sort_order"', false);
        $productForm->assertSee('.image-edit-url', false);
        $productForm->assertSee('.image-edit-order', false);
        $productForm->assertSee('.set-primary-image', false);
        $productForm->assertSee('.delete-product-image', false);
        $productForm->assertDontSee('name="image"', false);

        $categoryPage = $this->actingAs($admin, 'web')->get(route('admin.categories'));
        $categoryPage->assertStatus(200);
        $categoryPage->assertSee('id="admin-category-form"', false);
        $categoryPage->assertSee('name="category_name"', false);
        $categoryPage->assertSee('name="slug"', false);
        $categoryPage->assertSee('name="description"', false);
        $categoryPage->assertSee('name="is_active"', false);
        $categoryPage->assertSee('.edit-category', false);
        $categoryPage->assertSee('.delete-category', false);
        $categoryPage->assertSee('.toggle-category-status', false);
    }
}
