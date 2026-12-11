@extends('layouts.app')

@section('title', 'Modal & Pengeluaran Toko')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
            <span>Modal & Pengeluaran Toko</span>
        </h1>
        <p class="page-subtitle">Catat seluruh modal yang dikeluarkan: biaya operasional, belanja stok (kulakan), dan modal awal usaha.</p>
    </div>

    <div class="page-actions">
        <a href="{{ route('backup.export-csv', ['type' => 'expenses']) }}" class="btn btn-outline">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Ekspor CSV</span>
        </a>
        <button type="button" class="btn btn-primary btn-lg" onclick="PetShop.openModal('modal-add-expense')">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Catat Modal Dikeluarkan</span>
        </button>
    </div>
</div>

<!-- Summary Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Total Modal Dikeluarkan</div>
            <div class="stat-value">Rp {{ number_format($summary['total_capital_spent'], 0, ',', '.') }}</div>
            <div class="stat-desc">{{ $summary['count'] }} catatan pada periode ini</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon warning">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Biaya Operasional & Lain</div>
            <div class="stat-value" style="color:var(--warning);">Rp {{ number_format($summary['operational_expenses'], 0, ',', '.') }}</div>
            <div class="stat-desc">Mengurangi estimasi laba bersih</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon info">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Modal Belanja Stok (Kulakan)</div>
            <div class="stat-value">Rp {{ number_format($summary['stock_capital'], 0, ',', '.') }}</div>
            <div class="stat-desc">HPP barang dihitung saat terjual</div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon success">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
            </svg>
        </div>
        <div class="stat-info">
            <div class="stat-label">Modal Awal / Investasi Alat</div>
            <div class="stat-value">Rp {{ number_format($summary['initial_capital'], 0, ',', '.') }}</div>
            <div class="stat-desc">Modal usaha & perlengkapan</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body" style="padding:1rem;">
        <form method="GET" action="{{ route('expenses.index') }}" style="display:flex;flex-wrap:wrap;gap:0.75rem;align-items:flex-end;">
            <div style="flex:1;min-width:180px;">
                <label class="form-label">Cari Keterangan</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Cari nama modal / catatan...">
            </div>

            <div style="min-width:170px;">
                <label class="form-label">Kategori Modal</label>
                <select name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    <option value="operasional" {{ ($filters['category'] ?? '') === 'operasional' ? 'selected' : '' }}>Biaya Operasional</option>
                    <option value="kulakan" {{ ($filters['category'] ?? '') === 'kulakan' ? 'selected' : '' }}>Belanja Stok (Kulakan)</option>
                    <option value="modal_awal" {{ ($filters['category'] ?? '') === 'modal_awal' ? 'selected' : '' }}>Modal Awal / Alat</option>
                    <option value="lainnya" {{ ($filters['category'] ?? '') === 'lainnya' ? 'selected' : '' }}>Pengeluaran Lainnya</option>
                </select>
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="form-control">
            </div>

            <div style="min-width:140px;">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="form-control">
            </div>

            <div>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <a href="{{ route('expenses.index', ['start_date' => \Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d'), 'end_date' => \Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d')]) }}" class="btn btn-outline" style="margin-left:0.25rem;">Hari Ini</a>
                <a href="{{ route('expenses.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Expenses Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Modal yang Dikeluarkan</h2>
    </div>
    <div class="card-body" style="padding:0;">
        @if ($expenses->isEmpty())
            <div style="text-align:center;padding:3rem 1rem;color:var(--text-muted);">
                <p style="font-weight:600;font-size:1.05rem;">Belum ada catatan modal keluar pada periode ini.</p>
                <p style="font-size:0.85rem;margin-top:0.35rem;">Klik tombol <strong>"Catat Modal Dikeluarkan"</strong> untuk menambahkan modal awal, kulakan stok, atau biaya operasional.</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Metode Bayar</th>
                            <th style="text-align:right;">Nominal Modal</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $exp)
                            <tr>
                                <td style="white-space:nowrap;font-size:0.85rem;color:var(--text-muted);">
                                    {{ $exp->expense_date->format('d/m/Y') }}
                                </td>
                                <td>
                                    <span class="badge {{ $exp->category_badge['class'] }}">
                                        {{ $exp->category_badge['label'] }}
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight:600;color:var(--text-main);">{{ $exp->title }}</div>
                                    @if ($exp->notes)
                                        <div style="font-size:0.75rem;color:var(--text-muted);">{{ $exp->notes }}</div>
                                    @endif
                                </td>
                                <td>{{ $exp->payment_method_label }}</td>
                                <td style="text-align:right;font-weight:700;color:var(--danger);">
                                    Rp {{ number_format($exp->amount, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:0.35rem;">
                                        <button type="button" class="btn btn-outline btn-sm"
                                                onclick="openEditExpenseModal({{ \Illuminate\Support\Js::from([
                                                    'id' => $exp->id,
                                                    'expense_date' => $exp->expense_date->format('Y-m-d'),
                                                    'category' => $exp->category,
                                                    'title' => $exp->title,
                                                    'amount' => (float) $exp->amount,
                                                    'payment_method' => $exp->payment_method,
                                                    'notes' => $exp->notes ?? '',
                                                    'update_url' => route('expenses.update', $exp),
                                                ]) }})">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('expenses.destroy', $exp) }}"
                                              onsubmit="return confirm('Hapus catatan modal [{{ $exp->title }}]?')"
                                              style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);" title="Hapus">✕</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:1rem 1.25rem;">
                {{ $expenses->links() }}
            </div>
        @endif
    </div>
</div>

<!-- MODAL: Add Capital Expense -->
<div class="modal-backdrop" id="modal-add-expense">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('expenses.store') }}">
            @csrf
            <div class="modal-header">
                <h3 class="modal-title">Catat Modal yang Dikeluarkan</h3>
                <button type="button" class="modal-close" data-dismiss="modal">✕</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Tanggal</label>
                        <input type="date" name="expense_date" class="form-control" value="{{ \Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Kategori Modal / Biaya</label>
                        <select name="category" class="form-select" required>
                            <option value="operasional">Biaya Operasional (Listrik, Gaji, Kemasan)</option>
                            <option value="kulakan">Modal Belanja Stok (Kulakan Barang)</option>
                            <option value="modal_awal">Modal Awal / Investasi Alat</option>
                            <option value="lainnya">Pengeluaran Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required">Nama / Keterangan Modal</label>
                    <input type="text" name="title" class="form-control" placeholder="Contoh: Kulakan Pakan Kucing, Listrik Toko, Plastik Kemasan" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Nominal Modal Dikeluarkan (Rp)</label>
                        <input type="number" name="amount" class="form-control" min="1" step="500" placeholder="Contoh: 150000" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Metode Pembayaran</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Tambahan</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Detail supplier, nomor nota, atau keterangan lain..."></textarea>
                </div>

                <div class="alert alert-info" style="font-size:0.8rem;margin-bottom:0;">
                    <strong>Info Perhitungan:</strong> Kategori <em>Biaya Operasional</em> & <em>Pengeluaran Lainnya</em> otomatis mengurangi <strong>Estimasi Keuntungan Bersih</strong> pada Dashboard & Laporan. Kategori <em>Belanja Stok</em> dicatat sebagai arus modal pembelian barang (HPP barang dihitung saat terjual di kasir).
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Modal Keluar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: Edit Capital Expense -->
<div class="modal-backdrop" id="modal-edit-expense">
    <div class="modal-dialog">
        <form method="POST" id="form-edit-expense" action="">
            @csrf
            @method('PUT')
            <div class="modal-header">
                <h3 class="modal-title">Edit Catatan Modal Keluar</h3>
                <button type="button" class="modal-close" data-dismiss="modal">✕</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Tanggal</label>
                        <input type="date" name="expense_date" id="edit-expense-date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Kategori Modal / Biaya</label>
                        <select name="category" id="edit-expense-category" class="form-select" required>
                            <option value="operasional">Biaya Operasional</option>
                            <option value="kulakan">Modal Belanja Stok (Kulakan)</option>
                            <option value="modal_awal">Modal Awal / Investasi Alat</option>
                            <option value="lainnya">Pengeluaran Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label required">Nama / Keterangan Modal</label>
                    <input type="text" name="title" id="edit-expense-title" class="form-control" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">Nominal Modal Dikeluarkan (Rp)</label>
                        <input type="number" name="amount" id="edit-expense-amount" class="form-control" min="1" step="500" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">Metode Pembayaran</label>
                        <select name="payment_method" id="edit-expense-method" class="form-select" required>
                            <option value="cash">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan Tambahan</label>
                    <textarea name="notes" id="edit-expense-notes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditExpenseModal(data) {
        document.getElementById('form-edit-expense').action = data.update_url;
        document.getElementById('edit-expense-date').value = data.expense_date;
        document.getElementById('edit-expense-category').value = data.category;
        document.getElementById('edit-expense-title').value = data.title;
        document.getElementById('edit-expense-amount').value = data.amount;
        document.getElementById('edit-expense-method').value = data.payment_method;
        document.getElementById('edit-expense-notes').value = data.notes || '';
        PetShop.openModal('modal-edit-expense');
    }
</script>
@endpush
