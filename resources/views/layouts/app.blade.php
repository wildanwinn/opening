<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Monitoring') — OPENING</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script>
        (function () {
            var tema = localStorage.getItem('tema') || 'light';
            document.documentElement.setAttribute('data-tema', tema);
        })();
    </script>

    <style>
        /* Kerangka struktural minimal; semua token warna & tipografi diatur di merahputih.css */
        * { box-sizing: border-box; }
        body.bg-app { min-height: 100vh; margin: 0; background: var(--bg-app); color: var(--teks); }
        .app-shell { display: flex; min-height: 100vh; background: var(--bg-app); }
        .sidebar-gelap {
            width: 280px; min-width: 280px; height: 100vh; height: 100dvh;
            margin: 0; padding: 1.5rem 1rem; background: var(--bg-panel);
            display: flex; flex-direction: column; position: sticky; top: 0;
            align-self: flex-start; max-height: 100vh; max-height: 100dvh;
            z-index: 1050; transition: width .22s ease, min-width .22s ease; overflow: visible;
        }
        .sidebar-gelap.collapsed { width: 80px; min-width: 80px; padding-left: .5rem; padding-right: .5rem; }
        .sidebar-scroll { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow-y: auto; overflow-x: hidden; }
        .sidebar-scroll > * { flex-shrink: 0; }
        .nav-gelap { list-style: none; padding: 0; margin: 0; }
        .nav-gelap a { text-decoration: none; }
        .tombol-collapse {
            position: absolute; top: 24px; right: -12px; width: 28px; height: 28px;
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            cursor: pointer; z-index: 100;
        }
        .sidebar-gelap.collapsed .tombol-collapse { transform: rotate(180deg); }
        .konten-gelap { flex: 1; min-width: 0; padding: 20px 28px; background: var(--bg-app); }
        @media (max-width: 767.98px) {
            .sidebar-gelap {
                width: 280px; min-width: 280px; height: 100vh; height: 100dvh;
                position: fixed; left: -300px; top: 0; bottom: 0; z-index: 1050;
                transition: left .22s ease;
            }
            .sidebar-gelap.show { left: 0; }
            .tombol-collapse { display: none; }
            .konten-gelap { padding: 14px 16px 24px; }
            #overlay { display: none; position: fixed; inset: 0; background: rgba(15, 10, 11, .52); z-index: 1040; }
            #overlay.show { display: block; }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/merahputih.css') }}?v={{ @filemtime(public_path('css/merahputih.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/desain-hero.css') }}?v={{ @filemtime(public_path('css/desain-hero.css')) }}">
    @stack('head')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="@auth bg-app @endauth @guest bg-login @endguest">

@auth
<div class="app-shell">

    <nav id="sidebar" class="sidebar-gelap" aria-label="Navigasi utama">
        <div class="tombol-collapse d-none d-md-flex" onclick="toggleCollapse()" role="button" tabindex="0" aria-label="Lipat atau buka sidebar">
            <i class="bi bi-chevron-left"></i>
        </div>

        <div class="sidebar-scroll">
            <a href="{{ route('dashboard') }}" class="sidebar-brand-minimal">
                <div class="brand-dot"><i class="bi bi-diagram-3-fill"></i></div>
                <div class="brand-info">
                    <span class="brand-name">OPENING</span>
                    <span class="brand-sub">Operasional Provisioning</span>
                </div>
            </a>

            <div class="grup-label">Utama</div>
            <ul class="nav-gelap">
                <li>
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard.harian') }}" class="{{ request()->routeIs('dashboard.harian*') ? 'active' : '' }}">
                        <i class="bi bi-activity"></i> <span>Dashboard Harian</span>
                    </a>
                </li>
            </ul>

            <div class="grup-label">Operasional</div>
            <ul class="nav-gelap">
                <li>
                    <a href="{{ route('monitoring.index') }}" class="{{ request()->routeIs('monitoring.index') ? 'active' : '' }}">
                        <i class="bi bi-clipboard-data"></i> <span>Data Monitoring</span>
                    </a>
                </li>
                @if(in_array(auth()->user()->role, ['admin', 'hd'], true))
                    <li>
                        <a href="{{ route('loker.index') }}" class="{{ request()->routeIs('loker.*') ? 'active' : '' }}">
                            <i class="bi bi-inboxes"></i> <span>Loker</span>
                        </a>
                    </li>
                    @php
                        $jmlValidasiNav = \App\Models\Monitoring::where('tahap', 'validasi')
                            ->whereNotNull('kendala_dinyatakan_pada')
                            ->when(! auth()->user()->isAdmin(), fn ($q) => $q->where(fn ($w) => $w
                                ->where('diambil_oleh', auth()->id())
                                ->orWhereNull('diambil_oleh')))
                            ->count();
                    @endphp
                    <li>
                        <a href="{{ route('validasi.index') }}" class="nav-link-badge {{ request()->routeIs('validasi.*') ? 'active' : '' }}">
                            <i class="bi bi-check2-square"></i>
                            <span>Validasi</span>
                            @if($jmlValidasiNav > 0)<b class="nav-badge" aria-label="{{ $jmlValidasiNav }} antrean">{{ $jmlValidasiNav > 99 ? '99+' : $jmlValidasiNav }}</b>@endif
                        </a>
                    </li>
                @endif
                @if(in_array(auth()->user()->role, ['admin', 'corlap'], true))
                    <li>
                        <a href="{{ route('corlap.index') }}" class="{{ request()->routeIs('corlap.*') ? 'active' : '' }}">
                            <i class="bi bi-shield-check"></i> <span>Verifikasi Kendala</span>
                        </a>
                    </li>
                @endif
            </ul>

            @if(auth()->user()->isAdmin())
                <div class="grup-label">Master Data</div>
                <ul class="nav-gelap">
                    {{-- MENU DATA ODP SUDAH DIHAPUS DI SINI --}}
                    <li><a href="{{ route('monitoring.upload') }}" class="{{ request()->routeIs('monitoring.upload') ? 'active' : '' }}"><i class="bi bi-cloud-arrow-up"></i> <span>Upload Data</span></a></li>
                </ul>

                <div class="grup-label">Pengaturan</div>
                <ul class="nav-gelap">
                    <li><a href="{{ route('user.index') }}" class="{{ request()->routeIs('user.*', 'teknisi.*', 'session.*') ? 'active' : '' }}"><i class="bi bi-person-badge"></i> <span>Manajemen User</span></a></li>
                </ul>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="tombol-logout-gelap w-100 mt-3" type="submit">
                    <i class="bi bi-box-arrow-left"></i> <span>Logout</span>
                </button>
            </form>
        </div>
    </nav>

    <div id="overlay" onclick="toggleSidebar()"></div>

    <div class="konten-gelap">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <button type="button" class="btn btn-sm d-md-none btn-outline-secondary" onclick="toggleSidebar()" aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i> Menu
            </button>
            <div class="ms-auto d-flex align-items-center gap-2">
                <div class="chip-user" title="NIK {{ auth()->user()->nik }}">
                    <div class="avatar-user">{{ strtoupper(substr(auth()->user()->nama, 0, 1)) }}</div>
                    <div class="d-none d-sm-block">
                        <div class="nama">{{ auth()->user()->nama }}</div>
                        <div class="peran">{{ strtoupper(auth()->user()->role) }}</div>
                    </div>
                </div>
                <button type="button" class="tombol-tema" onclick="toggleTema()" title="Ganti tema" aria-label="Ganti tema terang atau gelap">
                    <i class="bi" id="ikonTema"></i>
                </button>
            </div>
        </div>

        @if(session('sukses')) <div class="alert alert-success">{{ session('sukses') }}</div> @endif
        @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

        @yield('konten')
    </div>
</div>
@else
    @yield('konten')
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function() {
        var sidebar = document.getElementById('sidebar');
        if (sidebar && localStorage.getItem('sidebar_collapsed') === 'true') {
            sidebar.classList.add('collapsed');
        }
    })();

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
        document.getElementById('overlay').classList.toggle('show');
    }

    function toggleCollapse() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('collapsed');
        localStorage.setItem('sidebar_collapsed', sidebar.classList.contains('collapsed'));
    }

    function updateIkonTema() {
        const tema = document.documentElement.getAttribute('data-tema');
        const ikon = document.getElementById('ikonTema');
        if (ikon) {
            ikon.className = tema === 'light' ? 'bi bi-moon-stars-fill' : 'bi bi-sun-fill';
        }
    }

    function toggleTema() {
        const sekarang = document.documentElement.getAttribute('data-tema');
        const baru = sekarang === 'light' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-tema', baru);
        localStorage.setItem('tema', baru);
        updateIkonTema();
    }
    updateIkonTema();
</script>
<script>
    document.querySelectorAll('.nav-gelap a').forEach(function (a) {
        var s = a.querySelector('span');
        if (s) a.title = s.textContent.trim();
    });
</script>
@stack('skrip')
@include('partials.loading-global')
</body>
</html>
