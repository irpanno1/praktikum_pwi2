<?php

namespace Tests\Feature;

use App\Models\CategoryProduct;
use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiCrudTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('products');
        Schema::dropIfExists('category_product');

        Schema::create('category_product', function (Blueprint $table): void {
            $table->increments('id_category');
            $table->string('category_name');
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->increments('id_product');
            $table->string('name_product');
            $table->integer('stock_product');
            $table->integer('price_product');
            $table->text('desc_product');
            $table->unsignedInteger('id_category');
            $table->timestamps();
        });
    }

    public function test_products_crud_and_resource_transformation(): void
    {
        $category = CategoryProduct::create([
            'category_name' => 'Makanan US',
            'description' => 'Makanan khas Amerika',
        ]);

        // POST valid -> 201
        $createRes = $this->postJson('/api/products', [
            'name_product' => 'Spicy Chicken',
            'stock_product' => 25,
            'price_product' => 38000,
            'desc_product' => 'Ayam krispi saus pedas',
            'id_category' => $category->id_category,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_produk', 'Spicy Chicken')
            ->assertJsonPath('data.status_stok', 'Tersedia')
            ->assertJsonPath('data.harga_rupiah', 'Rp 38.000')
            ->assertJsonPath('data.kategori.nama', 'Makanan US');

        $productId = $createRes->json('data.id');

        // POST invalid -> 422
        $this->postJson('/api/products', [
            'name_product' => 'AB',
            'stock_product' => -5,
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['name_product', 'stock_product', 'price_product', 'desc_product', 'id_category']]);

        // GET index -> 200
        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonPath('total_data', 1)
            ->assertJsonPath('data.0.harga_rupiah', 'Rp 38.000');

        // GET show -> 200 & 404
        $this->getJson("/api/products/{$productId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $productId);

        $this->getJson('/api/products/9999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        // PUT update partial -> 200
        $this->putJson("/api/products/{$productId}", [
            'stock_product' => 0,
            'price_product' => 42000,
        ])->assertStatus(200)
            ->assertJsonPath('data.stok', 0)
            ->assertJsonPath('data.status_stok', 'Habis')
            ->assertJsonPath('data.harga_rupiah', 'Rp 42.000');

        // DELETE -> 200 then 404
        $this->deleteJson("/api/products/{$productId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->deleteJson("/api/products/{$productId}")
            ->assertStatus(404);
    }

    public function test_categories_crud_and_foreign_key_protection(): void
    {
        $cat = CategoryProduct::create([
            'category_name' => 'Makanan US',
            'description' => 'Makanan khas Amerika',
        ]);

        Product::create([
            'name_product' => 'Burger',
            'stock_product' => 10,
            'price_product' => 25000,
            'desc_product' => 'Burger daging',
            'id_category' => $cat->id_category,
        ]);

        // DELETE category in use -> 422
        $this->deleteJson("/api/categories/{$cat->id_category}")
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // POST valid -> 201
        $newCat = $this->postJson('/api/categories', [
            'category_name' => 'Minuman Segar',
            'description' => 'Daftar minuman dingin dan jus buah',
        ]);
        $newCat->assertStatus(201)
            ->assertJsonPath('data.category_name', 'Minuman Segar');

        $newId = $newCat->json('data.id_category');

        // PUT valid -> 200
        $this->putJson("/api/categories/{$newId}", [
            'category_name' => 'Minuman Segar',
            'description' => 'Daftar minuman dingin, kopi, dan jus buah',
        ])->assertStatus(200)
            ->assertJsonPath('data.description', 'Daftar minuman dingin, kopi, dan jus buah');

        // DELETE unused category -> 200
        $this->deleteJson("/api/categories/{$newId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
