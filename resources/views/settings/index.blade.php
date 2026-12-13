@extends('layouts.app')

@section('title', 'Pengaturan Toko')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
            </svg>
            <span>Pengaturan Toko & Kasir</span>
        </h1>
        <p class="page-subtitle">Sesuaikan identitas pet shop, format struk printer thermal, dan konfigurasi pajak lokal.</p>
    </div>
</div>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <div class="card-header">
        <h2 class="card-title">Konfigurasi Toko Lokal</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
            @csrf

            <!-- Identitas Toko -->
            <div style="font-size:0.95rem;font-weight:700;color:var(--primary);margin-bottom:0.85rem;border-bottom:1px solid var(--border-light);padding-bottom:0.4rem;">
                Identitas Toko Pet Shop
            </div>

            <div class="form-group">
                <label class="form-label required">Nama Toko</label>
                <input type="text" name="store_name" class="form-control" 
                       value="{{ old('store_name', $settings['store_name'] ?? 'Aurora Vetcare') }}" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="store_phone" class="form-control" 
                           value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" placeholder="0812-3456-7890">
                </div>
                <div class="form-group">
                    <label class="form-label">Email Kontak</label>
                    <input type="email" name="store_email" class="form-control" 
                           value="{{ old('store_email', $settings['store_email'] ?? '') }}" placeholder="petshop@local.pos">
                </div>
            </div>

            <!-- Struk & Printer Thermal -->
            <div style="font-size:0.95rem;font-weight:700;color:var(--primary);margin:1.5rem 0 0.85rem 0;border-bottom:1px solid var(--border-light);padding-bottom:0.4rem;">
                Struk & Format Thermal Printer
            </div>

            <div class="form-group">
                <label class="form-label required">Ukuran Kertas Thermal Struk</label>
                <div style="display:flex;gap:1.5rem;">
                    <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                        <input type="radio" name="receipt_paper_size" value="58mm" 
                               {{ ($settings['receipt_paper_size'] ?? '58mm') === '58mm' ? 'checked' : '' }}>
                        <span>58mm (Standar printer POS kecil / Bluetooth)</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:0.4rem;cursor:pointer;">
                        <input type="radio" name="receipt_paper_size" value="80mm" 
                               {{ ($settings['receipt_paper_size'] ?? '') === '80mm' ? 'checked' : '' }}>
                        <span>80mm (Printer thermal besar)</span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Pesan Catatan Kaki Struk (Footer Nota)</label>
                <textarea name="receipt_footer" class="form-control" rows="3">{{ old('receipt_footer', $settings['receipt_footer'] ?? '') }}</textarea>
                <span class="form-text">Pesan ucapan terima kasih atau ketentuan garansi pada bagian bawah struk.</span>
            </div>

            <!-- Alat Printer Thermal (ESC/POS) -->
            <div style="background:var(--bg-subtle);border:1px solid var(--border-light);border-radius:var(--radius-md);padding:1rem;margin-top:1rem;">
                <div style="font-weight:700;font-size:0.9rem;margin-bottom:0.75rem;color:var(--text-main);">
                    Integrasi Alat Printer Thermal (ESC/POS Langsung)
                </div>

                @php
                    $printerMode = old('thermal_printer_mode', $settings['thermal_printer_mode'] ?? 'browser');
                    $selectedPrinter = old('thermal_printer_name', $settings['thermal_printer_name'] ?? '');
                @endphp

                <div class="form-group">
                    <label class="form-label">Metode Cetak Struk</label>
                    <select name="thermal_printer_mode" id="thermal_printer_mode" class="form-select" onchange="toggleThermalModeFields()">
                        <option value="browser" {{ $printerMode === 'browser' ? 'selected' : '' }}>Dialog Cetak Standar (PDF / Print Dialog)</option>
                        <option value="windows_raw" {{ $printerMode === 'windows_raw' ? 'selected' : '' }}>Printer Thermal Windows (USB / Bluetooth - ESC/POS Langsung)</option>
                        <option value="network" {{ $printerMode === 'network' ? 'selected' : '' }}>Printer Thermal Jaringan LAN / WiFi (TCP Port 9100)</option>
                    </select>
                </div>

                <div class="form-group" id="thermal-windows-fields" style="{{ $printerMode === 'windows_raw' ? '' : 'display:none;' }}">
                    <label class="form-label">Pilih Printer Thermal Windows Terinstal</label>
                    <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
                        <select name="thermal_printer_name" id="thermal_printer_name" class="form-select" style="flex:1;min-width:220px;">
                            <option value="">-- Pilih Printer Thermal --</option>
                            @foreach ($installedPrinters as $printer)
                                <option value="{{ $printer }}" {{ $selectedPrinter === $printer ? 'selected' : '' }}>{{ $printer }}</option>
                            @endforeach
                            @if ($selectedPrinter !== '' && !in_array($selectedPrinter, $installedPrinters, true))
                                <option value="{{ $selectedPrinter }}" selected>{{ $selectedPrinter }} (Tersimpan)</option>
                            @endif
                        </select>
                        <button type="button" class="btn btn-outline btn-sm" onclick="refreshInstalledPrinters()">Segarkan Printer</button>
                    </div>
                    <span class="form-text">Pastikan driver printer thermal (58mm/80mm) sudah terpasang di Windows.</span>
                </div>

                <div class="form-row" id="thermal-network-fields" style="{{ $printerMode === 'network' ? '' : 'display:none;' }}">
                    <div class="form-group">
                        <label class="form-label">Alamat IP Printer Thermal</label>
                        <input type="text" name="thermal_printer_host" class="form-control"
                               value="{{ old('thermal_printer_host', $settings['thermal_printer_host'] ?? '') }}"
                               placeholder="192.168.1.100">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Port TCP</label>
                        <input type="number" name="thermal_printer_port" class="form-control"
                               value="{{ old('thermal_printer_port', $settings['thermal_printer_port'] ?? '9100') }}"
                               min="1" max="65535">
                    </div>
                </div>

                <div class="form-row" id="thermal-hardware-options" style="{{ $printerMode !== 'browser' ? '' : 'display:none;' }}">
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                            <input type="hidden" name="thermal_auto_cut" value="0">
                            <input type="checkbox" name="thermal_auto_cut" value="1"
                                   {{ old('thermal_auto_cut', $settings['thermal_auto_cut'] ?? '1') === '1' ? 'checked' : '' }}>
                            <span>Potong kertas otomatis (Auto Cut)</span>
                        </label>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label style="display:flex;align-items:center;gap:0.5rem;cursor:pointer;">
                            <input type="hidden" name="thermal_open_drawer" value="0">
                            <input type="checkbox" name="thermal_open_drawer" value="1"
                                   {{ old('thermal_open_drawer', $settings['thermal_open_drawer'] ?? '0') === '1' ? 'checked' : '' }}>
                            <span>Buka laci kasir otomatis (Cash Drawer)</span>
                        </label>
                    </div>
                </div>

                <div style="margin-top:0.85rem;display:flex;align-items:center;gap:0.75rem;flex-wrap:wrap;">
                    <button type="button" class="btn btn-outline btn-sm" id="btn-test-thermal" onclick="sendThermalTestPrint()">
                        Tes Cetak Printer Thermal
                    </button>
                    <span class="form-text" style="margin:0;">Simpan pengaturan terlebih dahulu sebelum menjalankan tes cetak.</span>
                </div>
            </div>

            <!-- Pajak & Mata Uang -->
            <div style="font-size:0.95rem;font-weight:700;color:var(--primary);margin:1.5rem 0 0.85rem 0;border-bottom:1px solid var(--border-light);padding-bottom:0.4rem;">
                Pajak Penjualan & Format Regional
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Status Pajak Penjualan (PPN)</label>
                    <label style="display:flex;align-items:center;gap:0.5rem;margin-top:0.4rem;cursor:pointer;">
                        <input type="hidden" name="tax_enabled" value="0">
                        <input type="checkbox" name="tax_enabled" value="1" 
                               {{ ($settings['tax_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                        <span style="font-weight:600;">Aktifkan perhitungan pajak di kasir</span>
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label">Persentase Pajak (%)</label>
                    <input type="number" name="tax_percentage" class="form-control" 
                           value="{{ old('tax_percentage', $settings['tax_percentage'] ?? 0) }}" min="0" max="100" step="0.1">
                    <span class="form-text">Isi 0 jika toko tidak memungut pajak.</span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Simbol Mata Uang</label>
                    <input type="text" name="currency" class="form-control" 
                           value="{{ old('currency', $settings['currency'] ?? 'Rp') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Zona Waktu (Timezone)</label>
                    <input type="text" name="timezone" class="form-control" 
                           value="{{ old('timezone', $settings['timezone'] ?? 'Asia/Jakarta') }}" readonly>
                    <span class="form-text">Waktu Indonesia Barat (WIB).</span>
                </div>
            </div>

            <!-- Pengaturan Dasar Operasional & Stok -->
            <div style="font-size:0.95rem;font-weight:700;color:var(--primary);margin:1.5rem 0 0.85rem 0;border-bottom:1px solid var(--border-light);padding-bottom:0.4rem;">
                Pengaturan Dasar Stok & Modal Usaha
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Batas Stok Menipis Default</label>
                    <input type="number" name="default_min_stock" class="form-control"
                           value="{{ old('default_min_stock', $settings['default_min_stock'] ?? 5) }}" min="0" max="10000">
                    <span class="form-text">Nilai default batas stok menipis saat menambah produk baru.</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Modal Awal Usaha / Referensi (Rp)</label>
                    <input type="number" name="initial_capital" class="form-control"
                           value="{{ old('initial_capital', $settings['initial_capital'] ?? 0) }}" min="0" step="1000">
                    <span class="form-text">Catatan referensi modal awal keseluruhan toko.</span>
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--border-light);">
                <button type="submit" class="btn btn-primary btn-lg">Simpan Pengaturan Toko</button>
            </div>
        </form>
    </div>
</div>

<!-- Keamanan & Ubah PIN Akses -->
<div class="card" style="max-width: 800px; margin: 2rem auto 0 auto;">
    <div class="card-header">
        <h2 class="card-title" style="display:flex;align-items:center;gap:0.5rem;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <span>Keamanan & PIN Akses Menu (4 Digit)</span>
        </h2>
    </div>
    <div class="card-body">
        <p style="color: var(--text-muted); font-size: 0.875rem; line-height: 1.5; margin-bottom: 1.15rem;">
            PIN 4 digit digunakan untuk mengunci akses menu Produk, Kategori, Stok, Modal, Layanan, Laporan, Pengaturan, dan Backup.
        </p>

        <form method="POST" action="{{ route('settings.update-pin') }}" autocomplete="off">
            @csrf

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label required" for="current_pin">PIN Saat Ini (4 Digit)</label>
                    <input type="password" name="current_pin" id="current_pin" class="form-control pin-numeric-only"
                           inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" required autocomplete="off">
                    @error('current_pin')
                        <span class="form-text" style="color:var(--danger);font-weight:600;">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label required" for="new_pin">PIN Baru (4 Digit)</label>
                    <input type="password" name="new_pin" id="new_pin" class="form-control pin-numeric-only"
                           inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" required autocomplete="new-password">
                    @error('new_pin')
                        <span class="form-text" style="color:var(--danger);font-weight:600;">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group" style="max-width: 380px;">
                <label class="form-label required" for="new_pin_confirmation">Konfirmasi PIN Baru</label>
                <input type="password" name="new_pin_confirmation" id="new_pin_confirmation" class="form-control pin-numeric-only"
                       inputmode="numeric" maxlength="4" pattern="\d{4}" placeholder="••••" required autocomplete="new-password">
                @error('new_pin_confirmation')
                    <span class="form-text" style="color:var(--danger);font-weight:600;">{{ $message }}</span>
                @enderror
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border-light);">
                <button type="submit" class="btn btn-primary">Simpan PIN Baru</button>
            </div>
        </form>
    </div>
</div>

<!-- Danger Zone: Reset Transaksi Kasir -->
<div class="card" style="max-width: 800px; margin: 2rem auto 0 auto; border: 1px solid #fecaca; background: #fff;">
    <div class="card-header" style="background: #fef2f2; border-bottom: 1px solid #fee2e2;">
        <h2 class="card-title" style="color: var(--danger); font-size: 1.1rem; display: flex; align-items: center; gap: 0.5rem;">
            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>Zona Khusus: Reset Riwayat Transaksi</span>
        </h2>
    </div>
    <div class="card-body">
        <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.5; margin-bottom: 1.25rem;">
            Fitur ini akan menghapus <strong>seluruh data transaksi kasir, item penjualan, dan mereset nomor urut nota kembali ke 1</strong>. Data master seperti katalog produk, kategori, layanan jasa, dan pengaturan toko akan tetap aman.
        </p>
        <form method="POST" action="{{ route('settings.clear-transactions') }}" 
              onsubmit="return confirm('PERINGATAN: Apakah Anda benar-benar yakin ingin menghapus SELURUH riwayat transaksi kasir? Tindakan ini tidak dapat dibatalkan!');">
            @csrf
            <button type="submit" class="btn btn-danger">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
                <span>Kosongkan Seluruh Riwayat Transaksi</span>
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleThermalModeFields() {
        const mode = document.getElementById('thermal_printer_mode')?.value || 'browser';
        const winFields = document.getElementById('thermal-windows-fields');
        const netFields = document.getElementById('thermal-network-fields');
        const hwOpts = document.getElementById('thermal-hardware-options');

        if (winFields) winFields.style.display = mode === 'windows_raw' ? 'block' : 'none';
        if (netFields) netFields.style.display = mode === 'network' ? 'grid' : 'none';
        if (hwOpts) hwOpts.style.display = mode !== 'browser' ? 'grid' : 'none';
    }

    async function refreshInstalledPrinters() {
        const selectEl = document.getElementById('thermal_printer_name');
        if (!selectEl) return;

        const currentVal = selectEl.value;
        try {
            const response = await fetch(@js(route('settings.printers')), {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (!data.success) throw new Error('Gagal memuat daftar printer.');

            selectEl.innerHTML = '<option value="">-- Pilih Printer Thermal --</option>';
            (data.printers || []).forEach(name => {
                const opt = document.createElement('option');
                opt.value = name;
                opt.textContent = name;
                if (name === currentVal) opt.selected = true;
                selectEl.appendChild(opt);
            });

            if (currentVal && !(data.printers || []).includes(currentVal)) {
                const opt = document.createElement('option');
                opt.value = currentVal;
                opt.textContent = currentVal + ' (Tersimpan)';
                opt.selected = true;
                selectEl.appendChild(opt);
            }

            PetShop.toast('Daftar printer Windows berhasil diperbarui (' + (data.printers || []).length + ' printer).', 'success');
        } catch (err) {
            PetShop.toast('Gagal menyegarkan daftar printer: ' + err.message, 'error');
        }
    }

    async function sendThermalTestPrint() {
        const btn = document.getElementById('btn-test-thermal');
        if (btn) btn.disabled = true;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await fetch(@js(route('settings.test-printer')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || ''
                }
            });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Tes cetak gagal.');
            }
            PetShop.toast(data.message || 'Tes cetak berhasil dikirim.', 'success');
        } catch (err) {
            PetShop.toast(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    document.querySelectorAll('.pin-numeric-only').forEach((input) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '').slice(0, 4);
        });
    });
</script>
@endpush
