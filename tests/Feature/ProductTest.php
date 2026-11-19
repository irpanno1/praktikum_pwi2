<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('products');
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

    /**
     * Ensure the home page renders with the master layout.
     */
    public function test_beranda_page_renders_with_layout(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Belajar Laravel 12')
            ->assertSee('Selamat datang di halaman beranda');
    }

    /**
     * Ensure the product listing displays pagination and Soal 1 summary details.
     */
    public function test_product_index_displays_pagination_and_summary(): void
    {
        for ($i = 1; $i <= 21; $i++) {
            Product::create([
                'name_product' => "Produk {$i}",
                'stock_product' => $i,
                'price_product' => 10000 * $i,
                'desc_product' => "Deskripsi produk {$i}",
                'id_category' => 1,
            ]);
        }

        $response = $this->get('/product');

        $response->assertStatus(200)
            ->assertSee('Daftar produk kami')
            ->assertSee('Produk 21')
            ->assertSee('Rp. 210.000')
            ->assertDontSee('Produk 11')
            ->assertSee('Halaman : 1')
            ->assertSee('Jumlah Data : 21')
            ->assertSee('Data Per Halaman : 10');
    }

    /**
     * Ensure the add product page renders the input form.
     */
    public function test_add_product_form_renders(): void
    {
        $response = $this->get('/product/addProduct');

        $response->assertStatus(200)
            ->assertSee('Tambah Data Produk')
            ->assertSee('name_product', false);
    }

    /**
     * Provide invalid product payloads for Soal 2 validation test cases.
     *
     * @return array<string, array{payload: array<string, mixed>, expectedErrors: array<string, string>}>
     */
    public static function invalidProductProvider(): array
    {
        return [
            'empty form' => [
                'payload' => [],
                'expectedErrors' => [
                    'name_product' => 'Nama produk wajib diisi.',
                    'stock_product' => 'Stok produk wajib diisi.',
                    'price_product' => 'Harga produk wajib diisi.',
                    'desc_product' => 'Deskripsi produk wajib diisi.',
                ],
            ],
            'name shorter than 4 chars' => [
                'payload' => [
                    'name_product' => 'Es',
                    'stock_product' => 10,
                    'price_product' => 5000,
                    'desc_product' => 'Minuman dingin',
                ],
                'expectedErrors' => [
                    'name_product' => 'Nama produk minimal 4 karakter.',
                ],
            ],
            'name longer than 20 chars' => [
                'payload' => [
                    'name_product' => 'Es Teh Manis Segar Sekali Banget',
                    'stock_product' => 10,
                    'price_product' => 5000,
                    'desc_product' => 'Minuman dingin',
                ],
                'expectedErrors' => [
                    'name_product' => 'Nama produk maksimal 20 karakter.',
                ],
            ],
            'negative stock' => [
                'payload' => [
                    'name_product' => 'Es Teh Manis',
                    'stock_product' => -5,
                    'price_product' => 5000,
                    'desc_product' => 'Minuman dingin',
                ],
                'expectedErrors' => [
                    'stock_product' => 'Stok produk tidak boleh kurang dari 0.',
                ],
            ],
        ];
    }

    /**
     * Ensure invalid product submissions return the expected validation errors.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $expectedErrors
     */
    #[DataProvider('invalidProductProvider')]
    public function test_store_validates_invalid_product_inputs(array $payload, array $expectedErrors): void
    {
        $response = $this->from('/product/addProduct')->post('/product', $payload);

        $response->assertRedirect('/product/addProduct')
            ->assertSessionHasErrors($expectedErrors);

        $this->assertSame(0, Product::count());
    }

    /**
     * Ensure valid product submission stores the record and redirects with a flash message.
     */
    public function test_store_saves_valid_product_and_redirects(): void
    {
        $response = $this->from('/product/addProduct')->post('/product', [
            'name_product' => 'Es Teh Manis',
            'stock_product' => 15,
            'price_product' => 5000,
            'desc_product' => 'Minuman teh manis dingin',
        ]);

        $response->assertRedirect('/product')
            ->assertSessionHas('message', 'Data Berhasil Ditambahkan');

        $this->assertDatabaseHas('products', [
            'name_product' => 'Es Teh Manis',
            'stock_product' => 15,
            'price_product' => 5000,
            'desc_product' => 'Minuman teh manis dingin',
        ]);
    }
}

