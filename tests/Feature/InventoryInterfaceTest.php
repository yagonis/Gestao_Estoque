<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Sales;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->category = Category::create(['name' => 'Maquiagem']);
});

function inventoryProduct(Category $category, array $attributes = []): Product
{
    return Product::create(array_merge([
        'name' => 'Batom rosa', 'category_id' => $category->id, 'price' => '10.00',
        'quantity' => 10, 'minimum_stock' => 2,
    ], $attributes));
}

test('stock product search is bounded, supports barcodes and requires a verified admin', function () {
    $target = inventoryProduct($this->category, ['barcode' => '0012345678905']);
    foreach (range(1, 10) as $index) {
        inventoryProduct($this->category, ['name' => 'Batom '.$index]);
    }

    $this->getJson(route('stock.products', ['q' => 'Batom']))->assertUnauthorized();
    $this->actingAs($this->admin)->getJson(route('stock.products', ['q' => 'Batom']))
        ->assertOk()->assertJsonCount(8, 'data')->assertJsonPath('has_more', true);
    $this->getJson(route('stock.products', ['q' => '0012345678905']))
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id)
        ->assertJsonPath('data.0.barcode', '0012345678905')->assertJsonPath('data.0.quantity', 10)
        ->assertJsonPath('data.0.category', 'Maquiagem')->assertJsonPath('has_more', false);
    $this->getJson(route('stock.products', ['q' => 'inexistente']))->assertJsonCount(0, 'data');
    $this->getJson(route('stock.products'))->assertJsonCount(0, 'data');
    $this->actingAs(User::factory()->create(['role' => 'employee']))
        ->getJson(route('stock.products', ['q' => 'Batom']))->assertForbidden();
    $this->actingAs(User::factory()->unverified()->create(['role' => 'admin']))
        ->getJson(route('stock.products', ['q' => 'Batom']))->assertForbidden();
});

test('stock history filters and paginates without loading the full product catalog', function () {
    $product = inventoryProduct($this->category, ['barcode' => '000123']);
    $other = inventoryProduct($this->category, ['name' => 'Produto fora do filtro']);
    foreach (range(1, 12) as $index) {
        Stock::create(['product_id' => $product->id, 'user_id' => $this->admin->id, 'type' => 'entry', 'quantity' => 1]);
    }
    Stock::create(['product_id' => $other->id, 'user_id' => $this->admin->id, 'type' => 'exit', 'quantity' => 1]);

    $response = $this->actingAs($this->admin)->get(route('stock.index', ['search' => '000123', 'type' => 'entry']));
    $response->assertOk()->assertSee('Batom rosa')->assertDontSee('Produto fora do filtro')
        ->assertDontSee('<select name="product_id"', false);
    expect($response->viewData('stocks')->total())->toBe(12);
    expect($response->viewData('stocks')->count())->toBe(10);
    $this->get(route('stock.index', ['search' => '000123', 'type' => 'exit']))
        ->assertOk()->assertSee('Nenhuma movimentação encontrada');
});

test('stock validation restores the selected product and quantity', function () {
    $product = inventoryProduct($this->category, ['quantity' => 2]);
    $this->actingAs($this->admin)->from(route('stock.index'))
        ->post(route('stock.store'), ['product_id' => $product->id, 'type' => 'exit', 'quantity' => 3])
        ->assertSessionHasErrors('quantity');
    $response = $this->get(route('stock.index'))->assertOk()->assertSee('Batom rosa')->assertSee('value="3"', false);
    expect($response->viewData('selectedProduct')->id)->toBe($product->id);
    expect($product->fresh()->quantity)->toBe(2);
});

test('categories are created on the list and employees cannot open the modal', function () {
    $this->actingAs($this->admin)->get(route('categories.index'))->assertOk()
        ->assertSee('category-dialog', false)->assertDontSee('Categorias Cadastradas');
    $this->get(route('categories.create'))->assertRedirect(route('categories.index', ['create' => 1]));
    $this->post(route('categories.store'), ['name' => 'Cuidados com a pele'])
        ->assertRedirect(route('categories.index'))->assertSessionHasNoErrors();
    $this->assertDatabaseHas('category', ['name' => 'Cuidados com a pele']);
    $this->actingAs(User::factory()->create(['role' => 'employee']))->get(route('categories.index'))
        ->assertOk()->assertDontSee('id="category-dialog"', false)->assertDontSee('Nova categoria');
});

test('category validation reopens the modal with the submitted name', function () {
    $this->actingAs($this->admin)->from(route('categories.index'))->followingRedirects()
        ->post(route('categories.store'), ['name' => str_repeat('a', 256)])->assertOk()
        ->assertSee('data-auto-open="true"', false)->assertSee('aria-invalid="true"', false)
        ->assertSee(str_repeat('a', 256));
});

test('dashboard charts include zero days and exclude canceled pending and out of period sales', function () {
    $this->travelTo(now()->setDate(2026, 11, 28)->setTime(12, 0));
    $product = inventoryProduct($this->category, ['quantity' => 10]);
    inventoryProduct($this->category, ['quantity' => 2]);
    inventoryProduct($this->category, ['quantity' => 0]);
    foreach ([
        ['completed', today()->subDays(6), '10.00', 1],
        ['completed', today(), '20.00', 2],
        ['canceled', today(), '90.00', 9],
        ['pending', today(), '90.00', 9],
        ['completed', today()->subDays(7), '90.00', 9],
        ['completed', today()->addDay(), '90.00', 9],
    ] as [$status, $date, $total, $quantity]) {
        $sale = Sales::create(['user_id' => $this->admin->id, 'status' => $status, 'sale_date' => $date, 'total_price' => $total]);
        $sale->items()->create(['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => '10.00', 'subtotal' => $total]);
    }
    $response = $this->actingAs($this->admin)->get('/')->assertOk();
    expect($response->viewData('revenue'))->toEqual(30);
    expect($response->viewData('orders'))->toBe(2);
    expect($response->viewData('salesChart'))->toHaveCount(7);
    expect($response->viewData('salesChart')[1]['revenue'])->toBe(0.0);
    expect($response->viewData('stockHealth'))->toBe(['healthy' => 1, 'low' => 1, 'empty' => 1]);
    expect((int) $response->viewData('topProducts')->first()->units)->toBe(3);
    expect($response->viewData('units'))->toBe(12);
});

test('dashboard handles an empty store without misleading chart values', function () {
    $response = $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('Nenhuma venda concluída');
    expect($response->viewData('revenue'))->toEqual(0);
    expect($response->viewData('topProducts'))->toBeEmpty();
    expect($response->viewData('stockHealth'))->toBe(['healthy' => 0, 'low' => 0, 'empty' => 0]);
});
