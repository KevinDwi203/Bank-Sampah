<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            @php($logoPath = Setting::get('logo_path'))
            <div class="logo-icon" @if ($logoPath) style="background:#fff; overflow:hidden; padding:3px;" @endif>
                @if ($logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath))
                    <img src="{{ asset('storage/' . $logoPath) }}?v={{ \Illuminate\Support\Facades\Storage::disk('public')->lastModified($logoPath) }}"
                         alt="Logo" style="width:100%; height:100%; object-fit:contain;">
                @else
                    ♻️
                @endif
            </div>
            <div class="logo-text">
                <h2>{{ Setting::get('nama_utama', 'Bank Sampah') }}</h2>
                <span>{{ Setting::get('subjudul', 'Hijau Lestari') }}</span>
            </div>
        </div>
        <button class="sidebar-desktop-toggle" id="sidebarDesktopToggle" type="button" aria-label="Toggle Sidebar" title="Ciutkan / Lebarkan Sidebar">
            <svg viewBox="0 0 24 24" class="sidebar-toggle-chevron" aria-hidden="true">
                <path d="M15 19l-7-7 7-7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>

    <div class="sidebar-user">
        <div class="user-avatar">👤</div>
        <div class="user-info">
            <h4><a href="{{ route('profile') }}" style="color:inherit; text-decoration:none;" title="Profil saya">{{ auth()->user()->nama }}</a></h4>
            <span>{{ auth()->user()->role }}</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        @if (auth()->user()->isNasabah())
            <p class="nav-section-title">Menu</p>
            <li class="nav-item {{ request()->routeIs('akun.saya') ? 'active' : '' }}">
                <a href="{{ route('akun.saya') }}" title="Dashboard">
                    <span class="nav-icon">🏠</span> <span>Dashboard</span>
                </a>
            </li>
        @endif

        @can('Petugas')
        <p class="nav-section-title">Menu Utama</p>
        <li class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a href="{{ route('dashboard') }}" title="Dashboard"><span class="nav-icon">🏠</span> <span>Dashboard</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('riwayat.create') ? 'active' : '' }}">
            <a href="{{ route('riwayat.create') }}" title="Setor Sampah"><span class="nav-icon">📦</span> <span>Setor Sampah</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('nasabah.*') ? 'active' : '' }}">
            <a href="{{ route('nasabah.index') }}" title="Data Nasabah"><span class="nav-icon">👥</span> <span>Data Nasabah</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('riwayat.*') && !request()->routeIs('riwayat.create') ? 'active' : '' }}">
            <a href="{{ route('riwayat.index') }}" title="Riwayat Transaksi"><span class="nav-icon">📋</span> <span>Riwayat Transaksi</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('arus-kas.*') ? 'active' : '' }}">
            <a href="{{ route('arus-kas.index') }}" title="Arus Kas"><span class="nav-icon">💵</span> <span>Arus Kas</span></a>
        </li>
        @endcan

        @can('Administrator')
        <p class="nav-section-title">Keuangan</p>
        <li class="nav-item {{ request()->routeIs('tabungan.*') ? 'active' : '' }}">
            <a href="{{ route('tabungan.index') }}" title="Tabungan"><span class="nav-icon">💰</span> <span>Tabungan</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('penarikan.*') ? 'active' : '' }}">
            <a href="{{ route('penarikan.index') }}" title="Transaksi Penarikan"><span class="nav-icon">🏧</span> <span>Transaksi</span></a>
        </li>

        <p class="nav-section-title">Laporan</p>
        <li class="nav-item {{ request()->routeIs('laporan.index') || request()->routeIs('laporan.create') || request()->routeIs('laporan.edit') || request()->routeIs('laporan.show') ? 'active' : '' }}">
            <a href="{{ route('laporan.index') }}" title="Laporan Manual"><span class="nav-icon">📊</span> <span>Laporan Manual</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('laporan.semua-bulan') ? 'active' : '' }}">
            <a href="{{ route('laporan.semua-bulan') }}" title="Rekap Semua Bulan"><span class="nav-icon">📅</span> <span>Rekap Semua Bulan</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('jenis-sampah.*') ? 'active' : '' }}">
            <a href="{{ route('jenis-sampah.index') }}" title="Harga Sampah"><span class="nav-icon">🏷️</span> <span>Harga Sampah</span></a>
        </li>

        <p class="nav-section-title">Sistem</p>
        <li class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
            <a href="{{ route('users.index') }}" title="Pengguna"><span class="nav-icon">🔑</span> <span>Pengguna</span></a>
        </li>
        <li class="nav-item {{ request()->routeIs('setting.*') ? 'active' : '' }}">
            <a href="{{ route('setting.index') }}" title="Pengaturan"><span class="nav-icon">⚙️</span> <span>Pengaturan</span></a>
        </li>
        @endcan
    </nav>

    <div class="sidebar-footer">
        <a href="#" onclick="event.preventDefault(); document.getElementById('logoutForm').submit();" title="Keluar">
            <span class="nav-icon">🚪</span> <span>Keluar</span>
        </a>
        <form id="logoutForm" action="{{ route('logout') }}" method="POST" style="display:none;">
            @csrf
        </form>
    </div>
</aside>

<!-- Sidebar Toggle Button (Mobile) -->
<button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
    ☰
</button>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>