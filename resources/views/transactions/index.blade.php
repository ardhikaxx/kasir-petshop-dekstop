@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
            </svg>
            <span>Riwayat Transaksi Kasir</span>
        </h1>
        <p class="page-subtitle">Daftar seluruh transaksi penjualan barang dan jasa pet shop yang pernah dilakukan.</p>
    </div>

    <div class="page-actions">
        <a href="{{ route('pos.index') }}" class="btn btn-primary">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Transaksi Baru (Kasir)</span>
        </a>
    </div>
</div>

<!-- Filters Bar -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem;">
        <form method="GET" action="{{ route('transactions.index') }}" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label">Cari Transaksi / Pelanggan</label>
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" 
                       placeholder="No. Transaksi, Nama Pelanggan, atau Nama Hewan...">
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Metode Pembayaran</label>
                <select name="payment_method" class="form-select">
                    <option value="">Semua Metode</option>
                    <option value="cash" {{ request('payment_method') === 'cash' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ request('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ request('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                </select>
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <a href="{{ route('transactions.index') }}" class="btn btn-outline" style="margin-left:0.25rem;">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Transactions Table -->
<div class="card">
    <div class="card-body" style="padding:0;">
        @if ($transactions->isEmpty())
            <div style="text-align:center;padding:3rem 1rem;color:var(--text-muted);">
                <p style="font-weight:600;font-size:1.05rem;">Tidak ada transaksi ditemukan.</p>
                <p style="font-size:0.85rem;margin-top:0.35rem;">Coba ubah tanggal atau kata kunci pencarian Anda.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Transaksi</th>
                            <th>Tanggal & Waktu</th>
                            <th>Pelanggan & Hewan</th>
                            <th style="text-align:center;">Jumlah Item</th>
                            <th>Metode Bayar</th>
                            <th style="text-align:right;">Total Modal</th>
                            <th style="text-align:right;">Grand Total</th>
                            <th style="text-align:right;">Keuntungan</th>
                            <th style="text-align:center;">Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $t)
                            <tr>
                                <td>
                                    <a href="{{ route('transactions.show', $t) }}" style="font-family:monospace;font-weight:700;">
                                        {{ $t->transaction_number }}
                                    </a>
                                </td>
                                <td style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap;">
                                    {{ $t->transaction_date->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                </td>
                                <td>
                                    @if ($t->customer_name || $t->pet_name)
                                        <div style="font-weight:600;">{{ $t->customer_name ?: 'Pelanggan' }}</div>
                                        @if ($t->pet_name)
                                            <div style="font-size:0.75rem;color:var(--text-muted);">
                                                🐾 {{ $t->pet_name }} {{ $t->pet_type ? "({$t->pet_type})" : '' }}
                                            </div>
                                        @endif
                                    @else
                                        <span style="color:var(--text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge badge-secondary">{{ $t->items->count() }} item</span>
                                </td>
                                <td>
                                    <span style="font-weight:500;">{{ $t->payment_method_label }}</span>
                                </td>
                                <td style="text-align:right;color:var(--text-muted);">
                                    Rp {{ number_format($t->total_cost, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;font-weight:700;font-size:1rem;color:var(--primary);">
                                    Rp {{ number_format($t->grand_total, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    @if ($t->status === 'cancelled')
                                        <span style="color:var(--text-muted);text-decoration:line-through;">Rp {{ number_format($t->estimated_gross_profit, 0, ',', '.') }}</span>
                                    @else
                                        <span style="font-weight:700;color:{{ $t->estimated_gross_profit >= 0 ? 'var(--success)' : 'var(--danger)' }};">
                                            {{ $t->estimated_gross_profit >= 0 ? '+' : '' }}Rp {{ number_format($t->estimated_gross_profit, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    <span class="badge {{ $t->status_badge['class'] }}">
                                        {{ $t->status_badge['label'] }}
                                    </span>
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:0.35rem;">
                                        <a href="{{ route('transactions.show', $t) }}" class="btn btn-outline btn-sm">
                                            Rincian
                                        </a>
                                        <button type="button"
                                                class="btn btn-outline btn-sm"
                                                title="Cetak Struk"
                                                onclick="openTransactionReceiptModal('{{ route('transactions.receipt', $t) }}', '{{ $t->transaction_number }}')">
                                            Struk
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:1rem 1.25rem;">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>

<!-- MODAL: Transaction History Receipt Popup -->
<div class="modal-backdrop" id="modal-transaction-receipt">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="6 9 6 2 18 2 18 9"/>
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <rect x="6" y="14" width="12" height="8"/>
                </svg>
                <span id="tx-receipt-modal-title">Struk Transaksi</span>
            </h3>
            <button type="button" class="modal-close" data-dismiss="modal">✕</button>
        </div>
        <div class="modal-body" style="background:#f8fafc;">
            <div id="tx-receipt-modal-content" style="max-height:420px;overflow-y:auto;background:#ffffff;padding:0.5rem;border-radius:var(--radius-md);box-shadow:var(--shadow-sm);">
                <div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);">Memuat struk...</div>
            </div>
        </div>
        <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:0.5rem;">
            <div style="display:flex;gap:0.4rem;flex-wrap:wrap;">
                <button type="button" class="btn btn-outline btn-sm" id="btn-copy-tx-receipt" onclick="copyTransactionReceiptText()" title="Salin format teks struk ke clipboard">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                    </svg>
                    <span>Salin Teks</span>
                </button>
                <a href="#" class="btn btn-outline btn-sm" id="btn-download-tx-pdf" title="Unduh struk dalam format PDF">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="12" y1="18" x2="12" y2="12"/>
                        <polyline points="9 15 12 18 15 15"/>
                    </svg>
                    <span>Download PDF</span>
                </a>
                <button type="button" class="btn btn-outline btn-sm" id="btn-download-tx-image" onclick="downloadTransactionReceiptImage()" title="Unduh struk sebagai gambar PNG">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21 15 16 10 5 21"/>
                    </svg>
                    <span>Download Gambar</span>
                </button>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-primary" id="btn-print-tx-receipt" onclick="printTransactionReceiptModal()">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="8"/>
                    </svg>
                    <span>Cetak Struk Thermal</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentTransactionReceipt = {
        number: '',
        text: '',
        paperSize: '58mm',
        printUrl: ''
    };

    async function openTransactionReceiptModal(receiptUrl, transactionNumber) {
        const titleEl = document.getElementById('tx-receipt-modal-title');
        const contentEl = document.getElementById('tx-receipt-modal-content');
        const copyBtn = document.getElementById('btn-copy-tx-receipt');
        const pdfLink = document.getElementById('btn-download-tx-pdf');
        const imgBtn = document.getElementById('btn-download-tx-image');
        const printBtn = document.getElementById('btn-print-tx-receipt');

        currentTransactionReceipt = {
            number: transactionNumber || '',
            text: '',
            paperSize: '58mm',
            printUrl: ''
        };

        if (titleEl) titleEl.textContent = 'Struk #' + transactionNumber;
        if (contentEl) {
            contentEl.innerHTML = '<div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);">Memuat struk...</div>';
        }
        if (copyBtn) copyBtn.disabled = true;
        if (imgBtn) imgBtn.disabled = true;
        if (printBtn) printBtn.disabled = true;
        if (pdfLink) {
            pdfLink.href = '#';
            pdfLink.style.pointerEvents = 'none';
            pdfLink.style.opacity = '0.5';
        }

        PetShop.openModal('modal-transaction-receipt');

        try {
            const response = await fetch(receiptUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const data = await response.json();
            if (!data.success) {
                throw new Error(data.message || 'Gagal memuat struk.');
            }

            currentTransactionReceipt = {
                number: data.transaction_number || transactionNumber || '',
                text: data.receipt_text || '',
                paperSize: data.paper_size || '58mm',
                printUrl: data.print_url || ''
            };

            if (contentEl) contentEl.innerHTML = data.receipt_html || '';
            if (copyBtn) copyBtn.disabled = !currentTransactionReceipt.text;
            if (imgBtn) imgBtn.disabled = !currentTransactionReceipt.text;
            if (printBtn) printBtn.disabled = false;
            if (pdfLink && data.pdf_url) {
                pdfLink.href = data.pdf_url;
                pdfLink.style.pointerEvents = 'auto';
                pdfLink.style.opacity = '1';
            }
        } catch (error) {
            if (contentEl) {
                contentEl.innerHTML = '<div class="alert alert-danger">Gagal memuat preview struk: ' + error.message + '</div>';
            }
            PetShop.toast('Gagal memuat struk transaksi.', 'error');
        }
    }

    function copyTransactionReceiptText() {
        if (currentTransactionReceipt.text) {
            PetShop.copyToClipboard(currentTransactionReceipt.text);
        }
    }

    function downloadTransactionReceiptImage() {
        if (currentTransactionReceipt.text) {
            PetShop.downloadReceiptImage(
                currentTransactionReceipt.text,
                currentTransactionReceipt.number,
                currentTransactionReceipt.paperSize
            );
        }
    }

    function printTransactionReceiptModal() {
        PetShop.printThermalReceipt(currentTransactionReceipt.printUrl);
    }
</script>
@endpush
