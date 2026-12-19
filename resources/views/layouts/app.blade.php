<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, viewport-fit=cover" />
    <title>@yield('title', 'Pisang Blenger POS')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom-theme.css') }}">
    <style>
        /* Penyesuaian agar template mobile Finapp nyaman dilihat di layar laptop saat demo */
        @media (min-width: 768px) {
            #appCapsule, .appHeader, .appBottomMenu {
                max-width: 1024px;
                margin-left: auto;
                margin-right: auto;
            }
            .appHeader, .appBottomMenu {
                left: 0;
                right: 0;
            }
        }
    </style>
</head>
<body>
    <!-- App Header -->
    <div class="appHeader bg-primary text-light">
        <div class="left">
            @yield('header-left')
        </div>
        <div class="pageTitle">
            @yield('page-title', 'Pisang Blenger')
        </div>
        <div class="right">
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="headerButton text-light border-0 bg-transparent" title="Keluar" onclick="return confirm('Yakin ingin keluar?')">
                    <ion-icon name="log-out-outline"></ion-icon>
                </button>
            </form>
        </div>
    </div>
    <!-- * App Header -->

    <!-- App Capsule -->
    <div id="appCapsule">
        <div class="section mt-2">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show mb-2" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show mb-2" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>

        @yield('content')
    </div>
    <!-- * App Capsule -->

    <!-- App Bottom Menu (Navigasi Otomatis Beda Role) -->
    <div class="appBottomMenu">
        <a href="{{ route('dashboard') }}" class="item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <div class="col">
                <ion-icon name="pie-chart-outline"></ion-icon>
                <strong>Dashboard</strong>
            </div>
        </a>

        @if(auth()->user()->isOwner())
            {{-- Menu Khusus Owner --}}
            <a href="{{ route('users.index') }}" class="item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="people-outline"></ion-icon>
                    <strong>Pengguna</strong>
                </div>
            </a>
<<<<<<< HEAD
            <a href="#" class="item" onclick="alert('Modul Menu & Resep Beloman')">
=======
            <a href="{{ route('menus.index') }}" class="item {{ request()->routeIs('menus.*') ? 'active' : '' }}">
>>>>>>> rafif
                <div class="col">
                    <ion-icon name="fast-food-outline"></ion-icon>
                    <strong>Menu</strong>
                </div>
            </a>
            <a href="{{ route('ingredients.index') }}" class="item {{ request()->routeIs('ingredients.*', 'stock-opnames.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="cube-outline"></ion-icon>
                    <strong>Bahan & Channel</strong>
                </div>
            </a>
<<<<<<< HEAD
            <a href="#" class="item" onclick="alert('Modul Laporan & Export Beloman')">
=======
            <a href="{{ route('master.channel-payment.index') }}" class="item {{ request()->routeIs('master.channel-payment.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="options-outline"></ion-icon>
                    <strong>Channel & Bayar</strong>
                </div>
            </a>
            <a href="{{ route('reports.index') }}" class="item {{ request()->routeIs('reports.*') ? 'active' : '' }}">
>>>>>>> rafif
                <div class="col">
                    <ion-icon name="document-text-outline"></ion-icon>
                    <strong>Laporan</strong>
                </div>
            </a>
        @else
            {{-- Menu Khusus Crew Outlet --}}
<<<<<<< HEAD
            <a href="#" class="item" onclick="alert('Modul Kasir POS Beloman')">
=======
            <a href="{{ route('pos.create') }}" class="item {{ request()->routeIs('pos.*') ? 'active' : '' }}">
>>>>>>> rafif
                <div class="col">
                    <ion-icon name="cart-outline"></ion-icon>
                    <strong>Kasir POS</strong>
                </div>
            </a>
<<<<<<< HEAD
=======
            <a href="{{ route('transactions.index') }}" class="item {{ request()->routeIs('transactions.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="receipt-outline"></ion-icon>
                    <strong>Antrean</strong>
                </div>
            </a>
>>>>>>> rafif
            <a href="{{ route('ingredients.index') }}" class="item {{ request()->routeIs('ingredients.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="cube-outline"></ion-icon>
                    <strong>Bahan</strong>
                </div>
            </a>
            <a href="{{ route('stock-opnames.create') }}" class="item {{ request()->routeIs('stock-opnames.*') ? 'active' : '' }}">
                <div class="col">
                    <ion-icon name="clipboard-outline"></ion-icon>
                    <strong>Stock Opname</strong>
                </div>
            </a>
        @endif
    </div>
    <!-- * App Bottom Menu -->

    <script src="{{ asset('assets/js/lib/bootstrap.bundle.min.js') }}"></script>
    <script type="module" src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@7.1.0/dist/ionicons/ionicons.js"></script>
    <script src="{{ asset('assets/js/base.js') }}"></script>
    @stack('scripts')
</body>
</html>