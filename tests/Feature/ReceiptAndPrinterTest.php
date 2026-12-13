<?php

use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Services\ThermalPrinterService;
use App\Services\TransactionService;

beforeEach(function () {
    $this->product = Product::create([
        'name' => 'Royal Canin Urinary 400g',
        'sku' => 'PRD-RC-URI',
        'type' => 'Makanan',
        'unit' => 'pack',
        'cost_price' => 50000,
        'selling_price' => 75000,
        'stock' => 10,
        'min_stock' => 2,
        'is_active' => true,
    ]);

    $this->service = Service::create([
        'code' => 'SRV-GRM-01',
        'name' => 'Grooming Kucing',
        'price' => 60000,
        'cost_price' => 15000,
        'estimated_duration' => '45 Menit',
        'is_active' => true,
    ]);

    $this->transaction = app(TransactionService::class)->createTransaction([
        'items' => [
            ['id' => $this->product->id, 'type' => 'product', 'quantity' => 1],
            ['id' => $this->service->id, 'type' => 'service', 'quantity' => 1],
        ],
        'payment_method' => 'cash',
        'payment_amount' => 150000,
        'customer_name' => 'Budi',
        'pet_name' => 'Milo',
        'pet_type' => 'Kucing',
    ]);
});

test('can download thermal receipt as valid pdf for 58mm and 80mm paper sizes', function (string $paperSize) {
    Setting::set('receipt_paper_size', $paperSize);

    $response = $this->get(route('transactions.receipt.pdf', $this->transaction));

    $response->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf');

    $disposition = (string) $response->headers->get('Content-Disposition');
    expect($disposition)->toContain('struk-'.$this->transaction->transaction_number.'.pdf');

    $content = $response->getContent();
    expect($content)->toStartWith('%PDF-1.4')
        ->and($content)->toContain('xref')
        ->and($content)->toContain('%%EOF')
        ->and($content)->toContain($this->transaction->transaction_number);
})->with(['58mm', '80mm']);

test('builds valid esc pos binary payload with hardware cut and drawer options', function () {
    Setting::set('store_name', 'Aurora Vetcare');
    Setting::set('receipt_paper_size', '58mm');
    Setting::set('thermal_auto_cut', '1');
    Setting::set('thermal_open_drawer', '1');

    $payload = app(ThermalPrinterService::class)->buildEscPosReceipt($this->transaction);

    expect($payload)->toStartWith("\x1B\x40")
        ->and($payload)->toContain('Aurora Vetcare')
        ->and($payload)->toContain($this->transaction->transaction_number)
        ->and($payload)->toContain('Royal Canin Urinary 400g')
        ->and($payload)->toContain('[Jasa] Grooming Kucing')
        ->and($payload)->toContain('TOTAL')
        ->and($payload)->toContain("\x1D\x56\x42\x00")
        ->and($payload)->toContain("\x1B\x70\x00\x19\xFA");
});

test('print thermal endpoint returns browser fallback when configured mode is browser', function () {
    Setting::set('thermal_printer_mode', 'browser');

    $response = $this->postJson(route('transactions.print-thermal', $this->transaction));

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'printed' => false,
            'fallback' => 'browser',
        ]);
});

test('print thermal endpoint delegates to thermal printer service when hardware printer is configured', function () {
    $mock = Mockery::mock(ThermalPrinterService::class);
    $mock->shouldReceive('printTransaction')
        ->once()
        ->andReturn([
            'printed' => true,
            'fallback' => null,
            'message' => "Struk berhasil dikirim ke printer thermal 'POS-58'.",
        ]);
    $this->app->instance(ThermalPrinterService::class, $mock);

    $response = $this->postJson(route('transactions.print-thermal', $this->transaction));

    $response->assertStatus(200)
        ->assertJson([
            'success' => true,
            'printed' => true,
            'fallback' => null,
        ]);
});

test('settings update persists thermal printer preferences and test printer handles browser mode', function () {
    $response = $this->withSession(['pin_unlocked_feature' => 'settings'])
        ->post(route('settings.update'), [
            'store_name' => 'Aurora Vetcare',
            'receipt_paper_size' => '80mm',
            'thermal_printer_mode' => 'network',
            'thermal_printer_host' => '192.168.1.50',
            'thermal_printer_port' => 9100,
            'thermal_auto_cut' => '1',
            'thermal_open_drawer' => '0',
        ]);

    $response->assertRedirect(route('settings.index'));

    expect(Setting::get('thermal_printer_mode'))->toBe('network')
        ->and(Setting::get('thermal_printer_host'))->toBe('192.168.1.50')
        ->and(Setting::get('thermal_printer_port'))->toBe('9100')
        ->and(Setting::get('thermal_auto_cut'))->toBe('1')
        ->and(Setting::get('thermal_open_drawer'))->toBe('0');

    Setting::set('thermal_printer_mode', 'browser');
    $testResponse = $this->withSession(['pin_unlocked_feature' => 'settings'])
        ->postJson(route('settings.test-printer'));
    $testResponse->assertStatus(422)
        ->assertJson(['success' => false]);
});

test('pos checkout json includes pdf url print url and paper size', function () {
    $response = $this->postJson(route('pos.checkout'), [
        'items' => [
            ['id' => $this->product->id, 'type' => 'product', 'quantity' => 1],
        ],
        'payment_method' => 'qris',
        'payment_amount' => 75000,
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'transaction_id',
            'transaction_number',
            'paper_size',
            'pdf_url',
            'print_url',
            'receipt_html',
            'receipt_text',
        ])
        ->assertJsonPath('success', true);
});
