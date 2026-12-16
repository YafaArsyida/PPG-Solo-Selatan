<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <title>@yield('title', 'Portal Generus') | TemanGenerus</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal Generus TemanGenerus" />
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.ico') }}">

    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app.min.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/custom.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        body.portal-body {
            background-color: #f4f7fb;
            color: #212529;
            padding-bottom: 4.75rem;
        }

        .portal-top-header {
            background-color: #fff;
            border-bottom: 1px solid #e9eef5;
        }

        .portal-brand-logo {
            height: 28px;
            width: auto;
        }

        .portal-nav-link {
            border-radius: 999px;
            color: #6c757d;
            font-weight: 500;
            padding: .45rem .9rem;
            text-decoration: none;
        }

        .portal-nav-link:hover,
        .portal-nav-link.active {
            background-color: rgba(13, 110, 253, .1);
            color: #0d6efd;
        }

        .portal-bottom-nav {
            background-color: #fff;
            border-top: 1px solid #e9eef5;
            bottom: 0;
            box-shadow: 0 -4px 16px rgba(15, 23, 42, .06);
            left: 0;
            padding-bottom: env(safe-area-inset-bottom);
            position: fixed;
            right: 0;
            z-index: 1030;
        }

        .portal-bottom-nav a {
            color: #8a94a6;
            font-size: .7rem;
            line-height: 1.1;
            text-decoration: none;
        }

        .portal-bottom-nav a i {
            display: block;
            font-size: 1.25rem;
            margin-bottom: .2rem;
        }

        .portal-bottom-nav a.active {
            color: #0d6efd;
        }

        .avatar-initial {
            align-items: center;
            background-color: rgba(13, 110, 253, .12);
            border-radius: 50%;
            color: #0d6efd;
            display: inline-flex;
            font-weight: 600;
            height: 38px;
            justify-content: center;
            width: 38px;
        }

        @media (min-width: 768px) {
            body.portal-body {
                padding-bottom: 0;
            }
        }
    </style>

    @livewireStyles
</head>

<body class="portal-body">
    @php
        $portalUser = Auth::user();
        $portalGenerus = $portalUser ? $portalUser->generus : null;
        $portalName = $portalGenerus->nama_generus ?? ($portalUser->nama ?? 'Generus');
        $portalInitial = strtoupper(substr($portalName, 0, 1)) ?: 'G';
        $isInvalidAccountPage = request()->routeIs('generus.akun-tidak-valid');
    @endphp

    <header class="portal-top-header sticky-top">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between gap-2 py-2">
                <a href="{{ route('generus.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
                    <img src="{{ asset('assets/images/logo-sm.png') }}" alt="TemanGenerus" class="portal-brand-logo">
                    <span class="d-none d-sm-inline">
                        <span class="d-block fw-bold text-dark lh-1">TemanGenerus</span>
                        <span class="d-block text-muted fs-12">Portal Generus</span>
                    </span>
                </a>

                <div class="d-flex align-items-center gap-2">
                    <div class="text-end d-none d-sm-block">
                        <div class="fw-semibold fs-13 text-dark">{{ $portalName }}</div>
                        <div class="text-muted fs-12">{{ $portalUser->username ?? '-' }}</div>
                    </div>
                    <div class="avatar-initial">{{ $portalInitial }}</div>

                    <form id="portal-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                        @csrf
                    </form>
                    <button type="submit" form="portal-logout-form"
                        class="btn btn-light border btn-sm rounded-pill px-3">
                        <i class="ri-logout-box-r-line"></i>
                        <span class="d-none d-sm-inline ms-1">Keluar</span>
                    </button>
                </div>
            </div>

            @unless($isInvalidAccountPage)
            <nav class="d-none d-md-flex gap-1 pb-2">
                <a href="{{ route('generus.dashboard') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.dashboard') ? 'active' : '' }}">
                    <i class="ri-home-5-line me-1"></i>Beranda
                </a>
                <a href="{{ route('generus.riwayat') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.riwayat*') ? 'active' : '' }}">
                    <i class="ri-history-line me-1"></i>Riwayat Presensi
                </a>
                <a href="{{ route('generus.scan') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.scan') ? 'active' : '' }}">
                    <i class="ri-qr-scan-2-line me-1"></i>Scan Presensi
                </a>
                <a href="{{ route('generus.profil') }}"
                    class="portal-nav-link {{ request()->routeIs('generus.profil') ? 'active' : '' }}">
                    <i class="ri-user-3-line me-1"></i>Profil
                </a>
            </nav>
            @endunless
        </div>
    </header>

    <main class="container py-3 py-md-4">
        @yield('content')
    </main>

    <footer class="container pb-4 text-center">
        <small class="text-muted">
            &copy; {{ now()->year }} TemanGenerus
        </small>
    </footer>

    @unless($isInvalidAccountPage)
    <nav class="portal-bottom-nav d-md-none">
        <div class="d-flex">
            <a href="{{ route('generus.dashboard') }}"
                class="flex-fill text-center py-2 {{ request()->routeIs('generus.dashboard') ? 'active' : '' }}">
                <i class="ri-home-5-line"></i>
                Beranda
            </a>
            <a href="{{ route('generus.riwayat') }}"
                class="flex-fill text-center py-2 {{ request()->routeIs('generus.riwayat*') ? 'active' : '' }}">
                <i class="ri-history-line"></i>
                Riwayat
            </a>
            <a href="{{ route('generus.scan') }}"
                class="flex-fill text-center py-2 {{ request()->routeIs('generus.scan') ? 'active' : '' }}">
                <i class="ri-qr-scan-2-line"></i>
                Scan
            </a>
            <a href="{{ route('generus.profil') }}"
                class="flex-fill text-center py-2 {{ request()->routeIs('generus.profil') ? 'active' : '' }}">
                <i class="ri-user-3-line"></i>
                Profil
            </a>
        </div>
    </nav>
    @endunless

    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    @livewireScripts
</body>

</html>
