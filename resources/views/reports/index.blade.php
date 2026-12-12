@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                <line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
            <span>Laporan Penjualan & Keuntungan</span>
        </h1>
        <p class="page-subtitle">Analisis omset penjualan, modal barang terjual, modal keluar operasional, dan estimasi keuntungan bersih.</p>
    </div>

    <div class="page-actions">
        <a href="{{ route('expenses.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-outline">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
            <span>Modal & Pengeluaran</span>
        </a>
        <a href="{{ route('reports.bestsellers') }}" class="btn btn-outline">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
            <span>Laporan Item Terlaris</span>
        </a>
        <a href="{{ route('backup.export-csv', ['type' => 'transactions']) }}" class="btn btn-secondary">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Ekspor CSV</span>
        </a>
    </div>
</div>

<!-- Date Filter Form -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem;">
        <form method="GET" action="{{ route('reports.index') }}" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
            <div style="min-width:180px;">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control" required>
            </div>

            <div style="min-width:180px;">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control" required>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Tampilkan Laporan</button>
                <a href="{{ route('reports.index', ['start_date' => \Carbon\Carbon::today()->format('Y-m-d'), 'end_date' => \Carbon\Carbon::today()->format('Y-m-d')]) }}" class="btn btn-outline" style="margin-left:0.25rem;">Hari Ini</a>
                <a href="{{ route('reports.index', ['start_date' => \Carbon\Carbon::today()->startOfMonth()->format('Y-m-d'), 'end_date' => \Carbon\Carbon::today()->format('Y-m-d')]) }}" class="btn btn-outline">Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

<!-- Metrics Cards Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Total Omset Pendapatan</div>
            <div class="stat-value">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
            <div class="stat-desc">{{ $report['total_transactions'] }} transaksi selesai</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon info">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Total Modal Barang Terjual</div>
            <div class="stat-value">Rp {{ number_format($report['total_cost'], 0, ',', '.') }}</div>
            <div class="stat-desc">HPP barang & jasa terjual</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon success">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Estimasi Keuntungan Bersih</div>
            <div class="stat-value" style="color:{{ $report['net_profit'] >= 0 ? 'var(--success)' : 'var(--danger)' }};">
                Rp {{ number_format($report['net_profit'], 0, ',', '.') }}
            </div>
            <div class="stat-desc">
                Laba kotor Rp {{ number_format($report['estimated_gross_profit'], 0, ',', '.') }} − Ops Rp {{ number_format($report['operational_expenses'], 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon warning">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Modal Keluar Periode Ini</div>
            <div class="stat-value" style="color:var(--danger);">Rp {{ number_format($report['total_capital_spent'], 0, ',', '.') }}</div>
            <div class="stat-desc">
                Stok Rp {{ number_format($report['stock_capital_spent'], 0, ',', '.') }} · Ops Rp {{ number_format($report['operational_expenses'], 0, ',', '.') }}
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon warning">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Diskon & Pajak</div>
            <div class="stat-value" style="font-size:1.15rem;">Diskon Rp {{ number_format($report['total_discount'], 0, ',', '.') }}</div>
            <div class="stat-desc">Pajak terkumpul: Rp {{ number_format($report['total_tax'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<!-- Payment Breakdown & Visualizer -->
<div class="grid-payment-chart" style="margin-bottom:1.25rem;">
    <!-- Payment Methods Breakdown -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                <span>Pembagian Metode Bayar</span>
            </h2>
        </div>
        <div class="card-body">
            @php
                $paymentTotalBase = max(1, (float) $report['total_revenue']);
                $paymentCards = [
                    [
                        'label' => 'Tunai (Cash)',
                        'count' => $report['payment_breakdown']['cash']['count'],
                        'total' => (float) $report['payment_breakdown']['cash']['total'],
                        'color' => 'var(--primary)',
                    ],
                    [
                        'label' => 'QRIS',
                        'count' => $report['payment_breakdown']['qris']['count'],
                        'total' => (float) $report['payment_breakdown']['qris']['total'],
                        'color' => 'var(--success)',
                    ],
                    [
                        'label' => 'Transfer Bank',
                        'count' => $report['payment_breakdown']['transfer']['count'],
                        'total' => (float) $report['payment_breakdown']['transfer']['total'],
                        'color' => 'var(--accent)',
                    ],
                ];
            @endphp
            <div style="display:flex;flex-direction:column;gap:0.9rem;">
                @foreach ($paymentCards as $pm)
                    @php
                        $pct = $report['total_revenue'] > 0 ? round(($pm['total'] / $paymentTotalBase) * 100, 1) : 0;
                    @endphp
                    <div style="border:1px solid var(--border-light);padding:0.85rem;border-radius:var(--radius-md);background:var(--bg-subtle);">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
                            <span style="font-weight:700;">{{ $pm['label'] }}</span>
                            <span class="badge badge-secondary">{{ $pm['count'] }} Transaksi</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:0.35rem;">
                            <div style="font-size:1.25rem;font-weight:800;color:var(--text-main);">
                                Rp {{ number_format($pm['total'], 0, ',', '.') }}
                            </div>
                            <span style="font-size:0.78rem;font-weight:700;color:var(--text-muted);">{{ $pct }}%</span>
                        </div>
                        <div class="payment-progress-track">
                            <div class="payment-progress-fill" style="width:{{ $pct }}%;background:{{ $pm['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Daily Revenue & Profit Chart (Interactive Offline SVG Visualization) -->
    <div class="card">
        <div class="card-header" style="flex-wrap:wrap;gap:0.65rem;">
            <div>
                <h2 class="card-title">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <span>Grafik Penjualan Harian</span>
                </h2>
                <div style="font-size:0.78rem;color:var(--text-muted);margin-top:0.15rem;">
                    Periode {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                </div>
            </div>

            @if (!empty($report['daily_points']) && $report['total_revenue'] > 0)
                <div class="chart-segmented" role="group" aria-label="Mode Grafik Penjualan">
                    <button type="button" class="chart-seg-btn active" data-chart-mode="both" onclick="DailySalesChart.setMode('both', this)">Omset &amp; Laba</button>
                    <button type="button" class="chart-seg-btn" data-chart-mode="revenue" onclick="DailySalesChart.setMode('revenue', this)">Omset</button>
                    <button type="button" class="chart-seg-btn" data-chart-mode="profit" onclick="DailySalesChart.setMode('profit', this)">Laba Kotor</button>
                </div>
            @endif
        </div>
        <div class="card-body">
            @php
                $dailyPoints = $report['daily_points'] ?? [];
                $daysCount = count($dailyPoints);
                $activeDays = collect($dailyPoints)->filter(fn ($dp) => $dp['revenue'] > 0)->count();
                $avgDailyRevenue = $daysCount > 0 ? round($report['total_revenue'] / $daysCount) : 0;
                $peakDay = collect($dailyPoints)->sortByDesc('revenue')->first();
            @endphp

            @if (empty($dailyPoints) || $report['total_revenue'] <= 0)
                <div style="text-align:center;padding:3rem 1rem;color:var(--text-muted);background:var(--bg-subtle);border:1px dashed var(--border);border-radius:var(--radius-md);">
                    <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="opacity:0.55;margin-bottom:0.5rem;">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <div style="font-weight:700;color:var(--text-main);">Belum ada data penjualan pada periode ini</div>
                    <div style="font-size:0.82rem;margin-top:0.25rem;">Grafik penjualan harian akan muncul otomatis setelah ada transaksi selesai.</div>
                </div>
            @else
                <div class="chart-legend" id="daily-sales-legend">
                    <span class="chart-legend-item" data-legend="revenue">
                        <span class="chart-legend-dot" style="background:var(--primary);"></span>
                        <span>Omset Penjualan</span>
                    </span>
                    <span class="chart-legend-item" data-legend="profit">
                        <span class="chart-legend-dot" style="background:var(--success);"></span>
                        <span>Laba Kotor</span>
                    </span>
                    <span class="chart-legend-item" data-legend="avg">
                        <span class="chart-legend-dash"></span>
                        <span>Rata-rata Harian</span>
                    </span>
                </div>

                <div class="chart-canvas-wrap" id="daily-sales-chart-wrap">
                    <svg id="daily-sales-svg" viewBox="0 0 700 245" style="width:100%;height:auto;display:block;overflow:visible;"></svg>
                    <div class="chart-tooltip" id="daily-sales-tooltip"></div>
                </div>

                <div class="chart-summary-strip">
                    <div class="chart-summary-item">
                        <div class="chart-summary-label">Hari Puncak Omset</div>
                        <div class="chart-summary-value" style="color:var(--primary);">
                            {{ $peakDay ? $peakDay['label'] . ' · Rp ' . number_format($peakDay['revenue'], 0, ',', '.') : '-' }}
                        </div>
                    </div>
                    <div class="chart-summary-item">
                        <div class="chart-summary-label">Rata-rata Omset / Hari</div>
                        <div class="chart-summary-value">
                            Rp {{ number_format($avgDailyRevenue, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="chart-summary-item">
                        <div class="chart-summary-label">Hari Aktif Berjualan</div>
                        <div class="chart-summary-value">
                            {{ $activeDays }} dari {{ $daysCount }} hari
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Transactions In Period Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Rincian Transaksi Pada Periode Terpilih ({{ $report['total_transactions'] }} Transaksi)</h2>
    </div>
    <div class="card-body" style="padding:0;">
        @if ($report['transactions']->isEmpty())
            <div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);">
                Tidak ada transaksi pada rentang tanggal ini.
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Tanggal & Waktu</th>
                            <th>Pelanggan</th>
                            <th>Metode</th>
                            <th style="text-align:right;">Subtotal</th>
                            <th style="text-align:right;">Diskon</th>
                            <th style="text-align:right;">Pajak</th>
                            <th style="text-align:right;">Total Modal</th>
                            <th style="text-align:right;">Grand Total</th>
                            <th style="text-align:right;">Keuntungan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['transactions'] as $tx)
                            <tr>
                                <td>
                                    <a href="{{ route('transactions.show', $tx) }}" style="font-family:monospace;font-weight:600;">
                                        {{ $tx->transaction_number }}
                                    </a>
                                </td>
                                <td style="font-size:0.8rem;color:var(--text-muted);">
                                    {{ $tx->transaction_date->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}
                                </td>
                                <td>{{ $tx->customer_name ?: '-' }}</td>
                                <td>{{ $tx->payment_method_label }}</td>
                                <td style="text-align:right;">Rp {{ number_format($tx->subtotal, 0, ',', '.') }}</td>
                                <td style="text-align:right;color:{{ $tx->discount_amount > 0 ? 'var(--danger)' : 'inherit' }};">
                                    {{ $tx->discount_amount > 0 ? '-Rp ' . number_format($tx->discount_amount, 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align:right;">
                                    {{ $tx->tax_amount > 0 ? 'Rp ' . number_format($tx->tax_amount, 0, ',', '.') : '-' }}
                                </td>
                                <td style="text-align:right;color:var(--text-muted);">
                                    Rp {{ number_format($tx->total_cost, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;font-weight:700;color:var(--primary);">
                                    Rp {{ number_format($tx->grand_total, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;font-weight:600;color:{{ $tx->estimated_gross_profit >= 0 ? 'var(--success)' : 'var(--danger)' }};">
                                    Rp {{ number_format($tx->estimated_gross_profit, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Capital Expenses In Period Table -->
<div class="card" style="margin-top:1.25rem;">
    <div class="card-header">
        <h2 class="card-title">Rincian Modal Dikeluarkan Pada Periode Terpilih ({{ $report['capital_expenses']->count() }} Catatan)</h2>
        <a href="{{ route('expenses.index', ['start_date' => $startDate, 'end_date' => $endDate]) }}" class="btn btn-outline btn-sm">Kelola / Tambah Modal</a>
    </div>
    <div class="card-body" style="padding:0;">
        @if ($report['capital_expenses']->isEmpty())
            <div style="text-align:center;padding:2rem 1rem;color:var(--text-muted);">
                Belum ada catatan modal keluar pada rentang tanggal ini.
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Metode</th>
                            <th style="text-align:right;">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['capital_expenses'] as $exp)
                            <tr>
                                <td style="font-size:0.85rem;color:var(--text-muted);">{{ $exp->expense_date->format('d/m/Y') }}</td>
                                <td><span class="badge {{ $exp->category_badge['class'] }}">{{ $exp->category_badge['label'] }}</span></td>
                                <td style="font-weight:600;">{{ $exp->title }}</td>
                                <td>{{ $exp->payment_method_label }}</td>
                                <td style="text-align:right;font-weight:700;color:var(--danger);">Rp {{ number_format($exp->amount, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
const DailySalesChart = (function() {
    const points = @json($report['daily_points'] ?? []);
    let currentMode = 'both';

    function formatCompactRupiah(val) {
        const num = Number(val) || 0;
        if (num === 0) return 'Rp 0';
        if (Math.abs(num) >= 1000000) {
            const jt = (num / 1000000).toFixed(num % 1000000 === 0 ? 0 : 1).replace('.', ',');
            return 'Rp ' + jt + 'jt';
        }
        if (Math.abs(num) >= 1000) {
            const rb = Math.round(num / 1000);
            return 'Rp ' + rb + 'rb';
        }
        return 'Rp ' + num;
    }

    function computeNiceMax(rawMax) {
        if (rawMax <= 0) return 100000;
        const exp = Math.pow(10, Math.floor(Math.log10(rawMax)));
        const frac = rawMax / exp;
        let nice = 10;
        if (frac <= 1.2) nice = 1.2;
        else if (frac <= 1.5) nice = 1.5;
        else if (frac <= 2) nice = 2;
        else if (frac <= 2.5) nice = 2.5;
        else if (frac <= 3) nice = 3;
        else if (frac <= 4) nice = 4;
        else if (frac <= 5) nice = 5;
        else if (frac <= 6) nice = 6;
        else if (frac <= 8) nice = 8;
        return Math.ceil(nice * exp);
    }

    function createSvgEl(tag, attrs = {}) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, String(v)));
        return el;
    }

    function updateLegend() {
        const revItem = document.querySelector('#daily-sales-legend [data-legend="revenue"]');
        const profitItem = document.querySelector('#daily-sales-legend [data-legend="profit"]');
        if (revItem) revItem.style.display = (currentMode === 'both' || currentMode === 'revenue') ? 'inline-flex' : 'none';
        if (profitItem) profitItem.style.display = (currentMode === 'both' || currentMode === 'profit') ? 'inline-flex' : 'none';
    }

    function showTooltip(event, point, wrapEl, tooltipEl) {
        if (!tooltipEl || !wrapEl) return;
        const rect = wrapEl.getBoundingClientRect();
        tooltipEl.innerHTML = `
            <div style="font-weight:700;color:#F8EFEA;margin-bottom:0.25rem;">${point.label} (${point.date})</div>
            <div style="display:flex;justify-content:space-between;gap:0.75rem;">
                <span style="color:#EEDCD6;">Omset:</span>
                <strong>${PetShop.formatRupiah(point.revenue)}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;gap:0.75rem;">
                <span style="color:#bbf7d0;">Laba Kotor:</span>
                <strong>${PetShop.formatRupiah(point.gross_profit)}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;gap:0.75rem;margin-top:0.2rem;padding-top:0.2rem;border-top:1px solid rgba(255,255,255,0.14);">
                <span style="color:#d6ccc7;">Transaksi:</span>
                <span>${point.count} transaksi</span>
            </div>
        `;

        tooltipEl.classList.add('visible');

        const tipW = tooltipEl.offsetWidth || 180;
        const tipH = tooltipEl.offsetHeight || 90;
        let left = event.clientX - rect.left + 12;
        let top = event.clientY - rect.top - tipH - 10;

        if (left + tipW > rect.width - 8) {
            left = Math.max(8, event.clientX - rect.left - tipW - 12);
        }
        if (top < 4) {
            top = Math.min(rect.height - tipH - 4, event.clientY - rect.top + 14);
        }

        tooltipEl.style.left = left + 'px';
        tooltipEl.style.top = top + 'px';
    }

    function hideTooltip(tooltipEl) {
        if (tooltipEl) tooltipEl.classList.remove('visible');
    }

    function render() {
        const svg = document.getElementById('daily-sales-svg');
        const wrapEl = document.getElementById('daily-sales-chart-wrap');
        const tooltipEl = document.getElementById('daily-sales-tooltip');
        if (!svg || !points.length) return;

        updateLegend();
        svg.innerHTML = '';

        const W = 700;
        const H = 245;
        const pad = { top: 20, right: 16, bottom: 34, left: 62 };
        const plotW = W - pad.left - pad.right;
        const plotH = H - pad.top - pad.bottom;

        // Definitions for smooth gradients
        const defs = createSvgEl('defs');
        const gradRev = createSvgEl('linearGradient', { id: 'gradRevenue', x1: '0', y1: '0', x2: '0', y2: '1' });
        gradRev.appendChild(createSvgEl('stop', { offset: '0%', 'stop-color': '#A36B5B' }));
        gradRev.appendChild(createSvgEl('stop', { offset: '100%', 'stop-color': '#7A4B3E' }));
        defs.appendChild(gradRev);

        const gradProf = createSvgEl('linearGradient', { id: 'gradProfit', x1: '0', y1: '0', x2: '0', y2: '1' });
        gradProf.appendChild(createSvgEl('stop', { offset: '0%', 'stop-color': '#22C55E' }));
        gradProf.appendChild(createSvgEl('stop', { offset: '100%', 'stop-color': '#15803D' }));
        defs.appendChild(gradProf);
        svg.appendChild(defs);

        // Compute scale
        let rawMax = 0;
        points.forEach(p => {
            if (currentMode === 'revenue') rawMax = Math.max(rawMax, Number(p.revenue) || 0);
            else if (currentMode === 'profit') rawMax = Math.max(rawMax, Math.max(0, Number(p.gross_profit) || 0));
            else rawMax = Math.max(rawMax, Number(p.revenue) || 0, Math.max(0, Number(p.gross_profit) || 0));
        });

        const yMax = computeNiceMax(rawMax);
        const tickCount = 4;

        // Horizontal Gridlines & Y-Axis Ticks
        for (let i = 0; i <= tickCount; i++) {
            const val = (yMax / tickCount) * i;
            const y = pad.top + plotH - (val / yMax) * plotH;

            svg.appendChild(createSvgEl('line', {
                x1: pad.left,
                y1: y,
                x2: W - pad.right,
                y2: y,
                stroke: i === 0 ? '#D5BEB3' : '#EFE5DF',
                'stroke-width': i === 0 ? 1.25 : 1,
                'stroke-dasharray': i === 0 ? '' : '3 3'
            }));

            const label = createSvgEl('text', {
                x: pad.left - 8,
                y: y + 4,
                'text-anchor': 'end',
                fill: '#7A655E',
                'font-size': '11',
                'font-weight': '600'
            });
            label.textContent = formatCompactRupiah(val);
            svg.appendChild(label);
        }

        // Average Reference Line
        const avgKey = currentMode === 'profit' ? 'gross_profit' : 'revenue';
        const avgVal = points.reduce((acc, p) => acc + Math.max(0, Number(p[avgKey]) || 0), 0) / points.length;
        if (avgVal > 0) {
            const avgY = pad.top + plotH - Math.min(1, avgVal / yMax) * plotH;
            svg.appendChild(createSvgEl('line', {
                x1: pad.left,
                y1: avgY,
                x2: W - pad.right,
                y2: avgY,
                stroke: '#C98A4B',
                'stroke-width': 1.5,
                'stroke-dasharray': '5 4'
            }));

            const avgBadgeBg = createSvgEl('rect', {
                x: W - pad.right - 92,
                y: Math.max(pad.top, avgY - 17),
                width: 90,
                height: 15,
                rx: 4,
                fill: '#FDF3E3',
                stroke: '#E5C392',
                'stroke-width': 0.8
            });
            svg.appendChild(avgBadgeBg);

            const avgLabel = createSvgEl('text', {
                x: W - pad.right - 47,
                y: Math.max(pad.top + 10.5, avgY - 6.5),
                'text-anchor': 'middle',
                fill: '#8B561B',
                'font-size': '9.5',
                'font-weight': '700'
            });
            avgLabel.textContent = 'Avg ' + formatCompactRupiah(avgVal);
            svg.appendChild(avgLabel);
        }

        // Bars Geometry
        const n = points.length;
        const slotW = plotW / n;
        const maxSingleBarW = currentMode === 'both' ? 22 : 34;
        const labelStep = n > 12 ? Math.ceil(n / 10) : 1;

        points.forEach((p, idx) => {
            const slotX = pad.left + idx * slotW;
            const centerX = slotX + slotW / 2;

            // Hover column group
            const colGroup = createSvgEl('g', { style: 'cursor:pointer;' });
            const hoverBg = createSvgEl('rect', {
                x: slotX + 2,
                y: pad.top,
                width: Math.max(6, slotW - 4),
                height: plotH,
                rx: 6,
                fill: 'rgba(145, 92, 77, 0)'
            });
            colGroup.appendChild(hoverBg);

            const revVal = Math.max(0, Number(p.revenue) || 0);
            const profVal = Math.max(0, Number(p.gross_profit) || 0);

            if (currentMode === 'both') {
                const gap = 3;
                const barW = Math.min(maxSingleBarW, Math.max(5, (slotW * 0.72 - gap) / 2));
                const groupW = barW * 2 + gap;
                const startBarX = centerX - groupW / 2;

                const revH = revVal > 0 ? Math.max(4, (revVal / yMax) * plotH) : 2;
                const profH = profVal > 0 ? Math.max(4, (profVal / yMax) * plotH) : 2;

                colGroup.appendChild(createSvgEl('rect', {
                    x: startBarX,
                    y: pad.top + plotH - revH,
                    width: barW,
                    height: revH,
                    rx: Math.min(4, barW / 2),
                    fill: revVal > 0 ? 'url(#gradRevenue)' : '#E5D2C9'
                }));

                colGroup.appendChild(createSvgEl('rect', {
                    x: startBarX + barW + gap,
                    y: pad.top + plotH - profH,
                    width: barW,
                    height: profH,
                    rx: Math.min(4, barW / 2),
                    fill: profVal > 0 ? 'url(#gradProfit)' : '#D7E7DC'
                }));
            } else {
                const metricVal = currentMode === 'profit' ? profVal : revVal;
                const barW = Math.min(maxSingleBarW, Math.max(8, slotW * 0.56));
                const barH = metricVal > 0 ? Math.max(4, (metricVal / yMax) * plotH) : 2;
                const fillGrad = currentMode === 'profit' ? 'url(#gradProfit)' : 'url(#gradRevenue)';

                colGroup.appendChild(createSvgEl('rect', {
                    x: centerX - barW / 2,
                    y: pad.top + plotH - barH,
                    width: barW,
                    height: barH,
                    rx: Math.min(5, barW / 2),
                    fill: metricVal > 0 ? fillGrad : '#E5D2C9'
                }));

                if (n <= 10 && metricVal > 0) {
                    const topText = createSvgEl('text', {
                        x: centerX,
                        y: pad.top + plotH - barH - 5,
                        'text-anchor': 'middle',
                        fill: '#382620',
                        'font-size': '10',
                        'font-weight': '700'
                    });
                    topText.textContent = formatCompactRupiah(metricVal);
                    colGroup.appendChild(topText);
                }
            }

            // X-axis label (thinned automatically on long ranges)
            if (idx % labelStep === 0 || idx === n - 1) {
                const xLabel = createSvgEl('text', {
                    x: centerX,
                    y: pad.top + plotH + 18,
                    'text-anchor': 'middle',
                    fill: '#7A655E',
                    'font-size': '10.5',
                    'font-weight': '600'
                });
                xLabel.textContent = p.label;
                colGroup.appendChild(xLabel);
            }

            colGroup.addEventListener('mouseenter', (e) => {
                hoverBg.setAttribute('fill', 'rgba(145, 92, 77, 0.08)');
                showTooltip(e, p, wrapEl, tooltipEl);
            });
            colGroup.addEventListener('mousemove', (e) => {
                showTooltip(e, p, wrapEl, tooltipEl);
            });
            colGroup.addEventListener('mouseleave', () => {
                hoverBg.setAttribute('fill', 'rgba(145, 92, 77, 0)');
                hideTooltip(tooltipEl);
            });

            svg.appendChild(colGroup);
        });
    }

    function setMode(mode, btn) {
        currentMode = mode;
        document.querySelectorAll('.chart-seg-btn').forEach(el => el.classList.remove('active'));
        if (btn) btn.classList.add('active');
        render();
    }

    document.addEventListener('DOMContentLoaded', render);

    return { setMode, render };
})();
</script>
@endpush
