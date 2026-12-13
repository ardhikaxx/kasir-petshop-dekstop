<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingRequest;
use App\Http\Requests\UpdatePinRequest;
use App\Services\PinAccessService;
use App\Services\StoreSettingService;
use App\Services\ThermalPrinterService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class SettingController extends Controller
{
    public function __construct(
        protected StoreSettingService $settingService,
        protected ThermalPrinterService $thermalPrinterService
    ) {}

    /**
     * Display settings page.
     */
    public function index(): View
    {
        $settings = $this->settingService->getAll();
        $installedPrinters = $this->thermalPrinterService->listInstalledPrinters();

        return view('settings.index', compact('settings', 'installedPrinters'));
    }

    /**
     * List installed Windows printers as JSON for live refresh.
     */
    public function printers(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'printers' => $this->thermalPrinterService->listInstalledPrinters(),
        ]);
    }

    /**
     * Send a test print to the configured thermal printer.
     */
    public function testPrinter(): JsonResponse
    {
        try {
            $result = $this->thermalPrinterService->printTest();

            return response()->json([
                'success' => true,
                'message' => $result['message'],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Update store settings.
     */
    public function update(SettingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('store_logo')) {
            $this->settingService->saveLogo($request->file('store_logo'));
            unset($data['store_logo']);
        }

        // Set boolean strings and defaults cleanly
        $data['tax_enabled'] = $request->boolean('tax_enabled') ? '1' : '0';
        $data['thermal_printer_mode'] = (string) ($data['thermal_printer_mode'] ?? 'browser');
        $data['thermal_printer_name'] = (string) ($data['thermal_printer_name'] ?? '');
        $data['thermal_printer_host'] = (string) ($data['thermal_printer_host'] ?? '');
        $data['thermal_printer_port'] = (string) ($data['thermal_printer_port'] ?? '9100');
        $data['thermal_auto_cut'] = $request->boolean('thermal_auto_cut') ? '1' : '0';
        $data['thermal_open_drawer'] = $request->boolean('thermal_open_drawer') ? '1' : '0';
        $data['default_min_stock'] = (string) ($data['default_min_stock'] ?? '5');
        $data['initial_capital'] = (string) ($data['initial_capital'] ?? '0');

        $this->settingService->updateMany($data);

        return redirect()->route('settings.index')
            ->with('success', 'Pengaturan toko berhasil diperbarui.');
    }

    /**
     * Clear all transaction records and reset counter.
     */
    public function clearTransactions(): RedirectResponse
    {
        Artisan::call('app:clear-transactions', ['--force' => true]);

        return redirect()->route('settings.index')
            ->with('success', 'Seluruh data transaksi kasir berhasil dihapus dan dikosongkan.');
    }

    /**
     * Update the 4-digit feature access PIN.
     */
    public function updatePin(UpdatePinRequest $request, PinAccessService $pinService): RedirectResponse
    {
        $validated = $request->validated();

        if (! $pinService->verify($validated['current_pin'])) {
            return back()->withErrors([
                'current_pin' => 'PIN saat ini tidak sesuai.',
            ]);
        }

        $pinService->updatePin($validated['new_pin']);

        return redirect()->route('settings.index')
            ->with('success', 'PIN akses 4 digit berhasil diperbarui.');
    }
}
