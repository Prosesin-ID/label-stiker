<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') - {{ $brandName }}</title>

    <link
        rel="icon"
        href="{{ $brandFaviconDataUri ?: asset('favicon.ico') }}"
    >

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    <style>

        /*
        |--------------------------------------------------------------------------
        | MASTER STOCK SUBMENU
        |--------------------------------------------------------------------------
        */

        .master-stock-nav {
            width: 100%;
            min-width: 0;
        }

        .master-stock-nav > summary {
            cursor: pointer;
            list-style: none;
            user-select: none;
        }

        .master-stock-nav > summary::-webkit-details-marker {
            display: none;
        }

        .master-stock-nav > summary::marker {
            content: '';
        }

        .master-stock-menu-text {
            flex: 1;
            min-width: 0;
        }

        .master-stock-arrow {
            display: inline-block;
            margin-left: auto;
            font-size: 12px;
            transition: transform .2s ease;
        }

        .master-stock-nav[open] .master-stock-arrow {
            transform: rotate(180deg);
        }

        .master-stock-submenu {
            padding-left: 12px;
            margin-left: 14px;
            margin-top: 4px;
            margin-bottom: 7px;
            border-left: 1px solid rgba(148, 163, 184, .25);
        }

        .master-stock-submenu .nav-item {
            min-height: 37px;
            font-size: 12px;
            padding-top: 9px;
            padding-bottom: 9px;
        }

        .master-stock-submenu-icon {
            font-size: 8px;
            flex-shrink: 0;
            opacity: .8;
        }

    </style>

</head>

<body>

<div class="app-shell">

    <aside class="sidebar" id="sidebar">

        <a
            class="brand"
            href="{{ url(auth()->user()->homePath()) }}"
        >
            <span
                class="brand-mark {{ $brandLogoDataUri ? 'has-image' : '' }}"
            >
                @if($brandLogoDataUri)

                    <img
                        src="{{ $brandLogoDataUri }}"
                        alt="{{ $brandName }}"
                    >

                @else

                    {{ strtoupper(mb_substr($brandName, 0, 1)) }}

                @endif

            </span>

            <span>

                <strong>{{ $brandName }}</strong>

                <small>Barcode workspace</small>

            </span>

        </a>

        <nav class="nav-list" aria-label="Navigasi utama">

            <p class="nav-label">Workspace</p>

            {{-- DASHBOARD --}}

            @if(auth()->user()->canAccess('dashboard.view'))

                <a
                    href="{{ route('dashboard') }}"
                    class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#8962;</span>

                    Dashboard

                </a>

            @endif

            {{--
            |--------------------------------------------------------------------------
            | MASTER STOCK
            |--------------------------------------------------------------------------
            |
            | Menu laporan persediaan:
            | - Semua Stok
            | - Stock Normal
            | - Stock Consignment WAF
            |
            | Tidak mengubah transaksi persediaan.
            |--------------------------------------------------------------------------
            --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                @php

                    $masterStockActive =
                        request()->routeIs('master-stock.*');

                    $activeStockReport =
                        request()->query('report') ?: 'all';

                @endphp

                <details
                    class="master-stock-nav"
                    @if($masterStockActive) open @endif
                >

                    <summary
                        class="nav-item {{ $masterStockActive ? 'active' : '' }}"
                    >

                        <span class="nav-icon">&#9638;</span>

                        <span class="master-stock-menu-text">

                            Master Stock

                        </span>

                        <span class="master-stock-arrow">

                            &#9662;

                        </span>

                    </summary>

                    <div class="master-stock-submenu">

                        {{-- SEMUA STOK --}}

                        <a
                            href="{{ route('master-stock.index') }}"
                            class="nav-item {{
                                $masterStockActive &&
                                $activeStockReport === 'all'
                                    ? 'active'
                                    : ''
                            }}"
                        >

                            <span class="master-stock-submenu-icon">

                                &#9679;

                            </span>

                            Semua Stok

                        </a>

                        {{-- STOCK NORMAL --}}

                        <a
                            href="{{ route('master-stock.index', [
                                'report' => 'normal'
                            ]) }}"
                            class="nav-item {{
                                $masterStockActive &&
                                $activeStockReport === 'normal'
                                    ? 'active'
                                    : ''
                            }}"
                        >

                            <span class="master-stock-submenu-icon">

                                &#9679;

                            </span>

                            Stock Normal

                        </a>

                        {{-- STOCK CONSIGNMENT WAF --}}

                        <a
                            href="{{ route('master-stock.index', [
                                'report' => 'consignment_waf'
                            ]) }}"
                            class="nav-item {{
                                $masterStockActive &&
                                $activeStockReport === 'consignment_waf'
                                    ? 'active'
                                    : ''
                            }}"
                        >

                            <span class="master-stock-submenu-icon">

                                &#9679;

                            </span>

                            Stock Consignment WAF

                        </a>

                    </div>

                </details>

            @endif

            {{-- STOCK MASUK --}}

            @if(auth()->user()->canAccess('inventory.stock_in'))

                <a
                    href="{{ route('stock.in.create') }}"
                    class="nav-item {{ request()->routeIs('stock.in.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#8595;</span>

                    Stock masuk

                </a>

            @endif

            {{-- STOCK KELUAR --}}

            @if(auth()->user()->canAccess('inventory.stock_out'))

                <a
                    href="{{ route('stock.out.create') }}"
                    class="nav-item {{ request()->routeIs('stock.out.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#8593;</span>

                    Stock keluar

                </a>

            @endif

            {{-- LABEL BARCODE --}}

            @if(auth()->user()->canAccess('labels.create'))

                <a
                    href="{{ route('labels.create') }}"
                    class="nav-item {{ request()->routeIs('labels.create', 'labels.show') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9635;</span>

                    Label barcode

                </a>

            @endif

            {{-- BULK PRINT --}}

            @if(auth()->user()->canAccess('labels.view'))

                <a
                    href="{{ route('labels.index') }}"
                    class="nav-item {{ request()->routeIs('labels.index') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9638;</span>

                    Bulk print

                </a>

            @endif

            {{-- DELIVERY ORDER --}}

            @if(auth()->user()->canAccess('delivery_orders.view'))

                <a
                    href="{{ route('delivery-orders.index') }}"
                    class="nav-item {{ request()->routeIs('delivery-orders.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9636;</span>

                    Delivery order

                </a>

            @endif

            {{-- INVENTORY --}}

            @if(auth()->user()->canAccess('products.view'))

                <a
                    href="{{ route('products.index') }}"
                    class="nav-item {{ request()->routeIs('products.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9671;</span>

                    Inventory

                </a>

            @endif

            {{-- KATEGORI PRODUK --}}

            @if(auth()->user()->canAccess('products.view'))

                <a
                    href="{{ route('product-categories.index') }}"
                    class="nav-item {{ request()->routeIs('product-categories.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9639;</span>

                    Kategori produk

                </a>

            @endif

            {{-- MASTER GUDANG --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('warehouses.index') }}"
                    class="nav-item {{ request()->routeIs('warehouses.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9637;</span>

                    Master gudang

                </a>

            @endif

            {{-- MASTER EKSPEDISI --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('expeditions.index') }}"
                    class="nav-item {{ request()->routeIs('expeditions.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9992;</span>

                    Master Ekspedisi

                </a>

            @endif

            {{-- PEMBELIAN & BIAYA: SATU MENU --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('operational-masters.index') }}"
                    class="nav-item {{ request()->routeIs('operational-masters.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9783;</span>

                    Pembelian & Biaya

                </a>

            @endif

            {{-- STOCK CONSIGNMENT CUSTOMER --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('consignment-customer.index') }}"
                    class="nav-item {{ request()->routeIs('consignment-customer.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#8644;</span>

                    Stock Consignment Gudang Customer

                </a>

            @endif

            {{--
            |--------------------------------------------------------------------------
            | OUTSTANDING PARTS
            |--------------------------------------------------------------------------
            | Monitoring permintaan parts customer:
            | - Normal
            | - Consignment
            |
            | Menampilkan:
            | - Qty Requested
            | - Qty Supplied
            | - Qty Outstanding
            | - Status Pending / Partial / Completed
            |--------------------------------------------------------------------------
            --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('outstanding-parts.index') }}"
                    class="nav-item {{ request()->routeIs('outstanding-parts.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9636;</span>

                    Outstanding Parts

                </a>

            @endif

            {{--
            |--------------------------------------------------------------------------
            | OUTSTANDING DELIVERY ORDER
            |--------------------------------------------------------------------------
            | Monitoring pengembalian dokumen DO asli.
            |
            | Menampilkan:
            | - DO belum dicatat status dokumennya
            | - DO asli belum kembali ke kantor
            | - DO asli sudah diterima kantor
            | - Histori pengembalian dokumen
            |
            | Tidak mengubah transaksi pengiriman atau stok.
            |--------------------------------------------------------------------------
            --}}

            @if(auth()->user()->canAccess('inventory.manage'))

                <a
                    href="{{ route('outstanding-dos.index') }}"
                    class="nav-item {{ request()->routeIs('outstanding-dos.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9637;</span>

                    Outstanding DO

                </a>

            @endif

            {{-- PENGATURAN --}}

            @if(auth()->user()->canAccess('branding.manage'))

                <a
                    href="{{ route('settings.edit') }}"
                    class="nav-item {{ request()->routeIs('settings.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9881;</span>

                    Pengaturan

                </a>

            @endif

            {{-- ADMINISTRASI --}}

            @if(auth()->user()->isSuperAdmin())

                <p class="nav-label nav-label-spaced">

                    Administrasi

                </p>

                <a
                    href="{{ route('users.index') }}"
                    class="nav-item {{ request()->routeIs('users.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9679;</span>

                    Pengguna

                </a>

                <a
                    href="{{ route('roles.index') }}"
                    class="nav-item {{ request()->routeIs('roles.*') ? 'active' : '' }}"
                >

                    <span class="nav-icon">&#9678;</span>

                    Role & akses

                </a>

            @endif

            {{-- ERP MODULES --}}

            @if(
                auth()->user()->canAccess('purchasing.view')
                ||
                auth()->user()->canAccess('inventory.view')
                ||
                auth()->user()->canAccess('manufacturing.view')
            )

                <p class="nav-label nav-label-spaced">

                    ERP Modules

                </p>

                @if(auth()->user()->canAccess('purchasing.view'))

                    <span class="nav-item nav-disabled">

                        <span class="nav-icon">&#9636;</span>

                        Purchase order

                        <em>soon</em>

                    </span>

                @endif

                @if(auth()->user()->canAccess('inventory.view'))

                    <span class="nav-item nav-disabled">

                        <span class="nav-icon">&#9637;</span>

                        Stok gudang

                        <em>soon</em>

                    </span>

                @endif

                @if(auth()->user()->canAccess('manufacturing.view'))

                    <span class="nav-item nav-disabled">

                        <span class="nav-icon">&#9670;</span>

                        Produksi / MRP

                        <em>soon</em>

                    </span>

                @endif

            @endif

        </nav>

        {{-- PROFILE SIDEBAR --}}

        <div class="sidebar-profile">

            <span class="avatar">

                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}

            </span>

            <a href="{{ route('profile.edit') }}">

                <strong>{{ auth()->user()->name }}</strong>

                <small>

                    {{ auth()->user()->accessRole?->name ?: auth()->user()->role }}

                </small>

            </a>

            <form
                action="{{ route('logout') }}"
                method="POST"
            >

                @csrf

                <button title="Keluar">X</button>

            </form>

        </div>

    </aside>

    <main class="main-area">

        <header class="topbar">

            <button
                class="menu-button"
                id="menuButton"
                aria-label="Buka menu"
            >

                MENU

            </button>

            <div>

                <p class="eyebrow">

                    @yield('eyebrow', 'CONTROL ROOM')

                </p>

                <h1>

                    @yield('heading', 'Dashboard')

                </h1>

            </div>

            @if(auth()->user()->canAccess('labels.create'))

                <a
                    href="{{ route('labels.create') }}"
                    class="button button-primary topbar-action"
                >

                    <span>+</span>

                    Buat label

                </a>

            @endif

        </header>

        <div class="page-content">

            @if(session('success'))

                <div class="toast-success">

                    OK {{ session('success') }}

                </div>

            @endif

            @yield('content')

        </div>

    </main>

</div>

</body>
</html>