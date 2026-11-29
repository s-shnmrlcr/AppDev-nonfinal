{{-- -shaine: Wraps authenticated pages with shared navigation and route-scoped styling. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MSWDO Kabacan')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/branding/municipality-kabacan.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')

<body class="app-body">
    <div class="app-shell">
        @include('components.sidebar')

        <div class="main-shell">
            @include('components.navbar')

            <main class="page-content {{ request()->routeIs('dashboard') ? 'dashboard-page' : 'section-page' }}">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="mobile-overlay" id="mobileOverlay"></div>
    @stack('scripts')
</body>

{{-- ryzza: enlarged the font by 15px for easier reading for the admin and staffs. --}}
    <style>
        html {
            font-size: 15px !important;
        }

        body,
        .app-body {
            font-family: 'DM Sans', sans-serif;
            font-size: 1rem !important;
            line-height: 1.55;
        }

        code,
        pre,
        kbd,
        samp,
        .mono,
        .program-id,
        .beneficiary-id,
        .payout-id,
        .reference-code,
        [class$="-id"],
        [class*="-id "],
        [class$="-code"],
        [class*="-code "],
        [style*="monospace"] {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
            font-size: 1.05rem !important;
            font-weight: 600;
            letter-spacing: 0.02em;
        }

        h1 { font-size: 1.85rem !important; }
        h2 { font-size: 1.45rem !important; }
        h3 { font-size: 1.2rem !important; }

        p,
        li,
        label,
        .data-table th,
        .data-table td {
            font-size: 0.975rem !important;
        }

        .button,
        button,
        input,
        select,
        textarea {
            font-size: 0.95rem !important;
        }

        .eyebrow,
        .badge,
        [class*="badge"],
        small {
            font-size: 0.85rem !important;
        }

        aside,
        .sidebar,
        [class*="sidebar"] {
            font-size: 1.05rem !important;
        }

        aside a,
        aside button,
        aside span,
        .sidebar a,
        .sidebar button,
        .sidebar span,
        [class*="sidebar"] a,
        [class*="sidebar"] button,
        [class*="sidebar"] span,
        .nav-link,
        .sidebar-link,
        .menu-item {
            font-size: 1.05rem !important;
            line-height: 1.4 !important;
        }

        aside h1,
        aside h2,
        .sidebar .brand-title,
        .sidebar .brand-name,
        [class*="sidebar"] .brand-title,
        [class*="sidebar"] .brand-name {
            font-size: 1.25rem !important;
        }

        aside small,
        .sidebar .eyebrow,
        .sidebar .nav-section,
        .sidebar .section-title,
        [class*="sidebar"] small,
        [class*="sidebar"] .eyebrow {
            font-size: 0.85rem !important;
        }
    </style>
</head>

</html>