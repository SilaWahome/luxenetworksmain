<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Luxenet Electronics &amp; Hardware Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-page: #f4f6f9;
            --bg-surface: #ffffff;
            --bg-muted: #f8fafc;
            --navy: #0f172a;
            --navy-soft: #1e293b;
            --accent: #f28b00;
            --accent-hover: #d97706;
            --gold: #d4af37;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --success: #10b981;
            --radius: 14px;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg-page);
            color: var(--text-main);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            line-height: 1.5;
        }
        a { text-decoration: none; color: inherit; }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* 1. Top Utility Bar */
        .topbar {
            background: var(--navy);
            color: #cbd5e1;
            font-size: 12.5px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .topbar-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 8px 0;
        }
        .topbar-links {
            display: flex;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }
        .topbar-links a:hover { color: #ffffff; }
        .currency-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.14);
            padding: 3px 10px;
            border-radius: 999px;
        }
        .currency-pill select {
            background: transparent;
            border: none;
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            outline: none;
        }
        .currency-pill select option {
            background: var(--navy);
            color: #fff;
        }

        /* 2. Main Search Header */
        .main-header {
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 0;
        }
        .header-inner {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 24px;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 20px;
            color: var(--navy);
        }
        .brand-logo img {
            height: 38px;
            width: auto;
            background: var(--navy);
            padding: 5px 10px;
            border-radius: 8px;
        }
        .brand-tag {
            background: var(--accent);
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 6px;
            letter-spacing: 0.04em;
        }

        .search-bar {
            display: flex;
            align-items: center;
            background: var(--bg-muted);
            border: 2px solid var(--accent);
            border-radius: 999px;
            overflow: hidden;
            max-width: 620px;
            width: 100%;
            margin: 0 auto;
        }
        .search-bar input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 11px 18px;
            font-size: 14px;
            color: var(--text-main);
            outline: none;
        }
        .search-bar button {
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 11px 22px;
            font-weight: 700;
            font-size: 13.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: background 0.2s;
        }
        .search-bar button:hover { background: var(--accent-hover); }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .cart-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: var(--navy);
            color: #fff;
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            transition: background 0.2s, transform 0.2s;
        }
        .cart-btn:hover { background: var(--navy-soft); transform: translateY(-1px); }
        .cart-badge {
            background: var(--accent);
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* 3. Category & Navigation Bar */
        .nav-strip {
            background: var(--accent);
            color: #fff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }
        .nav-strip-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .cat-tabs {
            display: flex;
            align-items: center;
            gap: 4px;
            overflow-x: auto;
            padding: 8px 0;
        }
        .cat-tab {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 8px;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s;
        }
        .cat-tab:hover, .cat-tab.active {
            background: rgba(15, 23, 42, 0.2);
        }
        .nav-quick-links {
            display: flex;
            align-items: center;
            gap: 18px;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 0;
        }
        .nav-quick-links a:hover { text-decoration: underline; }

        /* 4. Hero + Featured Spotlight */
        .hero-section { padding: 26px 0 18px; }
        .hero-grid {
            display: grid;
            grid-template-columns: 1.65fr 1fr;
            gap: 20px;
        }
        .hero-banner {
            background: linear-gradient(125deg, #0f172a 0%, #1e293b 65%, #334155 100%);
            color: #fff;
            border-radius: var(--radius);
            padding: 32px 34px;
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            align-items: center;
            gap: 28px;
            position: relative;
            overflow: hidden;
            min-height: 390px;
        }
        .hero-slider {
            position: relative;
            height: 340px;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 20px 44px rgba(0, 0, 0, 0.4);
            background: #0b1320;
            z-index: 1;
        }
        .hero-slide {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.45s ease;
        }
        .hero-slide.active {
            opacity: 1;
            pointer-events: auto;
        }
        .hero-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .hero-slide-caption {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            padding: 18px 20px;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.94) 10%, rgba(15, 23, 42, 0.65) 65%, transparent);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 12px;
        }
        .slider-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(15, 23, 42, 0.72);
            color: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 4;
            transition: background 0.2s;
        }
        .slider-nav-btn:hover { background: var(--accent); border-color: var(--accent); }
        .slider-dots {
            position: absolute;
            top: 12px;
            right: 14px;
            display: flex;
            gap: 6px;
            z-index: 4;
        }
        .slider-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.4);
            border: none;
            padding: 0;
            cursor: pointer;
            transition: width 0.2s, background 0.2s;
        }
        .slider-dot.active {
            width: 22px;
            background: var(--accent);
        }
        .hero-banner::after {
            content: '';
            position: absolute;
            right: -60px;
            bottom: -60px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(242, 139, 0, 0.25) 0%, transparent 70%);
            pointer-events: none;
        }
        .hero-eyebrow {
            display: inline-block;
            background: rgba(242, 139, 0, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(251, 191, 36, 0.35);
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 5px 12px;
            border-radius: 999px;
            width: fit-content;
            margin-bottom: 14px;
        }
        .hero-banner h1 {
            margin: 0 0 12px;
            font-size: clamp(1.7rem, 3vw, 2.5rem);
            font-weight: 800;
            line-height: 1.15;
        }
        .hero-banner p {
            margin: 0 0 22px;
            color: #cbd5e1;
            font-size: 15px;
            max-width: 520px;
        }
        .hero-cta-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn-primary {
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 11px 22px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13.5px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background 0.2s, transform 0.2s;
        }
        .btn-primary:hover { background: var(--accent-hover); transform: translateY(-1px); }
        .btn-outline-light {
            border: 1px solid rgba(255,255,255,0.3);
            color: #fff;
            padding: 10px 18px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 13.5px;
        }
        .btn-outline-light:hover { background: rgba(255,255,255,0.1); }

        .spotlight-card {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .spotlight-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }
        .spotlight-badge {
            background: #fef3c7;
            color: #b45309;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .spotlight-img-box {
            height: 150px;
            background: var(--bg-muted);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 14px;
        }
        .spotlight-img-box img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* 5. Service Guarantee Strip */
        .features-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin: 10px 0 30px;
        }
        .feature-item {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .feature-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #fff7ed;
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            flex-shrink: 0;
        }
        .feature-item h4 { margin: 0; font-size: 13.5px; font-weight: 700; color: var(--navy); }
        .feature-item p { margin: 2px 0 0; font-size: 12px; color: var(--text-muted); }

        /* 6. Catalog Toolbar + Product Grid */
        .catalog-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
            margin-bottom: 20px;
            padding-bottom: 14px;
            border-bottom: 2px solid var(--border);
        }
        .catalog-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: var(--navy);
        }
        .catalog-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .sort-select {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-main);
            cursor: pointer;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(265px, 1fr));
            gap: 22px;
        }
        .product-card {
            background: var(--bg-surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .product-card:hover {
            transform: translateY(-4px);
            border-color: var(--accent);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }
        .product-thumb {
            position: relative;
            height: 215px;
            background: var(--bg-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-bottom: 1px solid var(--border);
            padding: 14px;
        }
        .product-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            transition: transform 0.35s ease;
        }
        .product-card:hover .product-thumb img { transform: scale(1.04); }
        .stock-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-size: 10.5px;
            font-weight: 800;
            padding: 3px 9px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .quick-view-pill {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(15, 23, 42, 0.85);
            color: #fff;
            font-size: 11px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .product-card:hover .quick-view-pill { opacity: 1; }

        .product-body {
            padding: 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .product-title {
            font-size: 16px;
            font-weight: 700;
            color: var(--navy);
            margin: 0 0 6px;
            line-height: 1.35;
        }
        .product-title:hover { color: var(--accent); }
        .product-desc {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0 0 16px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex: 1;
        }
        .product-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding-top: 12px;
            border-top: 1px solid var(--border);
        }
        .product-price {
            font-size: 18px;
            font-weight: 800;
            color: var(--navy);
        }
        .btn-cart-add {
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 9px 14px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s;
        }
        .btn-cart-add:hover { background: var(--accent-hover); }

        /* 7. Newsletter + Footer */
        .newsletter-box {
            background: var(--navy);
            color: #fff;
            border-radius: var(--radius);
            padding: 32px;
            margin: 48px 0 36px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .newsletter-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            flex: 1;
            max-width: 480px;
        }
        .newsletter-form input {
            flex: 1;
            min-width: 210px;
            padding: 11px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.2);
            background: rgba(255,255,255,0.08);
            color: #fff;
            font-size: 13.5px;
            outline: none;
        }
        .newsletter-form input::placeholder { color: #94a3b8; }

        .site-footer {
            background: var(--bg-surface);
            border-top: 1px solid var(--border);
            padding: 28px 0;
            color: var(--text-muted);
            font-size: 13px;
        }
        .footer-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 14px;
        }
        .footer-links {
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
        }
        .footer-links a:hover { color: var(--navy); }

        .alert-banner {
            padding: 12px 18px;
            border-radius: 10px;
            margin: 18px 0 0;
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .alert-success { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .alert-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }

        @media (max-width: 960px) {
            .header-inner { grid-template-columns: 1fr; gap: 14px; }
            .hero-grid { grid-template-columns: 1fr; }
            .hero-banner { grid-template-columns: 1fr; }
            .hero-slider { height: 270px; }
            .features-strip { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 560px) {
            .features-strip { grid-template-columns: 1fr; }
            .hero-banner { padding: 28px 22px; }
        }
    </style>
</head>
<body>
    @php
        $cart = session()->get('cart', []);
        $cartCount = collect($cart)->sum('quantity');
        $currency = $currency ?? session('currency', 'USD');
        $cartSubtotal = collect($cart)->sum(function ($item) use ($currency) {
            $priceUsd = (float) ($item['price'] ?? 0);
            $converted = match ($currency) {
                'UGX' => round($priceUsd * 4000),
                'KES' => round($priceUsd * 130, 2),
                default => round($priceUsd, 2),
            };
            return $converted * (int) ($item['quantity'] ?? 1);
        });
        $cartSubtotalFormatted = match ($currency) {
            'UGX' => 'UGX ' . number_format($cartSubtotal, 0),
            'KES' => 'KES ' . number_format($cartSubtotal, 0),
            default => '$' . number_format($cartSubtotal, 2),
        };
        $featuredProduct = $products->first();
    @endphp

    <!-- 1. Top Utility Bar -->
    <div class="topbar">
        <div class="container topbar-inner">
            <div class="topbar-links">
                <span><i class="fas fa-map-marker-alt" style="color:var(--accent);margin-right:5px;"></i> Cham Towers, Kampala &bull; Nairobi</span>
                <a href="https://wa.me/256763206676" target="_blank" rel="noopener"><i class="fab fa-whatsapp" style="color:#34d399;margin-right:5px;"></i> +256 763 206 676</a>
            </div>
            <div class="topbar-links">
                <div class="currency-pill">
                    <span>Currency:</span>
                    <select aria-label="Select currency" onchange="location = this.value;">
                        <option value="{{ route('shop.currency', 'USD') }}" {{ $currency === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="{{ route('shop.currency', 'KES') }}" {{ $currency === 'KES' ? 'selected' : '' }}>KES (Kenya)</option>
                        <option value="{{ route('shop.currency', 'UGX') }}" {{ $currency === 'UGX' ? 'selected' : '' }}>UGX (Uganda)</option>
                    </select>
                </div>
                <a href="{{ route('domain.portal') }}">My Domains &amp; VPS</a>
                <a href="{{ route('login') }}"><i class="fas fa-user" style="margin-right:4px;"></i> Partner Portal</a>
            </div>
        </div>
    </div>

    <!-- 2. Main Header with Search & Cart -->
    <header class="main-header">
        <div class="container header-inner">
            <a href="{{ url('/') }}" class="brand-logo">
                <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet">
                <span>LUXE<span style="color:var(--accent);">STORE</span></span>
                <span class="brand-tag">HARDWARE</span>
            </a>

            <form action="{{ route('shop.catalog') }}" method="GET" class="search-bar" role="search">
                <input
                    type="search"
                    id="live-shop-search"
                    name="q"
                    value="{{ $search ?? '' }}"
                    placeholder="Search routers, switches, Cat6 cables, servers..."
                    aria-label="Search hardware products"
                >
                <input type="hidden" name="sort" value="{{ $sort ?? 'latest' }}">
                <button type="submit">
                    <i class="fas fa-search"></i> Search
                </button>
            </form>

            <div class="header-actions">
                <a href="{{ route('shop.cart') }}" class="cart-btn">
                    <i class="fas fa-shopping-cart" style="color:var(--accent);"></i>
                    <span>{{ $cartSubtotalFormatted }}</span>
                    <span class="cart-badge">{{ $cartCount }}</span>
                </a>
            </div>
        </div>
    </header>

    <!-- 3. Category & Navigation Strip -->
    <nav class="nav-strip" aria-label="Shop categories">
        <div class="container nav-strip-inner">
            <div class="cat-tabs" id="shop-category-tabs">
                <button type="button" class="cat-tab active" data-filter="all"><i class="fas fa-th-large" style="margin-right:6px;"></i> All Hardware ({{ $products->count() }})</button>
                <button type="button" class="cat-tab" data-filter="router">Routers &amp; Wi-Fi</button>
                <button type="button" class="cat-tab" data-filter="switch">Switches &amp; Hubs</button>
                <button type="button" class="cat-tab" data-filter="cable">Cables &amp; Fiber</button>
                <button type="button" class="cat-tab" data-filter="server">Servers &amp; Accessories</button>
            </div>
            <div class="nav-quick-links">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/#domains') }}">Domains</a>
                <a href="{{ route('blogs.index') }}">Blog</a>
                <a href="{{ route('terms') }}">Terms</a>
            </div>
        </div>
    </nav>

    <main class="container">
        @if(session('success'))
            <div class="alert-banner alert-success">
                <span><i class="fas fa-check-circle" style="margin-right:6px;"></i> {{ session('success') }}</span>
                <a href="{{ route('shop.cart') }}" style="text-decoration:underline;">View Cart &rarr;</a>
            </div>
        @endif
        @if(session('error'))
            <div class="alert-banner alert-error">
                <span><i class="fas fa-exclamation-circle" style="margin-right:6px;"></i> {{ session('error') }}</span>
            </div>
        @endif

        <!-- 4. Hero Banner + Featured Product Spotlight -->
        <section class="hero-section">
            <div class="hero-grid">
                <div class="hero-banner">
                    <div style="position:relative;z-index:1;">
                        <span class="hero-eyebrow">Enterprise Networking &amp; Electronics</span>
                        <h1>Power Your Network with Pro-Grade Hardware</h1>
                        <p>All pricing in <strong>USD</strong> with automatic local conversion for <strong>Kenya (KES)</strong> and <strong>Uganda (UGX)</strong>. Pay via Paystack or ioTec Mobile Money.</p>
                        <div class="hero-cta-row">
                            <a href="#catalog" class="btn-primary">
                                <i class="fas fa-shopping-bag"></i> Browse Catalog
                            </a>
                            <a href="{{ route('shop.cart') }}" class="btn-outline-light">
                                Go to Cart ({{ $cartCount }})
                            </a>
                        </div>
                    </div>
                    <div class="hero-slider" id="shop-hero-slider">
                        @if($products->count() > 0)
                            @foreach($products->take(6) as $idx => $slideProduct)
                                <div class="hero-slide {{ $idx === 0 ? 'active' : '' }}">
                                    @if($slideProduct->image_url)
                                        <img src="{{ $slideProduct->image_url }}" alt="{{ $slideProduct->name }}">
                                    @else
                                        <img src="{{ asset('images/networking_hero.png') }}" alt="{{ $slideProduct->name }}">
                                    @endif
                                    <div class="hero-slide-caption">
                                        <div>
                                            <div style="font-size:11px;font-weight:800;color:#fbbf24;text-transform:uppercase;letter-spacing:0.06em;">
                                                {{ $slideProduct->stock }} in stock
                                            </div>
                                            <a href="{{ route('shop.show', $slideProduct) }}" style="font-size:17px;font-weight:800;color:#fff;display:block;margin:2px 0;">
                                                {{ $slideProduct->name }}
                                            </a>
                                            <div style="font-size:15px;font-weight:800;color:var(--accent);">
                                                {{ $slideProduct->getFormattedPrice($currency) }}
                                                @if($currency !== 'USD')
                                                    <span style="font-size:11.5px;color:#cbd5e1;font-weight:600;">({{ $slideProduct->getFormattedUsdPrice() }} USD)</span>
                                                @endif
                                            </div>
                                        </div>
                                        <form action="{{ route('shop.cart.add', $slideProduct) }}" method="POST" style="flex-shrink:0;">
                                            @csrf
                                            <button type="submit" class="btn-cart-add">
                                                <i class="fas fa-cart-plus"></i> Add
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach

                            @if($products->take(6)->count() > 1)
                                <button type="button" class="slider-nav-btn" style="left:10px;" onclick="window.__shopSlide(-1)" aria-label="Previous product">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button" class="slider-nav-btn" style="right:10px;" onclick="window.__shopSlide(1)" aria-label="Next product">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                                <div class="slider-dots">
                                    @foreach($products->take(6) as $idx => $slideProduct)
                                        <button type="button" class="slider-dot {{ $idx === 0 ? 'active' : '' }}" onclick="window.__shopSlideTo({{ $idx }})" aria-label="Slide {{ $idx + 1 }}"></button>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <div class="hero-slide active">
                                <img src="{{ asset('images/networking_hero.png') }}" alt="Luxenet Enterprise Networking Hardware">
                            </div>
                        @endif
                    </div>
                </div>

                @if($featuredProduct)
                    <div class="spotlight-card">
                        <div>
                            <div class="spotlight-top">
                                <span class="spotlight-badge">Featured Deal</span>
                                <span style="font-size:12px;color:var(--success);font-weight:700;">{{ $featuredProduct->stock }} in stock</span>
                            </div>
                            <a href="{{ route('shop.show', $featuredProduct) }}" class="spotlight-img-box">
                                @if($featuredProduct->image_url)
                                    <img src="{{ $featuredProduct->image_url }}" alt="{{ $featuredProduct->name }}">
                                @else
                                    <i class="fas fa-network-wired" style="font-size:48px;color:#94a3b8;"></i>
                                @endif
                            </a>
                            <a href="{{ route('shop.show', $featuredProduct) }}">
                                <h3 style="margin:0 0 4px;font-size:16px;font-weight:800;color:var(--navy);">{{ $featuredProduct->name }}</h3>
                            </a>
                            <p style="margin:0 0 12px;font-size:12.5px;color:var(--text-muted);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                {{ $featuredProduct->description }}
                            </p>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding-top:10px;border-top:1px solid var(--border);">
                            <span style="font-size:19px;font-weight:800;color:var(--accent);">{{ $featuredProduct->getFormattedPrice() }}</span>
                            <form action="{{ route('shop.cart.add', $featuredProduct) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn-cart-add">
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- 5. 4-Column Service Guarantee Strip -->
        <section class="features-strip" aria-label="Store guarantees">
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-shipping-fast"></i></div>
                <div>
                    <h4>Fast Dispatch</h4>
                    <p>Same-day delivery in Kampala &amp; Nairobi</p>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                <div>
                    <h4>Genuine Hardware</h4>
                    <p>Tested enterprise networking gear</p>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-wallet"></i></div>
                <div>
                    <h4>Flexible Checkout</h4>
                    <p>Paystack Cards &amp; ioTec MoMo (UGX)</p>
                </div>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><i class="fas fa-headset"></i></div>
                <div>
                    <h4>Expert Support</h4>
                    <p>Cham Towers NOC &amp; WhatsApp help</p>
                </div>
            </div>
        </section>

        <!-- 6. Filterable & Sortable Product Grid -->
        <section id="catalog">
            <div class="catalog-header">
                <div>
                    <h2 class="catalog-title">Our Products</h2>
                    <span id="visible-count" style="font-size:13px;color:var(--text-muted);">
                        Showing {{ $products->count() }} in-stock {{ Str::plural('item', $products->count()) }}
                    </span>
                </div>

                <div class="catalog-controls">
                    <form action="{{ route('shop.catalog') }}" method="GET" style="display:flex;align-items:center;gap:8px;">
                        <input type="hidden" name="q" value="{{ $search ?? '' }}">
                        <label for="sort-select" style="font-size:12.5px;font-weight:700;color:var(--text-muted);">Sort by:</label>
                        <select id="sort-select" name="sort" class="sort-select" onchange="this.form.submit()">
                            <option value="latest" {{ ($sort ?? 'latest') === 'latest' ? 'selected' : '' }}>Newest Arrivals</option>
                            <option value="price_asc" {{ ($sort ?? '') === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                            <option value="price_desc" {{ ($sort ?? '') === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                        </select>
                    </form>
                </div>
            </div>

            <div class="product-grid" id="product-grid">
                @forelse($products as $product)
                    <article
                        class="product-card"
                        data-search="{{ strtolower($product->name . ' ' . $product->description) }}"
                    >
                        <a href="{{ route('shop.show', $product) }}" class="product-thumb">
                            <span class="stock-badge">In Stock ({{ $product->stock }})</span>
                            <span class="quick-view-pill">View Details</span>
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                            @else
                                <i class="fas fa-network-wired" style="font-size:46px;color:#94a3b8;"></i>
                            @endif
                        </a>

                        <div class="product-body">
                            <a href="{{ route('shop.show', $product) }}">
                                <h3 class="product-title">{{ $product->name }}</h3>
                            </a>
                            <p class="product-desc">{{ $product->description }}</p>

                            <div class="product-bottom">
                                <div>
                                    <div class="product-price">{{ $product->getFormattedPrice($currency) }}</div>
                                    @if($currency !== 'USD')
                                        <div style="font-size:11.5px;color:var(--text-muted);font-weight:600;">{{ $product->getFormattedUsdPrice() }} USD</div>
                                    @endif
                                </div>
                                <form action="{{ route('shop.cart.add', $product) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-cart-add">
                                        <i class="fas fa-cart-plus"></i> Add
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div style="grid-column:1/-1;background:var(--bg-surface);border:1px dashed var(--border);border-radius:var(--radius);padding:60px 20px;text-align:center;">
                        <i class="fas fa-box-open" style="font-size:44px;color:#94a3b8;margin-bottom:12px;"></i>
                        <h3 style="margin:0 0 6px;color:var(--navy);">No Products Found</h3>
                        <p style="margin:0 0 16px;color:var(--text-muted);font-size:14px;">Try clearing your search filter or check back soon for new stock.</p>
                        @if(!empty($search))
                            <a href="{{ route('shop.catalog') }}" class="btn-primary">Show All Products</a>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        <!-- 7. Newsletter / Promo Signup -->
        <section class="newsletter-box">
            <div>
                <h3 style="margin:0 0 6px;font-size:20px;font-weight:800;">Get New Hardware &amp; Offer Alerts</h3>
                <p style="margin:0;color:#cbd5e1;font-size:13.5px;">Receive restock notifications, bulk networking deals, and cloud promos directly via email.</p>
            </div>
            <form action="{{ route('subscribers.store') }}" method="POST" class="newsletter-form">
                @csrf
                <input type="email" name="email" required placeholder="Enter your email address">
                <button type="submit" class="btn-primary">Subscribe</button>
            </form>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>&copy; {{ date('Y') }} <strong>Luxenetworks</strong> &mdash; Cham Towers, Kampala. All rights reserved.</div>
            <div class="footer-links">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ route('shop.catalog') }}">Shop</a>
                <a href="{{ route('shop.cart') }}">Cart</a>
                <a href="{{ route('domain.portal') }}">My Domains</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const searchInput = document.getElementById('live-shop-search');
            const cards = Array.from(document.querySelectorAll('#product-grid .product-card'));
            const tabs = Array.from(document.querySelectorAll('#shop-category-tabs .cat-tab'));
            const countLabel = document.getElementById('visible-count');
            let activeFilter = 'all';

            const filterMap = {
                router: ['router', 'wifi', 'wi-fi', 'mikrotik', 'ubiquiti', 'access point', 'ap', 'modem'],
                switch: ['switch', 'hub', 'poe', 'vlan'],
                cable: ['cable', 'cat6', 'cat5', 'ethernet', 'fiber', 'patch', 'rj45', 'connector'],
                server: ['server', 'rack', 'ups', 'ssd', 'nvme', 'adapter', 'power']
            };

            function applyFilters() {
                if (!cards.length) return;
                const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
                let visible = 0;

                cards.forEach(function (card) {
                    const hay = card.getAttribute('data-search') || '';
                    const matchesSearch = !q || hay.indexOf(q) !== -1;
                    let matchesCat = activeFilter === 'all';
                    if (!matchesCat && filterMap[activeFilter]) {
                        matchesCat = filterMap[activeFilter].some(function (kw) {
                            return hay.indexOf(kw) !== -1;
                        });
                    }
                    const show = matchesSearch && matchesCat;
                    card.style.display = show ? 'flex' : 'none';
                    if (show) visible++;
                });

                if (countLabel) {
                    countLabel.textContent = 'Showing ' + visible + ' in-stock ' + (visible === 1 ? 'item' : 'items');
                }
            }

            if (searchInput) {
                searchInput.addEventListener('input', applyFilters);
            }

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(function (t) { t.classList.remove('active'); });
                    tab.classList.add('active');
                    activeFilter = tab.getAttribute('data-filter') || 'all';
                    applyFilters();
                });
            });

            @if(!session('currency_manual'))
                try {
                    const tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
                    const currentCurrency = "{{ $currency }}";
                    let targetCurrency = null;
                    if (tz === 'Africa/Kampala') targetCurrency = 'UGX';
                    else if (tz === 'Africa/Nairobi') targetCurrency = 'KES';

                    if (targetCurrency && targetCurrency !== currentCurrency && !sessionStorage.getItem('luxe_geo_synced')) {
                        sessionStorage.setItem('luxe_geo_synced', '1');
                        window.location.href = "{{ url('/shop/currency') }}/" + targetCurrency + "?auto=1";
                    }
                } catch (e) {}
            @endif

            const slides = Array.from(document.querySelectorAll('#shop-hero-slider .hero-slide'));
            const dots = Array.from(document.querySelectorAll('#shop-hero-slider .slider-dot'));
            let slideIndex = 0;

            function showSlide(index) {
                if (!slides.length) return;
                slideIndex = (index + slides.length) % slides.length;
                slides.forEach((el, i) => el.classList.toggle('active', i === slideIndex));
                dots.forEach((el, i) => el.classList.toggle('active', i === slideIndex));
            }

            window.__shopSlide = function (delta) { showSlide(slideIndex + delta); };
            window.__shopSlideTo = function (index) { showSlide(index); };

            if (slides.length > 1) {
                setInterval(() => showSlide(slideIndex + 1), 4500);
            }
        })();
    </script>
</body>
</html>
