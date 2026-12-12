<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Transaction;

class ReceiptPdfService
{
    public function __construct(
        protected ReceiptService $receiptService
    ) {}

    /**
     * Generate a compact thermal-sized PDF (%PDF-1.4) for a transaction receipt without external dependencies.
     */
    public function generateReceiptPdf(Transaction $transaction): string
    {
        $paperSize = (string) Setting::get('receipt_paper_size', '58mm');
        $is80mm = $paperSize === '80mm';

        // Standard PDF points: 1mm = 72 / 25.4 pt
        $pageWidth = $is80mm ? 226.77 : 164.41;
        $fontSize = $is80mm ? 7.5 : 8.0;
        $lineHeight = $is80mm ? 11.0 : 11.5;
        $marginX = $is80mm ? 5.38 : 5.40;
        $marginY = 14.0;

        $plainText = $this->receiptService->formatPlainText($transaction, $paperSize);
        $lines = preg_split('/\r\n|\r|\n/', $plainText) ?: [];

        $pageHeight = max(140.0, ($marginY * 2) + (count($lines) * $lineHeight));

        $contentStream = "BT\n";
        $currentY = $pageHeight - $marginY - $fontSize;

        foreach ($lines as $index => $line) {
            $isHeaderOrTotal = $index === 0
                || str_starts_with(trim($line), 'TOTAL ')
                || trim($line) === '*** LUNAS ***';

            $fontRef = $isHeaderOrTotal ? '/F2' : '/F1';
            $escaped = $this->escapePdfText($line);
            $contentStream .= sprintf(
                "%s %.2F Tf\n1 0 0 1 %.2F %.2F Tm\n(%s) Tj\n",
                $fontRef,
                $fontSize,
                $marginX,
                $currentY,
                $escaped
            );

            $currentY -= $lineHeight;
        }
        $contentStream .= "ET\n";

        return $this->assemblePdfDocument($pageWidth, $pageHeight, $contentStream);
    }

    /**
     * Assemble a valid PDF 1.4 document with standard Type1 Courier fonts and accurate xref offsets.
     */
    protected function assemblePdfDocument(float $pageWidth, float $pageHeight, string $contentStream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
                $pageWidth,
                $pageHeight
            ),
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Length '.strlen($contentStream)." >>\nstream\n".$contentStream.'endstream',
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;

        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * Escape PDF literal string special characters.
     */
    protected function escapePdfText(string $text): string
    {
        return str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $text
        );
    }
}
