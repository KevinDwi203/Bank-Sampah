<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-desktop-toggle" id="sidebarDesktopToggle" type="button" aria-label="Toggle Sidebar" title="Ciutkan / Lebarkan Sidebar">
            <svg viewBox="0 0 24 24" class="sidebar-toggle-chevron" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="2.5" fill="none" stroke="currentColor" stroke-width="2"/>
                <line x1="9" y1="4" x2="9" y2="20" stroke="currentColor" stroke-width="2"/>
            </svg>
        </button>
        <div>
            <h1>@yield('pageTitle', 'Dashboard')</h1>
            <p id="topbarDate">{{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
        </div>
    </div>
    <div class="topbar-right">
        <div class="topbar-date">
            🌱 Selamat datang, <strong>{{ auth()->user()->nama }}</strong>
        </div>
    </div>
</header>
