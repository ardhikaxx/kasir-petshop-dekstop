<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;
use Carbon\Carbon;
use RuntimeException;

class ThermalPrinterService
{
    private const ESC_INIT = "\x1B\x40";

    private const ESC_ALIGN_LEFT = "\x1B\x61\x00";

    private const ESC_ALIGN_CENTER = "\x1B\x61\x01";

    private const ESC_BOLD_ON = "\x1B\x45\x01";

    private const ESC_BOLD_OFF = "\x1B\x45\x00";

    private const GS_TEXT_NORMAL = "\x1D\x21\x00";

    private const GS_TEXT_DOUBLE = "\x1D\x21\x11";

    private const GS_CUT_PARTIAL = "\x1D\x56\x42\x00";

    private const ESC_OPEN_DRAWER = "\x1B\x70\x00\x19\xFA";

    public function __construct(
        protected ReceiptService $receiptService
    ) {}

    /**
     * List installed Windows printers using the bundled RawPrint helper.
     *
     * @return array<int, string>
     */
    public function listInstalledPrinters(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        $helper = $this->rawPrintExecutablePath();
        if (! is_file($helper)) {
            return [];
        }

        $command = escapeshellarg($helper).' --list 2>NUL';
        $output = [];
        $exitCode = 0;
        @exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            return [];
        }

        return array_values(array_filter(array_map('trim', $output), function (string $name): bool {
            return $name !== '';
        }));
    }

    /**
     * Build ESC/POS binary payload for a transaction receipt.
     */
    public function buildEscPosReceipt(Transaction $transaction): string
    {
        $transaction->load('items');

        $paperSize = (string) Setting::get('receipt_paper_size', '58mm');
        $width = $this->receiptService->resolveColumns($paperSize);
        $storeName = $this->receiptService->sanitizeAscii((string) Setting::get('store_name', 'AURORA VETCARE'));
        $storePhone = $this->receiptService->sanitizeAscii((string) Setting::get('store_phone', '0812-3456-7890'));
        $currency = $this->receiptService->sanitizeAscii((string) Setting::get('currency', 'Rp'));
        $receiptFooter = (string) Setting::get('receipt_footer', 'Terima kasih atas kunjungan Anda!');

        $dateStr = Carbon::parse($transaction->transaction_date)
            ->timezone('Asia/Jakarta')
            ->format('d/m/Y H:i').' WIB';

        $line = str_repeat('-', $width);
        $doubleLine = str_repeat('=', $width);

        $buf = self::ESC_INIT;

        // Store Header
        $buf .= self::ESC_ALIGN_CENTER.self::ESC_BOLD_ON.self::GS_TEXT_DOUBLE;
        $buf .= $storeName."\n";
        $buf .= self::GS_TEXT_NORMAL.self::ESC_BOLD_OFF;
        if ($storePhone !== '') {
            $buf .= "Telp: {$storePhone}\n";
        }

        $buf .= self::ESC_ALIGN_LEFT;
        $buf .= $doubleLine."\n";
        $buf .= "No    : {$transaction->transaction_number}\n";
        $buf .= "Tgl   : {$dateStr}\n";
        $buf .= "Kasir : Offline Desktop\n";

        if ($transaction->customer_name || $transaction->pet_name) {
            $custInfo = $this->receiptService->sanitizeAscii((string) ($transaction->customer_name ?: '-'));
            if ($transaction->pet_name) {
                $petName = $this->receiptService->sanitizeAscii((string) $transaction->pet_name);
                $petType = $transaction->pet_type ? ' - '.$this->receiptService->sanitizeAscii((string) $transaction->pet_type) : '';
                $custInfo .= " ({$petName}{$petType})";
            }
            $buf .= wordwrap("Pelanggan: {$custInfo}", $width, "\n", true)."\n";
        }

        $buf .= $line."\n";

        // Items
        foreach ($transaction->items as $item) {
            $typeTag = $item->item_type === 'service' ? '[Jasa] ' : '';
            $itemName = $this->receiptService->sanitizeAscii((string) $item->item_name);
            $buf .= wordwrap($typeTag.$itemName, $width, "\n", true)."\n";

            $qtyPrice = " {$item->quantity} x ".number_format($item->unit_price, 0, ',', '.');
            $subtotalStr = number_format($item->subtotal, 0, ',', '.');
            $buf .= $this->receiptService->formatColumns($qtyPrice, $subtotalStr, $width)."\n";
        }

        $buf .= $line."\n";
        $buf .= $this->receiptService->formatColumns('Subtotal', number_format((float) $transaction->subtotal, 0, ',', '.'), $width)."\n";

        if ($transaction->discount_amount > 0) {
            $discLabel = 'Diskon';
            if ($transaction->discount_type === 'percent') {
                $discLabel .= " ({$transaction->discount_value}%)";
            }
            $buf .= $this->receiptService->formatColumns($discLabel, '-'.number_format((float) $transaction->discount_amount, 0, ',', '.'), $width)."\n";
        }

        if ($transaction->tax_amount > 0) {
            $buf .= $this->receiptService->formatColumns(
                "Pajak ({$transaction->tax_percentage}%)",
                number_format((float) $transaction->tax_amount, 0, ',', '.'),
                $width
            )."\n";
        }

        $buf .= $doubleLine."\n";
        $buf .= self::ESC_BOLD_ON;
        $buf .= $this->receiptService->formatColumns('TOTAL', $currency.' '.number_format((float) $transaction->grand_total, 0, ',', '.'), $width)."\n";
        $buf .= self::ESC_BOLD_OFF;
        $buf .= $this->receiptService->formatColumns(
            'Bayar ('.$this->receiptService->sanitizeAscii((string) $transaction->payment_method_label).')',
            number_format((float) $transaction->payment_amount, 0, ',', '.'),
            $width
        )."\n";

        if ($transaction->payment_method === 'cash') {
            $buf .= $this->receiptService->formatColumns('Kembalian', number_format((float) $transaction->change_amount, 0, ',', '.'), $width)."\n";
        }

        $buf .= $doubleLine."\n";
        $buf .= self::ESC_ALIGN_CENTER;

        $footerLines = preg_split('/\r\n|\r|\n/', $receiptFooter) ?: [];
        foreach ($footerLines as $fLine) {
            $cleanLine = $this->receiptService->sanitizeAscii($fLine);
            if ($cleanLine !== '') {
                $buf .= wordwrap($cleanLine, $width, "\n", true)."\n";
            }
        }

        $buf .= "\n*** LUNAS ***\n\n\n\n";
        $buf .= self::ESC_ALIGN_LEFT;

        return $this->appendHardwareActions($buf);
    }

    /**
     * Build a short ESC/POS test print payload.
     */
    public function buildTestReceipt(): string
    {
        $paperSize = (string) Setting::get('receipt_paper_size', '58mm');
        $width = $this->receiptService->resolveColumns($paperSize);
        $storeName = $this->receiptService->sanitizeAscii((string) Setting::get('store_name', 'AURORA VETCARE'));
        $mode = (string) Setting::get('thermal_printer_mode', 'browser');
        $line = str_repeat('-', $width);

        $buf = self::ESC_INIT;
        $buf .= self::ESC_ALIGN_CENTER.self::ESC_BOLD_ON.self::GS_TEXT_DOUBLE;
        $buf .= $storeName."\n";
        $buf .= self::GS_TEXT_NORMAL.self::ESC_BOLD_OFF;
        $buf .= "TES PRINTER THERMAL\n";
        $buf .= self::ESC_ALIGN_LEFT.$line."\n";
        $buf .= "Kertas : {$paperSize} ({$width} kolom)\n";
        $buf .= "Mode   : {$mode}\n";
        $buf .= 'Waktu  : '.now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s')." WIB\n";
        $buf .= $line."\n";
        $buf .= self::ESC_ALIGN_CENTER."Koneksi printer thermal OK!\n\n\n\n";
        $buf .= self::ESC_ALIGN_LEFT;

        return $this->appendHardwareActions($buf);
    }

    /**
     * Print a transaction receipt to the configured thermal printer.
     *
     * @return array{printed: bool, fallback: ?string, message: string}
     */
    public function printTransaction(Transaction $transaction): array
    {
        $mode = (string) Setting::get('thermal_printer_mode', 'browser');

        if ($mode === 'browser') {
            return [
                'printed' => false,
                'fallback' => 'browser',
                'message' => 'Menggunakan dialog cetak browser.',
            ];
        }

        $payload = $this->buildEscPosReceipt($transaction);

        return $this->sendRaw($payload);
    }

    /**
     * Send a test receipt to the configured thermal printer.
     *
     * @return array{printed: bool, fallback: ?string, message: string}
     */
    public function printTest(): array
    {
        $mode = (string) Setting::get('thermal_printer_mode', 'browser');

        if ($mode === 'browser') {
            throw new RuntimeException('Mode printer masih "Dialog Cetak Browser". Pilih mode Printer Thermal Windows atau Jaringan terlebih dahulu lalu simpan.');
        }

        return $this->sendRaw($this->buildTestReceipt());
    }

    /**
     * Send raw ESC/POS bytes to the configured printer target.
     *
     * @return array{printed: bool, fallback: ?string, message: string}
     */
    public function sendRaw(string $escPosPayload): array
    {
        $mode = (string) Setting::get('thermal_printer_mode', 'browser');

        if ($mode === 'network') {
            return $this->sendToNetworkPrinter($escPosPayload);
        }

        if ($mode === 'windows_raw') {
            return $this->sendToWindowsPrinter($escPosPayload);
        }

        return [
            'printed' => false,
            'fallback' => 'browser',
            'message' => 'Menggunakan dialog cetak browser.',
        ];
    }

    /**
     * Append auto-cut and optional cash drawer commands based on settings.
     */
    protected function appendHardwareActions(string $buffer): string
    {
        if (Setting::get('thermal_auto_cut', '1') === '1') {
            $buffer .= self::GS_CUT_PARTIAL;
        }

        if (Setting::get('thermal_open_drawer', '0') === '1') {
            $buffer .= self::ESC_OPEN_DRAWER;
        }

        return $buffer;
    }

    /**
     * Send raw ESC/POS bytes to an installed Windows printer via RawPrint.exe.
     *
     * @return array{printed: bool, fallback: ?string, message: string}
     */
    protected function sendToWindowsPrinter(string $escPosPayload): array
    {
        $printerName = trim((string) Setting::get('thermal_printer_name', ''));
        if ($printerName === '') {
            throw new RuntimeException('Nama printer thermal Windows belum dipilih di menu Pengaturan.');
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            throw new RuntimeException('Cetak printer Windows hanya didukung pada sistem operasi Windows.');
        }

        $helper = $this->rawPrintExecutablePath();
        if (! is_file($helper)) {
            throw new RuntimeException('Komponen helper printer thermal (RawPrint.exe) tidak ditemukan.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'pos_escpos_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk cetak thermal.');
        }

        try {
            file_put_contents($tmpFile, $escPosPayload);
            $command = escapeshellarg($helper).' --print '.escapeshellarg($printerName).' '.escapeshellarg($tmpFile).' 2>&1';
            $output = [];
            $exitCode = 0;
            @exec($command, $output, $exitCode);

            if ($exitCode !== 0) {
                $detail = trim(implode(' ', $output));
                throw new RuntimeException($detail !== '' ? $detail : "Gagal mencetak ke printer '{$printerName}'.");
            }

            return [
                'printed' => true,
                'fallback' => null,
                'message' => "Struk berhasil dikirim ke printer thermal '{$printerName}'.",
            ];
        } finally {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    /**
     * Send raw ESC/POS bytes to a LAN/WiFi thermal printer over TCP port 9100.
     *
     * @return array{printed: bool, fallback: ?string, message: string}
     */
    protected function sendToNetworkPrinter(string $escPosPayload): array
    {
        $host = trim((string) Setting::get('thermal_printer_host', ''));
        $port = (int) Setting::get('thermal_printer_port', '9100');

        if ($host === '') {
            throw new RuntimeException('Alamat IP printer thermal jaringan belum diisi di menu Pengaturan.');
        }

        if ($port <= 0 || $port > 65535) {
            $port = 9100;
        }

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 5);
        if ($socket === false) {
            throw new RuntimeException("Tidak dapat terhubung ke printer {$host}:{$port} ({$errstr}).");
        }

        try {
            stream_set_timeout($socket, 5);
            $written = @fwrite($socket, $escPosPayload);
            if ($written === false) {
                throw new RuntimeException("Gagal mengirim data cetak ke printer {$host}:{$port}.");
            }

            return [
                'printed' => true,
                'fallback' => null,
                'message' => "Struk berhasil dikirim ke printer thermal {$host}:{$port}.",
            ];
        } finally {
            @fclose($socket);
        }
    }

    /**
     * Resolve path to the compiled Windows RawPrint helper binary.
     */
    protected function rawPrintExecutablePath(): string
    {
        return base_path('build'.DIRECTORY_SEPARATOR.'RawPrint.exe');
    }
}
