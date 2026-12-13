<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kasir Pet Shop Desktop') - {{ \App\Models\Setting::get('store_name', 'Aurora Vetcare') }}</title>

    <!-- Favicon & Brand Icons (100% Local) -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">

    <!-- 100% Local Offline CSS Stylesheet (Zero CDN) -->
    <link rel="stylesheet" href="{{ asset('css/petshop-ui.css') }}">
    @stack('styles')
</head>
<body>
    <div class="app-container">
        <!-- Mobile / Compact Drawer Backdrop -->
        <div class="sidebar-backdrop" id="sidebar-backdrop" onclick="toggleFloatingSidebar(false)"></div>

        <!-- Floating Sidebar Navigation -->
        <aside class="app-sidebar" id="app-sidebar">
            <div class="sidebar-brand">
                <a href="{{ route('pos.index') }}" style="display:flex;align-items:center;gap:0.65rem;color:#ffffff;text-decoration:none;min-width:0;flex:1;">
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Aurora Vetcare" style="height:36px;width:36px;border-radius:10px;object-fit:cover;background:#FEFDF9;box-shadow:0 2px 6px rgba(0,0,0,0.18);flex-shrink:0;" />
                    <div class="sidebar-brand-text">
                        <span class="sidebar-brand-name">{{ \App\Models\Setting::get('store_name', 'Aurora Vetcare') }}</span>
                        <span class="sidebar-brand-sub">Kasir &amp; Klinik</span>
                    </div>
                </a>
                <button type="button" class="sidebar-close-btn" onclick="toggleFloatingSidebar(false)" aria-label="Tutup Menu">✕</button>
            </div>

            <nav class="sidebar-nav">
                <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    <span>Kasir</span>
                </a>
                <a href="{{ route('dashboard.index') }}" class="nav-link {{ request()->routeIs('dashboard.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                        <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
                <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    </svg>
                    <span>Produk</span>
                </a>
                <a href="{{ route('categories.index') }}" class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                    </svg>
                    <span>Kategori</span>
                </a>
                <a href="{{ route('inventory.index') }}" class="nav-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>
                    </svg>
                    <span>Stok</span>
                </a>
                <a href="{{ route('expenses.index') }}" class="nav-link {{ request()->routeIs('expenses.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                    <span>Modal</span>
                </a>
                <a href="{{ route('services.index') }}" class="nav-link {{ request()->routeIs('services.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/>
                        <line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/>
                        <line x1="8.12" y1="8.12" x2="12" y2="12"/>
                    </svg>
                    <span>Layanan</span>
                </a>
                <a href="{{ route('transactions.index') }}" class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                    </svg>
                    <span>Transaksi</span>
                </a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="14"/>
                    </svg>
                    <span>Laporan</span>
                </a>
                <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span>Pengaturan</span>
                </a>
                <a href="{{ route('backup.index') }}" class="nav-link {{ request()->routeIs('backup.*') ? 'active' : '' }}">
                    <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                        <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                    </svg>
                    <span>Backup</span>
                </a>
                <div style="margin-top:auto;padding-top:0.5rem;border-top:1px solid var(--border-light);">
                    <form method="POST" action="{{ route('pin.reset') }}" onsubmit="return confirm('Yakin ingin mereset PIN akses kembali ke PIN default?');">
                        @csrf
                        <button type="submit" class="nav-link nav-link-reset">
                            <svg width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path d="M3 3v5h5"/>
                            </svg>
                            <span>Reset PIN</span>
                        </button>
                    </form>
                </div>
            </nav>
        </aside>

        <div class="app-content-wrapper">
            <!-- Compact Header for Narrow Windows -->
            <div class="mobile-topbar">
                <div style="display:flex;align-items:center;gap:0.65rem;min-width:0;">
                    <button type="button" class="mobile-menu-btn" onclick="toggleFloatingSidebar(true)" aria-label="Buka Menu">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <img src="{{ asset('images/logo-icon.png') }}" alt="Logo Aurora Vetcare" style="height:30px;width:30px;border-radius:8px;object-fit:cover;background:#FEFDF9;flex-shrink:0;" />
                    <span style="font-weight:700;font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ \App\Models\Setting::get('store_name', 'Aurora Vetcare') }}</span>
                </div>
                <a href="{{ route('pos.index') }}" class="btn btn-sm" style="background:rgba(255,255,255,0.22);color:#fff;border:1px solid rgba(255,255,255,0.35);">Kasir</a>
            </div>

        <!-- Flash Messages -->
        @if (session('success'))
            <div style="padding:0.75rem 1.25rem 0 1.25rem;">
                <div class="alert alert-success">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="modal-close" onclick="this.parentElement.remove()">✕</button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div style="padding:0.75rem 1.25rem 0 1.25rem;">
                <div class="alert alert-danger">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="modal-close" onclick="this.parentElement.remove()">✕</button>
                </div>
            </div>
        @endif

        @if ($errors->any() && ! \Illuminate\Support\Facades\View::hasSection('suppress_top_errors'))
            <div style="padding:0.75rem 1.25rem 0 1.25rem;">
                <div class="alert alert-danger">
                    <div>
                        <strong>Periksa kembali data Anda:</strong>
                        <ul style="margin-top:0.35rem;padding-left:1.25rem;">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" class="modal-close" onclick="this.parentElement.remove()">✕</button>
                </div>
            </div>
        @endif

        <!-- Main Body Content -->
        <main class="app-main @yield('main_class')">
            @yield('content')
        </main>
        </div>
    </div>

    <!-- 100% Local Offline JavaScript Utilities (Zero CDN) -->
    <script src="{{ asset('js/petshop-app.js') }}"></script>
    <script>
        function toggleFloatingSidebar(forceOpen) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : !sidebar.classList.contains('open');
            sidebar.classList.toggle('open', shouldOpen);
            backdrop.classList.toggle('show', shouldOpen);
        }
    </script>
    @stack('scripts')
</body>
</html>
