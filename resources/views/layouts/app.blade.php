<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'RuangKas UMKM')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --hijau: #36764B;
            --pink: #E8B3BC;
            --cream: #F5F5EA;
            --gelap: #263A2D;
            --abu: #778078;
        }

        body {
            background:
                radial-gradient(circle at 84% 12%, rgba(232, 179, 188, 0.42), transparent 22rem),
                radial-gradient(circle at 52% 86%, rgba(54, 118, 75, 0.11), transparent 24rem),
                linear-gradient(145deg, #fafaf2 0%, var(--cream) 100%);
            color: var(--gelap);
            font-family: 'Segoe UI', sans-serif;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 250px;
            padding: 25px 18px;
            background:
                linear-gradient(180deg, rgba(54, 118, 75, 0.96), rgba(40, 92, 57, 0.92));
            border-right: 1px solid rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            box-shadow: 16px 0 40px rgba(38, 58, 45, 0.08);
            color: white;
            display: flex;
            flex-direction: column;
            z-index: 1030;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 5px 10px 30px;
            color: white;
            text-decoration: none;
        }

        .brand-mark {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            flex: 0 0 44px;
            border-radius: 14px;
            color: var(--gelap);
            background: var(--pink);
            box-shadow: 0 8px 18px rgba(38, 58, 45, 0.20);
        }

        .brand-mark i {
            font-size: 23px;
        }

        .brand-copy {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .brand-name {
            font-size: 21px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .brand-name span {
            color: var(--pink);
        }

        .brand-caption {
            margin-top: 5px;
            color: #d6e4d8;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
        }

        .mobile-brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .mobile-brand .brand-mark {
            width: 40px;
            height: 40px;
            flex-basis: 40px;
            border-radius: 12px;
        }

        .mobile-brand .brand-name {
            font-size: 19px;
        }

        .mobile-brand .brand-caption {
            color: #dce9df;
        }

        .menu-label {
            padding: 0 13px;
            margin-bottom: 12px;
            color: #d6e4d8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 14px;
            margin-bottom: 7px;
            color: #e5eee6;
            border-radius: 10px;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar .nav-link i {
            font-size: 18px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: var(--gelap);
            background: var(--pink);
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 18px;
            border-top: 1px solid #ffffff35;
        }

        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            padding: 10px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.10);
        }

        .sidebar-user .avatar {
            flex: 0 0 38px;
        }

        .sidebar-user-name {
            color: white;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.2;
        }

        .sidebar-user-role {
            color: #d6e4d8;
            font-size: 10px;
        }

        /* AREA UTAMA */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: rgba(245, 245, 234, 0.32);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        .topbar {
            min-height: 105px;
            padding: 18px 30px;
            background: transparent;
        }

        .topbar-welcome {
            width: auto;
            text-align: left;
        }

        .page-content {
            flex: 1;
            padding: 30px;
        }

        .page-footer {
            padding: 18px 30px;
            color: var(--abu);
            background: rgba(255, 255, 255, 0.58);
            border-top: 1px solid rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            font-size: 12px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--hijau);
            background: var(--pink);
            border-radius: 50%;
            font-weight: 700;
        }

        /* RESPONSIVE */
        @media (max-width: 991px) {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
            }

            .page-content {
                padding: 22px 16px;
            }

            .topbar {
                min-height: 96px;
                padding: 14px 18px;
            }

            .topbar-welcome {
                max-width: calc(100vw - 78px);
            }

            .topbar-welcome h3 {
                font-size: 1.25rem;
            }

            .topbar-welcome p {
                font-size: 0.82rem;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

{{-- SIDEBAR DESKTOP --}}
<aside class="sidebar d-none d-lg-flex">
    <a href="{{ url('/beranda') }}" class="brand">
        <span class="brand-mark" aria-hidden="true">
            <i class="bi bi-wallet2"></i>
        </span>
        <span class="brand-copy">
            <span class="brand-name">RuangKas<span>.</span></span>
        </span>
    </a>

    <div class="menu-label">Menu Utama</div>

    <nav class="nav flex-column">
        <a href="{{ url('/beranda') }}"
           class="nav-link {{ request()->is('beranda') ? 'active' : '' }}">
            <i class="bi bi-grid"></i> Beranda
        </a>

        <a href="{{ url('/history') }}"
           class="nav-link {{ request()->is('history*') ? 'active' : '' }}">
            <i class="bi bi-clock-history"></i> History
        </a>

        <a href="{{ url('/keuangan') }}"
           class="nav-link {{ request()->is('keuangan*') ? 'active' : '' }}">
            <i class="bi bi-wallet2"></i> Keuangan
        </a>

        <a href="{{ url('/traffic') }}"
           class="nav-link {{ request()->is('traffic*') ? 'active' : '' }}">
            <i class="bi bi-graph-up-arrow"></i> Traffic
        </a>

        <a href="{{ url('/profil') }}"
           class="nav-link {{ request()->is('profil*') ? 'active' : '' }}">
            <i class="bi bi-person"></i> Profil
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-user">
            <div class="avatar">
                {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
            </div>
            <div>
                <div class="sidebar-user-name">
                    {{ auth()->user()->name ?? 'Pengguna' }}
                </div>
                <div class="sidebar-user-role">Pengguna</div>
            </div>
        </div>

        <form action="{{ url('/logout') }}" method="POST">
            @csrf
            <button type="submit" class="nav-link border-0 bg-transparent w-100 text-start">
                <i class="bi bi-box-arrow-left"></i> Logout
            </button>
        </form>
    </div>
</aside>

{{-- AREA DASHBOARD --}}
<div class="main-content">

    {{-- NAVBAR --}}
    <nav class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-outline-success d-lg-none"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="topbar-welcome">
                @hasSection('topbar-welcome')
                    @yield('topbar-welcome')
                @endif
            </div>
        </div>

        <div></div>
    </nav>

    {{-- SIDEBAR MOBILE --}}
    <div class="offcanvas offcanvas-start text-white"
         tabindex="-1" id="mobileSidebar"
         style="background:rgba(54,118,75,.92);width:270px;backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border-right:1px solid rgba(255,255,255,.22)">

        <div class="offcanvas-header">
            <div class="mobile-brand">
                <span class="brand-mark" aria-hidden="true">
                    <i class="bi bi-wallet2"></i>
                </span>
                <span class="brand-copy">
                    <span class="brand-name">RuangKas<span style="color:#E8B3BC">.</span></span>
                </span>
            </div>
            <button type="button" class="btn-close btn-close-white"
                    data-bs-dismiss="offcanvas"></button>
        </div>

        <div class="offcanvas-body">
            <div class="menu-label">Menu Utama</div>

            <nav class="nav flex-column">
                <a href="{{ url('/beranda') }}" class="nav-link text-white">
                    <i class="bi bi-grid me-2"></i> Beranda
                </a>
                <a href="{{ url('/history') }}" class="nav-link text-white">
                    <i class="bi bi-clock-history me-2"></i> History
                </a>
                <a href="{{ url('/keuangan') }}" class="nav-link text-white">
                    <i class="bi bi-wallet2 me-2"></i> Keuangan
                </a>
                <a href="{{ url('/traffic') }}" class="nav-link text-white">
                    <i class="bi bi-graph-up-arrow me-2"></i> Traffic
                </a>
                <a href="{{ url('/profil') }}" class="nav-link text-white">
                    <i class="bi bi-person me-2"></i> Profil
                </a>

                <div class="sidebar-user mt-3">
                    <div class="avatar">
                        {{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}
                    </div>
                    <div>
                        <div class="sidebar-user-name">
                            {{ auth()->user()->name ?? 'Pengguna' }}
                        </div>
                        <div class="sidebar-user-role">Pengguna</div>
                    </div>
                </div>

                <form action="{{ url('/logout') }}" method="POST" class="mt-3">
                    @csrf
                    <button class="btn text-white text-start w-100">
                        <i class="bi bi-box-arrow-left me-2"></i> Logout
                    </button>
                </form>
            </nav>
        </div>
    </div>

    {{-- KONTEN HALAMAN --}}
    <main class="page-content">
        @yield('content')
    </main>

    {{-- FOOTER --}}
    <footer class="page-footer d-flex justify-content-between flex-wrap gap-2">
        <span>© {{ date('Y') }} RuangKas UMKM</span>
        <span>Kelola keuangan usaha lebih terarah.</span>
    </footer>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>

@stack('scripts')

</body>
</html>
