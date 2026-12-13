<?php

use App\Models\CapitalExpense;
use App\Models\Category;
use App\Models\Product;
use App\Services\BackupService;
use App\Services\PinAccessService;

beforeEach(function () {
    $this->category = Category::create([
        'name' => 'Rahasia Kategori Uji',
        'slug' => 'rahasia-kategori-uji',
        'type' => 'product',
    ]);

    $this->product = Product::create([
        'category_id' => $this->category->id,
        'name' => 'Produk Rahasia Uji',
        'sku' => 'PRD-SECRET-001',
        'type' => 'Makanan',
        'unit' => 'pcs',
        'cost_price' => 10000,
        'selling_price' => 20000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    CapitalExpense::create([
        'expense_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'category' => 'operasional',
        'title' => 'Pengeluaran Rahasia Uji',
        'amount' => 123456,
        'payment_method' => 'cash',
    ]);
});

test('all 8 protected menus show blurred pin overlay, hide sensitive data, and never hint default pin', function (string $uri, string $hiddenText) {
    $response = $this->get($uri);

    $response->assertStatus(200)
        ->assertSee('pin-frosted-overlay', false)
        ->assertSee('pin-unlock-form', false)
        ->assertSee('Reset PIN', false)
        ->assertDontSee($hiddenText)
        ->assertDontSee('2121');
})->with([
    'products' => ['/products', 'Produk Rahasia Uji'],
    'categories' => ['/categories', 'Rahasia Kategori Uji'],
    'inventory' => ['/inventory', 'Produk Rahasia Uji'],
    'expenses' => ['/expenses', 'Pengeluaran Rahasia Uji'],
    'services' => ['/services', 'Tambah Layanan'],
    'reports' => ['/reports', 'daily-sales-svg'],
    'settings' => ['/settings', 'Konfigurasi Toko Lokal'],
    'backup' => ['/backup', 'Informasi Database Aktif'],
]);

test('unprotected menus remain directly accessible without pin', function (string $uri) {
    $response = $this->get($uri);

    $response->assertStatus(200)
        ->assertDontSee('pin-unlock-form', false)
        ->assertDontSee('2121');
})->with(['/pos', '/dashboard', '/transactions']);

test('wrong pin is rejected and keeps protected feature locked', function () {
    $response = $this->from('/products')->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '9999',
        'intended_url' => '/products',
    ]);

    $response->assertRedirect('/products')
        ->assertSessionHas('pin_error');

    $page = $this->get('/products');
    $page->assertStatus(200)
        ->assertSee('pin-unlock-form', false)
        ->assertSee('PIN yang Anda masukkan salah')
        ->assertDontSee('Produk Rahasia Uji')
        ->assertDontSee('2121');
});

test('correct default pin unlocks only the requested feature and allows full access within it', function () {
    $verify = $this->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '2121',
        'intended_url' => '/products',
    ]);

    $verify->assertRedirect('/products');

    $this->get('/products')
        ->assertStatus(200)
        ->assertSee('Produk Rahasia Uji')
        ->assertDontSee('pin-unlock-form', false);

    $this->get('/products/create')
        ->assertStatus(200)
        ->assertSee('Tambah Produk Baru');

    // Other protected menus still require PIN
    $this->get('/categories')
        ->assertStatus(200)
        ->assertSee('pin-unlock-form', false)
        ->assertDontSee('Rahasia Kategori Uji');
});

test('navigating to another menu re-locks previously unlocked protected feature', function () {
    $this->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '2121',
        'intended_url' => '/products',
    ])->assertRedirect('/products');

    $this->get('/products')->assertSee('Produk Rahasia Uji');

    // Clicking another protected menu locks products again
    $this->get('/categories')->assertSee('pin-unlock-form', false);

    // Returning to products now requires PIN again
    $this->get('/products')
        ->assertSee('pin-unlock-form', false)
        ->assertDontSee('Produk Rahasia Uji');

    // Unlock products, then visit unprotected menu (Kasir), then return to products
    $this->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '2121',
        'intended_url' => '/products',
    ]);

    $this->get('/pos')->assertStatus(200);

    $this->get('/products')
        ->assertSee('pin-unlock-form', false)
        ->assertDontSee('Produk Rahasia Uji');
});

test('locked mutating, json, and export routes cannot be accessed directly without unlocking', function () {
    $this->post(route('products.store'), [
        'name' => 'Illegal Insert',
    ])->assertRedirect(route('products.index'));

    expect(Product::where('name', 'Illegal Insert')->exists())->toBeFalse();

    $this->getJson(route('settings.printers'))
        ->assertStatus(423)
        ->assertJson(['success' => false, 'locked' => true]);

    $this->get(route('backup.export-json'))
        ->assertRedirect(route('backup.index'));
});

test('user can change 4-digit pin in settings and old pin stops working', function () {
    $this->post(route('pin.verify'), [
        'feature' => 'settings',
        'pin' => '2121',
        'intended_url' => '/settings',
    ])->assertRedirect('/settings');

    $settingsView = $this->get('/settings');
    $settingsView->assertStatus(200)
        ->assertSee('Keamanan & PIN Akses Menu (4 Digit)', false)
        ->assertDontSee('2121');

    // Wrong current pin is rejected
    $this->from('/settings')->post(route('settings.update-pin'), [
        'current_pin' => '0000',
        'new_pin' => '4567',
        'new_pin_confirmation' => '4567',
    ])->assertRedirect('/settings')
        ->assertSessionHasErrors('current_pin');

    // Valid pin update
    $this->from('/settings')->post(route('settings.update-pin'), [
        'current_pin' => '2121',
        'new_pin' => '4567',
        'new_pin_confirmation' => '4567',
    ])->assertRedirect('/settings')
        ->assertSessionHas('success');

    // Lock by visiting POS, then test old vs new PIN on reports
    $this->get('/pos');

    $this->from('/reports')->post(route('pin.verify'), [
        'feature' => 'reports',
        'pin' => '2121',
        'intended_url' => '/reports',
    ])->assertSessionHas('pin_error');

    $this->post(route('pin.verify'), [
        'feature' => 'reports',
        'pin' => '4567',
        'intended_url' => '/reports',
    ])->assertRedirect('/reports');

    $this->get('/reports')->assertDontSee('pin-unlock-form', false);
});

test('sidebar reset pin restores default pin without revealing it in ui or flash messages', function () {
    app(PinAccessService::class)->updatePin('8989');

    $resetResponse = $this->from('/products')->post(route('pin.reset'));

    $resetResponse->assertRedirect('/products')
        ->assertSessionHas('success');

    $flashMessage = (string) session('success');
    expect($flashMessage)->not->toContain('2121');

    // Custom PIN no longer works
    $this->from('/products')->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '8989',
        'intended_url' => '/products',
    ])->assertSessionHas('pin_error');

    // Default PIN works again
    $this->post(route('pin.verify'), [
        'feature' => 'products',
        'pin' => '2121',
        'intended_url' => '/products',
    ])->assertRedirect('/products');

    $this->get('/products')
        ->assertStatus(200)
        ->assertSee('Produk Rahasia Uji');
});

test('json backup export excludes stored pin hash', function () {
    app(PinAccessService::class)->updatePin('4321');

    $json = app(BackupService::class)->exportJson();
    $data = json_decode($json, true);

    $settingKeys = collect($data['settings'] ?? [])->pluck('key')->all();

    expect($settingKeys)->not->toContain(PinAccessService::SETTING_KEY);
});
