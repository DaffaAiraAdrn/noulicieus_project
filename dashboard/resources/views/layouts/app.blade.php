<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Noulicieus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/noulicieus.css') }}" rel="stylesheet">
</head>
<body>
@php
    $query = request()->only(['start_date', 'end_date', 'branch_id', 'category']);
    $navItems = [
        ['route' => 'dashboard.overview', 'icon' => 'speedometer2', 'label' => 'Overview'],
        ['route' => 'dashboard.orders',   'icon' => 'receipt',      'label' => 'Orders'],
        ['route' => 'dashboard.tables',   'icon' => 'grid-3x3-gap', 'label' => 'Tables'],
        ['route' => 'dashboard.kitchen',  'icon' => 'fire',         'label' => 'Kitchen'],
        ['route' => 'dashboard.sales',    'icon' => 'graph-up',     'label' => 'Sales & Reports'],
        ['route' => 'dashboard.profit',   'icon' => 'cash-coin',    'label' => 'Food Cost & Profit'],
    ];
@endphp

<a href="#main-content" class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-brand btn-sm z-3">
    Lewati ke konten utama
</a>

<div class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg navbar-dark topbar px-3 px-lg-4 py-2" aria-label="Navigasi modul dashboard">
        <div class="container-fluid px-0">
            <a href="{{ route('dashboard.overview', $query) }}" class="navbar-brand d-flex align-items-center gap-2 py-1 me-lg-4">
                <img src="{{ asset('images/brand_logo.jpg') }}" alt="Logo Resmi Restoran Noulicieus"
                     class="rounded" style="height: 40px; width: auto;">
                <div class="lh-sm">
                    <div class="fw-bold text-white" style="font-size: 0.95rem;">Noulicieus</div>
                    <div style="color: var(--brand-gold); font-size: 0.68rem; letter-spacing: 0.08em;">
                        FINE DINING ANALYTICS
                    </div>
                </div>
            </a>

            <button class="navbar-toggler border-secondary border-opacity-50" type="button"
                    data-bs-toggle="collapse" data-bs-target="#noulicieusNavbar"
                    aria-controls="noulicieusNavbar" aria-expanded="false" aria-label="Buka atau tutup menu navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="noulicieusNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 mt-2 mt-lg-0">
                    @foreach($navItems as $item)
                        <li class="nav-item">
                            <a href="{{ route($item['route'], $query) }}"
                               class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}"
                               @if(request()->routeIs($item['route'])) aria-current="page" @endif>
                                <i class="bi bi-{{ $item['icon'] }} me-2" aria-hidden="true"></i>{{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="small text-secondary d-lg-none d-xl-block pt-2 pt-lg-0 border-top border-lg-0 border-secondary border-opacity-25">
                    General Manager
                </div>
            </div>
        </div>
    </nav>

    <main id="main-content" class="flex-grow-1 p-3 p-lg-4 @yield('main_class')">
        <header class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
                <h1 class="h4 fw-bold mb-0">@yield('page_title', 'Overview')</h1>
                <small class="page-subtitle text-muted d-inline-block">@yield('page_subtitle', 'Ringkasan operasional Noulicieus')</small>
            </div>
        </header>

        @unless(View::hasSection('hide_top_filter'))
            <x-filter-bar class="mb-4" />
        @endunless

        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.plot.ly/plotly-2.35.2.min.js"></script>
<script src="{{ asset('js/noulicieus-charts.js') }}"></script>
@stack('scripts')
</body>
</html>