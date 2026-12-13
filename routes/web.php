<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PinController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Redirect root to POS Cashier register directly (as requested)
Route::redirect('/', '/pos');

// POS Cashier Routes
Route::prefix('pos')->name('pos.')->group(function () {
    Route::get('/', [PosController::class, 'index'])->name('index');
    Route::get('/search', [PosController::class, 'search'])->name('search');
    Route::post('/calculate', [PosController::class, 'calculate'])->name('calculate');
    Route::post('/checkout', [PosController::class, 'checkout'])->name('checkout');
});

// Dashboard Route
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');

// Products Routes
Route::prefix('products')->name('products.')->group(function () {
    Route::get('/', [ProductController::class, 'index'])->name('index');
    Route::get('/create', [ProductController::class, 'create'])->name('create');
    Route::post('/', [ProductController::class, 'store'])->name('store');
    Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
    Route::put('/{product}', [ProductController::class, 'update'])->name('update');
    Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    Route::post('/{product}/toggle', [ProductController::class, 'toggle'])->name('toggle');
});

// Categories Routes
Route::prefix('categories')->name('categories.')->group(function () {
    Route::get('/', [CategoryController::class, 'index'])->name('index');
    Route::post('/', [CategoryController::class, 'store'])->name('store');
    Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
    Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
});

// Inventory & Stock Routes
Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::post('/stock-in', [InventoryController::class, 'stockIn'])->name('stock-in');
    Route::post('/adjust', [InventoryController::class, 'adjust'])->name('adjust');
});

// Services Routes
Route::prefix('services')->name('services.')->group(function () {
    Route::get('/', [ServiceController::class, 'index'])->name('index');
    Route::get('/create', [ServiceController::class, 'create'])->name('create');
    Route::post('/', [ServiceController::class, 'store'])->name('store');
    Route::get('/{service}/edit', [ServiceController::class, 'edit'])->name('edit');
    Route::put('/{service}', [ServiceController::class, 'update'])->name('update');
    Route::delete('/{service}', [ServiceController::class, 'destroy'])->name('destroy');
    Route::post('/{service}/toggle', [ServiceController::class, 'toggle'])->name('toggle');
});

// Transactions Routes
Route::prefix('transactions')->name('transactions.')->group(function () {
    Route::get('/', [TransactionController::class, 'index'])->name('index');
    Route::get('/{transaction}', [TransactionController::class, 'show'])->name('show');
    Route::get('/{transaction}/receipt', [TransactionController::class, 'receipt'])->name('receipt');
    Route::get('/{transaction}/receipt/pdf', [TransactionController::class, 'downloadPdf'])->name('receipt.pdf');
    Route::get('/{transaction}/raw-text', [TransactionController::class, 'rawText'])->name('raw-text');
    Route::post('/{transaction}/print-thermal', [TransactionController::class, 'printThermal'])->name('print-thermal');
    Route::post('/{transaction}/cancel', [TransactionController::class, 'cancel'])->name('cancel');
});

// Reports Routes
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/bestsellers', [ReportController::class, 'bestSellers'])->name('bestsellers');
});

// Capital & Expenses Routes
Route::prefix('expenses')->name('expenses.')->group(function () {
    Route::get('/', [ExpenseController::class, 'index'])->name('index');
    Route::post('/', [ExpenseController::class, 'store'])->name('store');
    Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
    Route::delete('/{expense}', [ExpenseController::class, 'destroy'])->name('destroy');
});

// Store Settings Routes
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingController::class, 'index'])->name('index');
    Route::post('/', [SettingController::class, 'update'])->name('update');
    Route::post('/pin', [SettingController::class, 'updatePin'])->name('update-pin');
    Route::get('/printers', [SettingController::class, 'printers'])->name('printers');
    Route::post('/test-printer', [SettingController::class, 'testPrinter'])->name('test-printer');
    Route::post('/clear-transactions', [SettingController::class, 'clearTransactions'])->name('clear-transactions');
});

// Feature Access PIN Routes
Route::prefix('pin')->name('pin.')->group(function () {
    Route::post('/verify', [PinController::class, 'verify'])->name('verify');
    Route::post('/reset', [PinController::class, 'reset'])->name('reset');
});

// Local Backup & Restore Routes
Route::prefix('backup')->name('backup.')->group(function () {
    Route::get('/', [BackupController::class, 'index'])->name('index');
    Route::post('/create', [BackupController::class, 'create'])->name('create');
    Route::get('/download/{filename}', [BackupController::class, 'download'])->name('download');
    Route::post('/restore', [BackupController::class, 'restore'])->name('restore');
    Route::get('/export-json', [BackupController::class, 'exportJson'])->name('export-json');
    Route::get('/export-csv', [BackupController::class, 'exportCsv'])->name('export-csv');
});
