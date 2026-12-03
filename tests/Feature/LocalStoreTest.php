<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Sales;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('admin verifies their email before creating employees who sign in with a username', function () {
    $this->withoutVite();
    Notification::fake();
    config(['mail.default' => 'smtp', 'mail.from.address' => 'sistema@example.com']);
    $admin = User::factory()->unverified()->create(['role' => 'admin', 'email' => 'loja@example.com']);

    $this->post('/login', ['login' => 'LOJA@example.com', 'password' => 'password'])->assertRedirect('/');
    $this->get('/')->assertRedirect(route('verification.notice'));
    $this->get(route('verification.notice'))->assertOk();
    $this->post(route('verification.email.update'), [
        'replacement_email' => 'NOVO@example.com',
        'current_password' => 'errada',
    ])->assertSessionHasErrors('current_password');
    $this->post(route('verification.email.update'), [
        'replacement_email' => 'NOVO@example.com',
        'current_password' => 'password',
    ])->assertRedirect(route('verification.notice'));
    $admin->refresh();
    expect($admin->email)->toBe('novo@example.com');

    $this->post(route('verification.send'))->assertRedirect()->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Link de verificação enviado.');
    Notification::assertSentTo($admin, VerifyEmail::class);

    $this->get(route('verification.verify', ['id' => $admin->id, 'hash' => sha1($admin->email)]))->assertForbidden();
    $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
        'id' => $admin->id,
        'hash' => sha1($admin->email),
    ]);
    $this->get($link)->assertRedirect('/');
    expect($admin->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->post('/users', [
        'name' => 'Atendente',
        'username' => 'Atendente.01',
        'password' => 'senha-segura',
        'role' => 'employee',
    ])->assertRedirect('/users');
    $this->assertDatabaseHas('users', ['username' => 'atendente.01', 'email' => null]);
    $this->get('/users')->assertOk()->assertSee('atendente.01');

    $this->post('/logout')->assertRedirect('/login');
    $this->post('/login', ['login' => 'Atendente.01', 'password' => 'senha-segura'])->assertRedirect('/');
    $this->get('/')->assertOk();
    $this->get('/stock')->assertOk()->assertDontSee('Registrar');
    $this->get('/users')->assertForbidden();
    $this->get('/products/create')->assertForbidden();
});

test('admin email verification does not report delivery with a non-delivering mailer', function (string $environment, string $mailer) {
    Notification::fake();
    $this->app->instance('env', $environment);
    config(['mail.default' => $mailer, 'mail.from.address' => 'sistema@example.com']);
    $admin = User::factory()->unverified()->create(['role' => 'admin']);

    $this->actingAs($admin)->from(route('verification.notice'))
        ->withSession(['_token' => 'verification-test-token'])
        ->post(route('verification.send'), ['_token' => 'verification-test-token'])
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHasErrors(['email' => 'Nenhum e-mail foi enviado. Configure o envio SMTP no arquivo .env da instalação e reinicie o aplicativo.'])
        ->assertSessionMissing('success');

    Notification::assertNothingSent();
    expect($admin->fresh()->hasVerifiedEmail())->toBeFalse();
})->with(['local', 'production'])->with(['log', 'array']);

test('admin email verification requires a sender address', function () {
    Notification::fake();
    config(['mail.default' => 'smtp', 'mail.from.address' => '']);
    $admin = User::factory()->unverified()->create(['role' => 'admin']);

    $this->actingAs($admin)->post(route('verification.send'))
        ->assertSessionHasErrors('email')->assertSessionMissing('success');

    Notification::assertNothingSent();
});

test('API login returns the signed-in employee and logout revokes the token', function () {
    User::factory()->create(['role' => 'employee', 'username' => 'caixa', 'email' => null]);
    $this->getJson('/api/dashboard/summary')->assertUnauthorized();

    $token = $this->postJson('/api/auth/login', ['login' => 'caixa', 'password' => 'password'])
        ->assertOk()->assertJsonPath('user.username', 'caixa')->json('access_token');
    $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.username', 'caixa');
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('sales and movements keep stock consistent when an operation fails or a sale is canceled', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Category::create(['name' => 'Produtos']);
    $product = Product::create([
        'name' => 'Produto',
        'category_id' => $category->id,
        'price' => '0.10',
        'quantity' => 3,
    ]);
    Sanctum::actingAs($admin);

    $this->postJson('/api/stock', ['type' => 'exit', 'product_id' => $product->id, 'quantity' => 4])
        ->assertUnprocessable()->assertJsonValidationErrors('quantity');
    $this->assertDatabaseCount('stock', 0);

    $sell = fn (int $quantity) => $this->postJson('/api/sales', [
        'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
    ]);
    $sell(4)->assertUnprocessable()->assertJsonValidationErrors('items');
    $this->assertDatabaseCount('sales', 0);

    $sell(3)->assertCreated()->assertJsonPath('data.total_price', '0.30');
    expect($product->fresh()->quantity)->toBe(0);

    $sale = Sales::firstOrFail();
    $this->deleteJson('/api/sales/'.$sale->id)->assertNoContent();
    $this->deleteJson('/api/sales/'.$sale->id)->assertNoContent();
    expect($product->fresh()->quantity)->toBe(3);
    expect($sale->fresh()->status)->toBe('canceled');
    $this->deleteJson('/api/products/'.$product->id)->assertConflict();
});
