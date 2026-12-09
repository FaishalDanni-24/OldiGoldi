<?php

namespace Tests\Feature;

use App\Models\Products\Category;
use App\Models\Products\Product;
use App\Models\Users\Role;
use App\Models\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $overrides */
    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->category_id,
            'sku' => 'OG-ADMIN-001',
            'product_name' => 'Laptop Admin',
            'brand' => 'Oldi',
            'model' => 'Laptop-1',
            'product_description' => 'Deskripsi produk.',
            'condition_grade' => 'good',
            'condition_notes' => 'Kondisi baik.',
            'price' => 100000,
            'stock' => 5,
            'product_status' => 'active',
        ], $overrides);
    }

    private function user(bool $admin = true): User
    {
        Role::factory()->create(['role_id' => $admin ? 1 : 2, 'role_name' => $admin ? 'admin' : 'customer']);

        return User::factory()->create(['role_id' => $admin ? 1 : 2, 'account_status' => 'active']);
    }

    public function test_product_mutations_require_admin(): void
    {
        $payload = $this->productPayload();

        $this->postJson('/api/v1/products', $payload)->assertStatus(401);

        $customer = $this->user(false);
        $this->actingAs($customer, 'sanctum')->postJson('/api/v1/products', $payload)->assertStatus(403);

        $product = Product::factory()->create();
        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/products/'.$product->product_id, ['product_name' => 'Nope'])->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->deleteJson('/api/v1/products/'.$product->product_id)->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/products/'.$product->product_id.'/toggle-status')->assertStatus(403);
    }

    public function test_admin_can_create_update_delete_and_toggle_products(): void
    {
        $admin = $this->user();
        $payload = $this->productPayload();

        $create = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products', $payload);
        $create->assertStatus(201)->assertJsonPath('data.product_name', 'Laptop Admin');
        $productId = $create->json('data.product_id');

        $this->assertDatabaseHas('products', [
            'product_id' => $productId,
            'sku' => 'OG-ADMIN-001',
            'stock' => 5,
            'product_status' => 'active',
        ]);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/products/'.$productId, [
            'product_name' => 'Laptop Admin Updated',
            'price' => 150000,
            'stock' => 8,
            'product_status' => 'inactive',
        ])->assertStatus(200)->assertJsonPath('data.product_name', 'Laptop Admin Updated');

        $this->assertDatabaseHas('products', [
            'product_id' => $productId,
            'product_name' => 'Laptop Admin Updated',
            'stock' => 8,
            'product_status' => 'inactive',
        ]);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/products/'.$productId.'/toggle-status')
            ->assertStatus(200)->assertJsonPath('data.product_status', 'active');

        $this->actingAs($admin, 'sanctum')->deleteJson('/api/v1/products/'.$productId)->assertStatus(200);
        $this->assertSoftDeleted('products', ['product_id' => $productId]);
    }

    public function test_product_validation_rejects_missing_invalid_and_negative_fields(): void
    {
        $admin = $this->user();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products', []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['category_id', 'sku', 'product_name', 'condition_grade', 'price']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/v1/products', $this->productPayload([
            'condition_grade' => 'not-a-condition',
            'category_id' => 999999,
            'price' => -1,
            'stock' => -1,
        ]))->assertStatus(422)->assertJsonValidationErrors(['condition_grade', 'category_id', 'price', 'stock']);
    }

    public function test_real_create_and_edit_admin_product_forms_render(): void
    {
        $admin = $this->user();

        $create = $this->actingAs($admin, 'web')->get(route('admin.products.create'));
        $create->assertStatus(200);
        $create->assertSee('id="admin-product-form"', false);
        $create->assertSee('name="product_name"', false);
        $create->assertSee('name="sku"', false);
        $create->assertSee('name="category_id"', false);
        $create->assertSee('name="condition_grade"', false);
        $create->assertSee('name="price"', false);
        $create->assertSee('name="stock"', false);
        $create->assertSee('name="product_status"', false);
        $create->assertSee('value="like_new"', false);
        $create->assertSee('value="good"', false);
        $create->assertSee('value="fair"', false);
        $create->assertSee('value="for_parts"', false);
        $create->assertDontSee('Pilih perlindungan');
        $create->assertDontSee('name="old"', false);

        $product = Product::factory()->create();
        $edit = $this->actingAs($admin, 'web')->get(route('admin.products.edit', $product));
        $edit->assertStatus(200);
        $edit->assertSee('Edit barang');
    }

    public function test_product_list_columns_filters_pagination_and_actions_render(): void
    {
        $admin = $this->user();
        Product::factory()->create(['product_name' => 'Real Product']);

        $response = $this->actingAs($admin, 'web')->get(route('admin.products'));
        $response->assertStatus(200);
        $response->assertSee('Barang');
        $response->assertSee('Kategori');
        $response->assertSee('Kondisi');
        $response->assertSee('Harga');
        $response->assertSee('Stok');
        $response->assertSee('Status');
        $response->assertSee('Aksi');
        $response->assertSee('id="admin-product-search"', false);
        $response->assertSee('id="admin-product-category"', false);
        $response->assertSee('id="admin-product-condition"', false);
        $response->assertSee('id="admin-product-status"', false);
        $response->assertSee('id="admin-product-sort"', false);
        $response->assertSee('id="admin-product-in-stock"', false);
        $response->assertSee('id="admin-product-pagination"', false);
        $response->assertSee('.toggle-product-status', false);
        $response->assertSee('.delete-product', false);
        $response->assertSee('product.product_name', false);
    }
}
