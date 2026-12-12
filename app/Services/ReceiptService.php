<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;
use Carbon\Carbon;

class ReceiptService
{
    /**
     * Format receipt data for view rendering.
     *
     * @return array<string, mixed>
     */
    public function formatReceiptData(Transaction $transaction): array
    {
        $transaction->load('items');

        $storeName = Setting::get('store_name', 'Aurora Vetcare');
        $storePhone = Setting::get('store_phone', '0812-3456-7890');
        $receiptFooter = Setting::get('receipt_footer', 'Terima kasih atas kunjungan Anda!');
        $paperSize = Setting::get('receipt_paper_size', '58mm');
        $currency = Setting::get('currency', 'Rp');

        return [
            'store_name' => $storeName,
            'store_phone' => $storePhone,
            'receipt_footer' => $receiptFooter,
            'paper_size' => $paperSize,
            'currency' => $currency,
            'transaction' => $transaction,
            'formatted_date' => Carbon::parse($transaction->transaction_date)
                ->timezone('Asia/Jakarta')
                ->isoFormat('D MMMM Y, HH:mm').' WIB',
        ];
    }

    /**
     * Resolve character column width for a thermal paper size.
     */
    public function resolveColumns(?string $paperSize = null): int
    {
        $size = $paperSize ?? (string) Setting::get('receipt_paper_size', '58mm');

        return $size === '80mm' ? 48 : 32;
    }

    /**
     * Sanitize text into ASCII-safe characters for ESC/POS and PDF standard fonts.
     */
    public function sanitizeAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = $converted !== false ? $converted : $text;
        $clean = preg_replace('/[^\x20-\x7E\r\n]/', '', $clean) ?? '';

        return trim($clean);
    }

    /**
     * Format receipt as mono-spaced plain text for clipboard copying, PNG/PDF export, or thermal printing.
     */
    public function formatPlainText(Transaction $transaction, ?string $paperSize = null): string
    {
        $transaction->load('items');

        $storeName = $this->sanitizeAscii((string) Setting::get('store_name', 'AURORA VETCARE'));
        $storePhone = $this->sanitizeAscii((string) Setting::get('store_phone', '0812-3456-7890'));
        $receiptFooter = (string) Setting::get('receipt_footer', 'Terima kasih atas kunjungan Anda!');
        $currency = $this->sanitizeAscii((string) Setting::get('currency', 'Rp'));

        $dateStr = Carbon::parse($transaction->transaction_date)
            ->timezone('Asia/Jakarta')
            ->format('d/m/Y H:i').' WIB';

        $width = $this->resolveColumns($paperSize);
        $line = str_repeat('-', $width);
        $doubleLine = str_repeat('=', $width);

        $out = [];
        $out[] = $this->centerText($storeName, $width);
        if ($storePhone !== '') {
            $out[] = $this->centerText("Telp: {$storePhone}", $width);
        }
        $out[] = $doubleLine;

        $out[] = "No    : {$transaction->transaction_number}";
        $out[] = "Tgl   : {$dateStr}";
        $out[] = 'Kasir : Offline Desktop';

        if ($transaction->customer_name || $transaction->pet_name) {
            $custInfo = $this->sanitizeAscii((string) ($transaction->customer_name ?: '-'));
            if ($transaction->pet_name) {
                $petName = $this->sanitizeAscii((string) $transaction->pet_name);
                $petType = $transaction->pet_type ? ' - '.$this->sanitizeAscii((string) $transaction->pet_type) : '';
                $custInfo .= " ({$petName}{$petType})";
            }
            $out[] = $this->wrapText("Pelanggan: {$custInfo}", $width);
        }

        $out[] = $line;

        foreach ($transaction->items as $item) {
            $typeTag = $item->item_type === 'service' ? '[Jasa] ' : '';
            $itemName = $this->sanitizeAscii((string) $item->item_name);
            $out[] = $this->wrapText($typeTag.$itemName, $width);

            $qtyPrice = " {$item->quantity} x ".number_format($item->unit_price, 0, ',', '.');
            $subtotalStr = number_format($item->subtotal, 0, ',', '.');
            $out[] = $this->formatColumns($qtyPrice, $subtotalStr, $width);
        }

        $out[] = $line;

        $out[] = $this->formatColumns('Subtotal', number_format((float) $transaction->subtotal, 0, ',', '.'), $width);

        if ($transaction->discount_amount > 0) {
            $discLabel = 'Diskon';
            if ($transaction->discount_type === 'percent') {
                $discLabel .= " ({$transaction->discount_value}%)";
            }
            $out[] = $this->formatColumns($discLabel, '-'.number_format((float) $transaction->discount_amount, 0, ',', '.'), $width);
        }

        if ($transaction->tax_amount > 0) {
            $out[] = $this->formatColumns(
                "Pajak ({$transaction->tax_percentage}%)",
                number_format((float) $transaction->tax_amount, 0, ',', '.'),
                $width
            );
        }

        $out[] = $doubleLine;
        $out[] = $this->formatColumns('TOTAL', $currency.' '.number_format((float) $transaction->grand_total, 0, ',', '.'), $width);
        $out[] = $this->formatColumns(
            'Bayar ('.$this->sanitizeAscii((string) $transaction->payment_method_label).')',
            number_format((float) $transaction->payment_amount, 0, ',', '.'),
            $width
        );

        if ($transaction->payment_method === 'cash') {
            $out[] = $this->formatColumns('Kembalian', number_format((float) $transaction->change_amount, 0, ',', '.'), $width);
        }

        $out[] = $doubleLine;
        $footerLines = preg_split('/\r\n|\r|\n/', $receiptFooter) ?: [];
        foreach ($footerLines as $fLine) {
            $cleanLine = $this->sanitizeAscii($fLine);
            if ($cleanLine !== '') {
                foreach (explode("\n", wordwrap($cleanLine, $width, "\n", true)) as $wrapped) {
                    $out[] = $this->centerText($wrapped, $width);
                }
            }
        }
        $out[] = $this->centerText('*** LUNAS ***', $width);

        return implode("\n", $out);
    }

    /**
     * Format two-column left/right row within fixed character width.
     */
    public function formatColumns(string $left, string $right, int $width): string
    {
        $spaceCount = max(1, $width - strlen($left) - strlen($right));

        return $left.str_repeat(' ', $spaceCount).$right;
    }

    /**
     * Center text within fixed character width.
     */
    public function centerText(string $text, int $width): string
    {
        if (strlen($text) >= $width) {
            return substr($text, 0, $width);
        }

        $padLeft = (int) floor(($width - strlen($text)) / 2);

        return str_repeat(' ', $padLeft).$text;
    }

    /**
     * Wrap text cleanly to fit column width.
     */
    protected function wrapText(string $text, int $width): string
    {
        return wordwrap($text, $width, "\n", true);
    }
}
