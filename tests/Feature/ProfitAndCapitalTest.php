<?php

use App\Models\CapitalExpense;
use App\Models\Category;
use App\Models\Product;
use App\Models\Service;
use App\Models\StockMovement;
use App\Services\ReportService;
use App\Services\TransactionService;

beforeEach(function () {
    $this->category = Category::create([
        'name' => 'Makanan Kucing',
        'slug' => 'makanan-kucing',
        'type' => 'product',
    ]);

    $this->product = Product::create([
        'category_id' => $this->category->id,
        'name' => 'Whiskas Ocean Fish 400g',
        'sku' => 'PRD-WHISK-400',
        'type' => 'Makanan',
        'unit' => 'pcs',
        'cost_price' => 20000,
        'selling_price' => 28000,
        'stock' => 15,
        'min_stock' => 5,
        'is_active' => true,
    ]);

    $this->service = Service::create([
        'code' => 'SRV-GROOM-99',
        'name' => 'Grooming Kucing',
        'price' => 60000,
        'cost_price' => 15000,
        'is_active' => true,
    ]);
});

test('computes profit per pcs and margin percentage for products and services', function () {
    expect($this->product->profit_per_unit)->toBe(8000.0)
        ->and($this->product->margin_percentage)->toBe(28.6)
        ->and($this->product->total_stock_capital)->toBe(300000.0)
        ->and($this->service->profit_per_unit)->toBe(45000.0)
        ->and($this->service->margin_percentage)->toBe(75.0);
});

test('computes modal and profit per pcs and per transaction and renders them in transaction views', function () {
    $txService = app(TransactionService::class);

    $tx = $txService->createTransaction([
        'items' => [
            ['id' => $this->product->id, 'type' => 'product', 'quantity' => 3], // rev 84.000, cost 60.000, profit 24.000
            ['id' => $this->service->id, 'type' => 'service', 'quantity' => 1], // rev 60.000, cost 15.000, profit 45.000
        ],
        'payment_method' => 'cash',
        'payment_amount' => 150000,
    ]);

    $productItem = $tx->items->firstWhere('item_type', 'product');
    expect($productItem->unit_profit)->toBe(8000.0)
        ->and($productItem->total_cost)->toBe(60000.0)
        ->and($productItem->total_profit)->toBe(24000.0)
        ->and((float) $tx->total_cost)->toBe(75000.0)
        ->and($tx->estimated_gross_profit)->toBe(69000.0);

    $this->get(route('transactions.index'))
        ->assertOk()
        ->assertSee('75.000')
        ->assertSee('69.000');

    $this->get(route('transactions.show', $tx))
        ->assertOk()
        ->assertSee('75.000')
        ->assertSee('69.000')
        ->assertSee('+Rp 8.000/pcs');
});

test('can create update and delete capital expenses via HTTP and validates input', function () {
    $today = now('Asia/Jakarta')->format('Y-m-d');

    $this->withSession(['pin_unlocked_feature' => 'expenses'])
        ->post(route('expenses.store'), [
            'expense_date' => $today,
            'category' => 'operasional',
            'title' => 'Listrik & Kemasan Plastik',
            'amount' => 45000,
            'payment_method' => 'cash',
            'notes' => 'Pengeluaran harian',
        ])->assertRedirect();

    $expense = CapitalExpense::first();
    expect($expense)->not->toBeNull()
        ->and($expense->title)->toBe('Listrik & Kemasan Plastik')
        ->and((float) $expense->amount)->toBe(45000.0);

    $this->withSession(['pin_unlocked_feature' => 'expenses'])
        ->put(route('expenses.update', $expense), [
            'expense_date' => $today,
            'category' => 'operasional',
            'title' => 'Listrik & Kemasan Plastik Updated',
            'amount' => 50000,
            'payment_method' => 'transfer',
        ])->assertRedirect(route('expenses.index'));

    expect($expense->fresh()->title)->toBe('Listrik & Kemasan Plastik Updated')
        ->and((float) $expense->fresh()->amount)->toBe(50000.0);

    $this->withSession(['pin_unlocked_feature' => 'expenses'])
        ->delete(route('expenses.destroy', $expense))
        ->assertRedirect();

    expect(CapitalExpense::count())->toBe(0);

    $this->withSession(['pin_unlocked_feature' => 'expenses'])
        ->post(route('expenses.store'), [
            'expense_date' => $today,
            'category' => 'invalid_cat',
            'title' => '',
            'amount' => 0,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors(['category', 'title', 'amount']);
});

test('stock in calculates cost price from total_capital and records kulakan capital expense when checked', function () {
    $this->withSession(['pin_unlocked_feature' => 'inventory'])
        ->post(route('inventory.stock-in'), [
            'product_id' => $this->product->id,
            'quantity' => 10,
            'total_capital' => 220000, // auto 22.000 / pcs
            'record_capital_expense' => '1',
            'payment_method' => 'transfer',
            'reference_number' => 'PO-2026-001',
        ])->assertRedirect(route('inventory.index'));

    $this->product->refresh();
    expect($this->product->stock)->toBe(25)
        ->and((float) $this->product->cost_price)->toBe(22000.0);

    $movement = StockMovement::where('product_id', $this->product->id)->where('type', 'in')->first();
    expect($movement)->not->toBeNull()
        ->and((float) $movement->cost_price)->toBe(22000.0);

    $expense = CapitalExpense::where('stock_movement_id', $movement->id)->first();
    expect($expense)->not->toBeNull()
        ->and($expense->category)->toBe('kulakan')
        ->and((float) $expense->amount)->toBe(220000.0)
        ->and($expense->payment_method)->toBe('transfer');
});

test('product creation can optionally record initial stock capital expense', function () {
    $this->withSession(['pin_unlocked_feature' => 'products'])
        ->post(route('products.store'), [
            'category_id' => $this->category->id,
            'name' => 'Pasir Tofu 6L',
            'type' => 'Pasir',
            'unit' => 'pack',
            'cost_price' => 30000,
            'selling_price' => 45000,
            'stock' => 8,
            'min_stock' => 3,
            'is_active' => '1',
            'record_capital_expense' => '1',
            'initial_payment_method' => 'cash',
        ])->assertRedirect(route('products.index'));

    $expense = CapitalExpense::where('category', 'kulakan')->first();
    expect($expense)->not->toBeNull()
        ->and((float) $expense->amount)->toBe(240000.0);
});

test('dashboard and sales report compute modal terjual, modal keluar, and estimasi keuntungan bersih accurately', function () {
    $txService = app(TransactionService::class);
    $reportService = app(ReportService::class);
    $today = now('Asia/Jakarta')->format('Y-m-d');

    // Sale: 2 products (rev 56.000, cost 40.000) + 1 service (rev 60.000, cost 15.000) => rev 116.000, cost 55.000, gross profit 61.000
    $txService->createTransaction([
        'items' => [
            ['id' => $this->product->id, 'type' => 'product', 'quantity' => 2],
            ['id' => $this->service->id, 'type' => 'service', 'quantity' => 1],
        ],
        'payment_method' => 'cash',
        'payment_amount' => 120000,
    ]);

    // Operational expense: 11.000 (reduces net profit)
    CapitalExpense::create([
        'expense_date' => $today,
        'category' => 'operasional',
        'title' => 'Kemasan & Listrik',
        'amount' => 11000,
        'payment_method' => 'cash',
    ]);

    // Stock purchase (kulakan): 200.000 (tracked in capital spent, does NOT double-deduct COGS from net profit)
    CapitalExpense::create([
        'expense_date' => $today,
        'category' => 'kulakan',
        'title' => 'Restock Makanan',
        'amount' => 200000,
        'payment_method' => 'transfer',
    ]);

    $summary = $reportService->getDashboardSummary();
    expect($summary['today_revenue'])->toBe(116000.0)
        ->and($summary['today_total_cost'])->toBe(55000.0)
        ->and($summary['today_gross_profit'])->toBe(61000.0)
        ->and($summary['today_operational_expenses'])->toBe(11000.0)
        ->and($summary['today_stock_capital'])->toBe(200000.0)
        ->and($summary['today_capital_spent'])->toBe(211000.0)
        ->and($summary['today_net_profit'])->toBe(50000.0) // 61.000 - 11.000
        ->and($summary['today_transactions_count'])->toBe(1);

    $report = $reportService->getSalesReport($today, $today);
    expect($report['total_cost'])->toBe(55000.0)
        ->and($report['operational_expenses'])->toBe(11000.0)
        ->and($report['stock_capital_spent'])->toBe(200000.0)
        ->and($report['net_profit'])->toBe(50000.0);

    $this->get(route('dashboard.index'))
        ->assertOk()
        ->assertSee('116.000')
        ->assertSee('55.000')
        ->assertSee('50.000');

    $this->withSession(['pin_unlocked_feature' => 'reports'])
        ->get(route('reports.index', ['start_date' => $today, 'end_date' => $today]))
        ->assertOk()
        ->assertSee('55.000')
        ->assertSee('50.000');
});

test('settings saves default_min_stock and initial_capital and applies default_min_stock on product create form', function () {
    $this->withSession(['pin_unlocked_feature' => 'settings'])
        ->post(route('settings.update'), [
            'store_name' => 'Aurora Vetcare',
            'receipt_paper_size' => '58mm',
            'tax_enabled' => '0',
            'tax_percentage' => '0',
            'default_min_stock' => '12',
            'initial_capital' => '5000000',
        ])->assertRedirect(route('settings.index'));

    $this->withSession(['pin_unlocked_feature' => 'products'])
        ->get(route('products.create'))
        ->assertOk()
        ->assertSee('value="12"', false);
});

test('can export expenses csv', function () {
    CapitalExpense::create([
        'expense_date' => now('Asia/Jakarta')->format('Y-m-d'),
        'category' => 'operasional',
        'title' => 'Biaya Listrik',
        'amount' => 75000,
        'payment_method' => 'cash',
    ]);

    $response = $this->withSession(['pin_unlocked_feature' => 'backup'])
        ->get(route('backup.export-csv', ['type' => 'expenses']));
    $response->assertOk();
    expect($response->streamedContent())->toContain('Biaya Listrik');
});
