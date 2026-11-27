<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('product barcodes preserve leading zeroes and remain unique after editing', function () {
    $this->withoutVite();
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::create(['name' => 'Cosméticos']);
    $data = [
        'name' => 'Sabonete',
        'barcode' => '0012345678905',
        'price' => '12.30',
        'category_id' => $category->id,
        'quantity' => 3,
        'minimum_stock' => 1,
        'image' => UploadedFile::fake()->image('produto.png'),
    ];

    $this->actingAs($admin)->post('/products', $data)->assertRedirect('/products');
    $product = Product::firstOrFail();
    expect($product->barcode)->toBe('0012345678905');
    $oldImage = $product->image;
    $this->get($product->imageUrl())->assertOk();

    $this->postJson('/products', $data)->assertUnprocessable()->assertJsonValidationErrors('barcode');
    $this->post('/products/'.$product->id, [
        '_method' => 'PUT',
        'barcode' => $product->barcode,
        'image' => UploadedFile::fake()->image('novo.webp'),
    ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.barcode', $data['barcode']);

    Storage::disk('public')->assertMissing($oldImage);
    Storage::disk('public')->assertExists($product->fresh()->image);

    $this->get('/sales')->assertOk()->assertSee('data-barcode="0012345678905"', false);
    $this->get('/products')->assertOk();
});
