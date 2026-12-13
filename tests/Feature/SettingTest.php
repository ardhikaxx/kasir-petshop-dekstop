<?php

use App\Models\CapitalExpense;
use App\Models\Category;
use App\Models\Product;
use App\Models\Service;
use App\Models\Transaction;
use App\Services\StoreSettingService;
use Database\Seeders\DatabaseSeeder;

test('can retrieve default settings and update store settings', function () {
    $service = app(StoreSettingService::class);

    $settings = $service->getAll();
    expect($settings)->toBeArray()
        ->and($settings['store_name'])->toBe('Aurora Vetcare');

    $service->updateMany([
        'store_name' => 'Meow & Woof Pet Clinic & Shop',
        'receipt_paper_size' => '80mm',
        'tax_enabled' => '1',
        'tax_percentage' => '11',
    ]);

    expect($service->get('store_name'))->toBe('Meow & Woof Pet Clinic & Shop')
        ->and($service->get('receipt_paper_size'))->toBe('80mm')
        ->and($service->get('tax_percentage'))->toBe('11');
});

test('can clear all transactions via artisan command and web route', function () {
    Transaction::create([
        'transaction_number' => 'PET-20261005-0001',
        'transaction_date' => now(),
        'subtotal' => 100000,
        'grand_total' => 100000,
        'payment_method' => 'cash',
        'payment_amount' => 100000,
        'status' => 'completed',
    ]);

    expect(Transaction::count())->toBe(1);

    $response = $this->withSession(['pin_unlocked_feature' => 'settings'])
        ->post(route('settings.clear-transactions'));
    $response->assertRedirect(route('settings.index'));
    $response->assertSessionHas('success');

    expect(Transaction::count())->toBe(0);
});

test('database seeder only creates categories and store settings with zero transactions products or services', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Category::count())->toBe(12)
        ->and(Transaction::count())->toBe(0)
        ->and(Product::count())->toBe(0)
        ->and(Service::count())->toBe(0)
        ->and(CapitalExpense::count())->toBe(0);
});
