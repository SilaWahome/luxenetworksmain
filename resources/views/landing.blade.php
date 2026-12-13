<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Luxenet – Pro ISP Systems</title>
    <meta name="description" content="Luxenet provides Internet Service Providers (ISPs) with an advanced billing and network management system that automates operations.">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#060d14">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Luxenet">
    <link rel="apple-touch-icon" href="{{ asset('images/app-icon.png') }}">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Paystack Inline JS -->
    <script src="https://js.paystack.co/v1/inline.js"></script>
    <script>
        // Paystack public key — pulled from server env
        const LUXE_PAYSTACK_KEY = '{{ env("PAYSTACK_PUBLIC_KEY", "") }}';
        // USD → KES exchange rate (update periodically or fetch from API)
        const USD_TO_KES = 130;
    </script>
    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html {
            scroll-behavior: smooth;
        }
        /* Light Mode Overrides for Sections with Legacy Dark Inline Styles */
        :root:not([data-theme="dark"]) #shop,
        :root:not([data-theme="dark"]) #domains,
        :root:not([data-theme="dark"]) #blogs,
        :root:not([data-theme="dark"]) #contact {
            background: var(--bg-color) !important;
            color: var(--text-main) !important;
            border-color: var(--border-color) !important;
        }
        :root:not([data-theme="dark"]) footer {
            background: var(--bg-surface) !important;
            color: var(--text-main) !important;
            border-top-color: var(--border-color) !important;
        }
        :root:not([data-theme="dark"]) #shop .card,
        :root:not([data-theme="dark"]) #blogs .card,
        :root:not([data-theme="dark"]) #domains .domain-search-card,
        :root:not([data-theme="dark"]) #domains #domain-search-result,
        :root:not([data-theme="dark"]) #domainOrderModal .domain-modal-card {
            background: var(--bg-surface) !important;
            color: var(--text-main) !important;
            border-color: var(--border-color) !important;
        }
        :root:not([data-theme="dark"]) #domains #domain-search-input,
        :root:not([data-theme="dark"]) #domainOrderModal input,
        :root:not([data-theme="dark"]) #domainOrderModal select {
            background: var(--bg-color) !important;
            color: var(--text-main) !important;
            border-color: var(--border-color) !important;
        }
        :root:not([data-theme="dark"]) #domains .domain-ext-chip,
        :root:not([data-theme="dark"]) #domainOrderModal #tab-login-btn {
            background: var(--bg-color) !important;
            color: var(--text-main) !important;
            border-color: var(--border-color) !important;
        }
        :root:not([data-theme="dark"]) #blogs h2,
        :root:not([data-theme="dark"]) #blogs h3,
        :root:not([data-theme="dark"]) #shop h3,
        :root:not([data-theme="dark"]) #contact h2,
        :root:not([data-theme="dark"]) #contact .contact-item,
        :root:not([data-theme="dark"]) #contact .contact-item a,
        :root:not([data-theme="dark"]) #contact .contact-item span,
        :root:not([data-theme="dark"]) #domainOrderModal h3,
        :root:not([data-theme="dark"]) #domainOrderModal label,
        :root:not([data-theme="dark"]) #domainOrderModal #modal-domain-price {
            color: var(--text-main) !important;
        }
        :root:not([data-theme="dark"]) #blogs p,
        :root:not([data-theme="dark"]) #shop .card p,
        :root:not([data-theme="dark"]) #contact p,
        :root:not([data-theme="dark"]) footer p,
        :root:not([data-theme="dark"]) footer a,
        :root:not([data-theme="dark"]) #domainOrderModal p {
            color: var(--text-muted) !important;
        }
        /* Noise Overlay */
        .noise-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 9998;
            opacity: 0.05;
            background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)'/%3E%3C/svg%3E");
        }
        /* Progress Bar */
        #scroll-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: var(--primary);
            z-index: 9999;
            transition: width 0.1s ease;
            box-shadow: 0 0 10px var(--primary);
        }
        .partners-section { padding: 60px 5%; background: rgba(255, 255, 255, 0.02); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); }
        .partners-grid { display: flex; justify-content: center; align-items: center; gap: 80px; flex-wrap: wrap; opacity: 1; filter: grayscale(0); transition: all 0.5s; }
        .partners-grid:hover { opacity: 1; }
        .partner-logo img { height: 150px; width: auto; max-width: 300px; object-fit: contain; }

        /* Bento Grid Projects & Partners Showcase */
        .bento-showcase {
            max-width: 1220px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .bento-row-top {
            display: grid;
            grid-template-columns: 1.05fr 1.65fr;
            gap: 16px;
            align-items: stretch;
        }
        .bento-right-stack {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .bento-pill-bar {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #ffffff;
            border-radius: 16px;
            padding: 13px 22px;
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 8px 20px rgba(217, 119, 6, 0.18);
        }
        .bento-stories-grid {
            display: grid;
            grid-template-columns: 1.35fr 0.85fr 0.85fr;
            grid-template-rows: 175px 175px;
            gap: 14px;
            flex: 1;
        }
        .bento-tile {
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            border: 1px solid var(--border-color);
        }
        .bento-tile:hover {
            transform: translateY(-3px);
            box-shadow: 0 18px 36px -12px rgba(15, 23, 42, 0.18);
        }
        .bento-welcome {
            background: #f5f2eb;
            color: #0f172a;
            padding: 34px 30px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 390px;
            border-color: rgba(15, 23, 42, 0.08);
        }
        [data-theme="dark"] .bento-welcome {
            background: #111c2d;
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.1);
        }
        .bento-arrow-btn {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            font-size: 16px;
            transition: transform 0.25s ease, background 0.25s ease;
            flex-shrink: 0;
        }
        .bento-arrow-btn:hover { transform: scale(1.08) rotate(12deg); }
        .bento-arrow-outline {
            border: 1.5px solid #dc2626;
            color: #dc2626;
            background: #ffffff;
        }
        [data-theme="dark"] .bento-arrow-outline {
            background: rgba(255, 255, 255, 0.06);
            color: #f87171;
            border-color: #f87171;
        }
        .bento-arrow-white {
            background: #ffffff;
            color: #0c4a6e;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.16);
        }
        .bento-slider-card {
            background: #ffffff;
            color: #0f172a;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        [data-theme="dark"] .bento-slider-card {
            background: #0f1a2b;
            color: #f8fafc;
        }
        .bento-slider-amber {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #0f172a;
            border: none;
        }
        .bento-slider-tall-1 {
            grid-column: 2;
            grid-row: 1 / span 2;
            background: linear-gradient(160deg, #b91c1c 0%, #991b1b 45%, #0f172a 100%);
            color: #ffffff;
            border: none;
        }
        .bento-slider-tall-2 {
            grid-column: 3;
            grid-row: 1 / span 2;
            background: #ffffff;
            color: #0f172a;
        }
        [data-theme="dark"] .bento-slider-tall-2 {
            background: #132033;
            color: #f8fafc;
        }
        .bento-slide-item {
            display: none;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
            animation: bentoFadeIn 0.45s ease;
            text-decoration: none;
            color: inherit;
        }
        .bento-slide-item.active { display: flex; }
        @keyframes bentoFadeIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .bento-dots {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 10px;
            z-index: 2;
        }
        .bento-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.55);
            border: none;
            padding: 0;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .bento-dot.active {
            width: 18px;
            background: #f59e0b;
        }
        .bento-slider-amber .bento-dot { background: rgba(15, 23, 42, 0.28); }
        .bento-slider-amber .bento-dot.active { background: #ffffff; }
        .bento-slider-tall-1 .bento-dot { background: rgba(255, 255, 255, 0.35); }
        .bento-slider-tall-1 .bento-dot.active { background: #fbbf24; }

        .bento-row-mid {
            display: grid;
            grid-template-columns: 1.05fr 0.65fr 1.6fr;
            gap: 16px;
            align-items: stretch;
        }
        .bento-media-tile {
            background: linear-gradient(135deg, #1e293b, #0f172a);
            color: #ffffff;
            padding: 26px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 210px;
        }
        .bento-mini-stack {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .bento-mini-tile {
            flex: 1;
            padding: 18px 20px;
            border-radius: 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border: 1px solid var(--border-color);
            background: #ffffff;
            color: #0f172a;
        }
        [data-theme="dark"] .bento-mini-tile {
            background: #111c2d;
            color: #f8fafc;
        }
        .bento-mini-tile.dark {
            background: #0b1120;
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.08);
        }
        .bento-feature-dark {
            background: linear-gradient(135deg, #065a82 0%, #0b486b 100%);
            color: #ffffff;
            padding: 30px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border: none;
        }
        .bento-partners-wrap {
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-top: 2px;
        }
        .bento-partners-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 14px;
        }
        .bento-partner-card {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100px;
            transition: transform 0.25s ease, box-shadow 0.25s ease;
        }
        .bento-partner-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.14);
        }
        .bento-partner-card img {
            max-height: 62px;
            max-width: 100%;
            width: auto;
            object-fit: contain;
        }
        /* End-to-End Slide & Link-Up Modular Stack Animation */
        .bento-showcase { overflow: hidden; padding: 6px 2px; }
        .bento-anim-item {
            opacity: 0;
            transition: transform 0.85s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.75s ease;
            will-change: transform, opacity;
        }
        .bento-from-left { transform: translateX(-120px); }
        .bento-from-right { transform: translateX(120px); }
        .bento-from-bottom { transform: translateY(55px) scale(0.97); }
        .bento-showcase.bento-assembled .bento-anim-item {
            opacity: 1;
            transform: translate(0, 0) scale(1);
        }
        .bento-delay-1 { transition-delay: 0.05s; }
        .bento-delay-2 { transition-delay: 0.14s; }
        .bento-delay-3 { transition-delay: 0.22s; }
        .bento-delay-4 { transition-delay: 0.30s; }
        .bento-delay-5 { transition-delay: 0.38s; }

        @media (max-width: 1024px) {
            .bento-row-top { grid-template-columns: 1fr; }
            .bento-row-mid { grid-template-columns: 1fr; }
            .bento-stories-grid {
                grid-template-columns: 1fr 1fr;
                grid-template-rows: auto;
            }
            .bento-slider-tall-1, .bento-slider-tall-2 {
                grid-column: auto;
                grid-row: auto;
                min-height: 220px;
            }
        }
        @media (max-width: 640px) {
            .bento-stories-grid { grid-template-columns: 1fr; }
            .bento-welcome { min-height: 280px; }
        }

        .meet-greet-cta { padding: 80px 5%; }
        .cta-card { 
            background: linear-gradient(135deg, var(--navy), #1a2a3a);
            border-radius: 32px;
            padding: 60px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 40px;
            border: 1px solid rgba(184, 150, 42, 0.2);
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.5);
        }
        .cta-content h3 { font-size: 36px; font-weight: 800; color: white; margin-bottom: 16px; letter-spacing: -0.02em; }
        .cta-content p { color: rgba(255, 255, 255, 0.6); font-size: 18px; max-width: 500px; }
        .btn-cta { 
            background: var(--primary);
            color: white;
            padding: 20px 40px;
            border-radius: 16px;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            box-shadow: 0 10px 30px var(--accent-glow);
        }
        .btn-cta:hover { transform: translateY(-3px); filter: brightness(1.1); box-shadow: 0 15px 40px var(--accent-glow); }
        @media (max-width: 968px) {
            .cta-card { flex-direction: column; text-align: center; padding: 40px; }
            .cta-content h3 { font-size: 28px; }
            .partners-grid { gap: 30px; }
        }

        /* Typewriter Cursor */
        .typewriter-cursor::after {
            content: '|';
            animation: blink 0.8s infinite;
            color: var(--primary);
            margin-left: 2px;
        }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0; }
        }

        .hero-title, .hero-desc {
            font-family: 'Space Mono', monospace !important;
        }

        #particle-canvas {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 3;
            pointer-events: none;
        }

        /* Glitch Effect */
        .glitch-badge {
            position: relative;
            display: inline-block;
        }
        .glitch-badge::before, .glitch-badge::after {
            content: attr(data-text);
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--accent-glow);
            clip: rect(0, 0, 0, 0);
        }
        .glitch-badge:hover::before {
            left: 2px;
            text-shadow: -2px 0 #ff00c1;
            clip: rect(44px, 450px, 56px, 0);
            animation: glitch-anim 5s infinite linear alternate-reverse;
        }
        .glitch-badge:hover::after {
            left: -2px;
            text-shadow: -2px 0 #00fff9, 2px 2px #ff00c1;
            clip: rect(44px, 450px, 56px, 0);
            animation: glitch-anim2 5s infinite linear alternate-reverse;
        }
        @keyframes glitch-anim {
            0% { clip: rect(31px, 9999px, 94px, 0); }
            20% { clip: rect(62px, 9999px, 42px, 0); }
            40% { clip: rect(16px, 9999px, 78px, 0); }
            60% { clip: rect(43px, 9999px, 11px, 0); }
            80% { clip: rect(54px, 9999px, 86px, 0); }
            100% { clip: rect(9px, 9999px, 32px, 0); }
        }
        @keyframes glitch-anim2 {
            0% { clip: rect(65px, 9999px, 100px, 0); }
            20% { clip: rect(12px, 9999px, 58px, 0); }
            40% { clip: rect(78px, 9999px, 12px, 0); }
            60% { clip: rect(34px, 9999px, 91px, 0); }
            80% { clip: rect(21px, 9999px, 45px, 0); }
            100% { clip: rect(56px, 9999px, 72px, 0); }
        }

        /* Card Spotlight */
        .card {
            position: relative;
        }
        .card::before {
            content: "";
            height: 100%;
            width: 100%;
            position: absolute;
            top: 0px;
            left: 0px;
            background: radial-gradient(800px circle at var(--mouse-x) var(--mouse-y), rgba(184, 150, 42, 0.08), transparent 40%);
            z-index: 1;
            opacity: 0;
            transition: opacity 500ms;
            pointer-events: none;
        }
        .card:hover::before {
            opacity: 1;
        }

        /* Creature Loader */
        #creature {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
        }
        #creature div {
            position: absolute;
            width: 1em;
            height: 1em;
            border-radius: 50%;
        }
    </style>
</head>
<body style="overflow: hidden;">
    <div id="scroll-progress"></div>
    <div class="noise-overlay"></div>

    <!-- Premium Anime.js v4 Loader -->
    <div id="lux-loader" class="lux-loader-container" style="position: fixed; inset: 0; background: transparent; z-index: 9999; display: flex; justify-content: center; align-items: center; overflow: hidden;">
        <div class="lux-loader-content" style="position: relative; z-index: 10;">
            <div id="creature"></div>
        </div>
        <div class="loader-curtain curtain-top" style="position: absolute; top: 0; left: 0; width: 100%; height: 51%; background: #060d14; z-index: 5;"></div>
        <div class="loader-curtain curtain-bottom" style="position: absolute; bottom: 0; left: 0; width: 100%; height: 51%; background: #060d14; z-index: 5;"></div>
    </div>

    <nav>
        <a href="/" class="logo">
            <img src="{{ asset('images/logo-dark.png') }}" alt="LuxeNet" class="logo-light-theme">
            <img src="{{ asset('images/logo-light.png') }}" alt="LuxeNet" class="logo-dark-theme">
        </a>
        <div class="nav-links hide-tablet">
            <a href="#services">Services</a>
            <a href="#domains">Domains</a>
            <a href="#vps-servers">VPS & Cloud</a>
            <a href="#projects">Projects</a>
            <a href="{{ route('meet-greet') }}">Tech Meet & Greet</a>
            <a href="{{ route('shop.catalog') }}" style="color: var(--primary); font-weight: 700;"><i class="fas fa-shopping-bag" style="margin-right: 5px; font-size: 12px;"></i>Shop</a>
            <a href="#pricing">Pricing</a>
            <a href="#contact">Contact</a>
        </div>
        <div style="display: flex; align-items: center; gap: 1rem;">

            @guest
                <a href="{{ route('login') }}" class="btn-login hide-mobile">Login</a>
                <a href="{{ route('register') }}" class="btn-login hide-mobile">Register</a>
            @endguest

            @auth
                <a href="{{ route('admin.dashboard') }}" class="btn-login hide-mobile">Dashboard</a>
                <form action="{{ route('logout') }}" method="POST" style="display: inline;" class="hide-mobile">
                    @csrf
                    <button type="submit" class="btn-login">Logout</button>
                </form>
            @endauth

            <button class="theme-toggle" id="theme-toggle" title="Toggle Theme">
                <i class="fas fa-moon"></i>
            </button>
            
            <button class="mobile-toggle" id="mobile-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Mobile Menu -->
    <div class="mobile-menu" id="mobile-menu">
        <a href="#services">Services</a>
        <a href="#domains">Domains</a>
        <a href="#vps-servers">VPS & Cloud</a>
        <a href="#projects">Projects</a>
        <a href="{{ route('meet-greet') }}">Tech Meet & Greet</a>
        <a href="{{ route('shop.catalog') }}">🛍️ Shop</a>
        <a href="#pricing">Pricing</a>
        <a href="#contact">Contact</a>
        <hr style="border: 0; border-top: 1px solid var(--border-color); margin: 10px 0;">
        @guest
            <a href="{{ route('login') }}">Login</a>
            <a href="{{ route('register') }}">Register</a>
        @endguest
        @auth
            <a href="{{ route('admin.dashboard') }}">Dashboard</a>
        @endauth

    </div>

    @if(session('success'))
    <div style="background: var(--bg-surface); color: var(--text-main); padding: 1rem 5%; text-align: center; border-bottom: 1px solid var(--border-color); margin-top: 64px; font-weight: 500;">
        <i class="fas fa-check-circle" style="color: #10b981; margin-right: 8px;"></i> {{ session('success') }}
    </div>
    @endif

        <header class="hero" style="min-height: 100vh; position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; background: transparent;">
        <img src="{{ asset('images/cloud-shaped-heads-collage.jpg') }}" alt="Background" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; filter: blur(4px); z-index: 1;">
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.7); z-index: 2;"></div>
        
        <canvas id="particle-canvas"></canvas>

        <div class="reveal" style="position: relative; z-index: 10;">
            <label class="glitch-badge" data-text="Built for Scale" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; margin-bottom: 32px; text-transform: uppercase; letter-spacing: 0.1em; background: var(--accent-glow); cursor: pointer;">Built for Scale</label>
            <h1 class="hero-title typewriter-cursor" style="color: white; margin-top: 24px; min-height: 1.2em;"></h1>
            <p class="hero-desc" style="color: rgba(255,255,255,0.8); max-width: 700px; margin: 24px auto 40px; min-height: 3em;"></p>
            <div class="hero-btns" style="display: flex; flex-wrap: wrap; gap: 14px; justify-content: center; align-items: center;">
                <a href="#domains" class="btn-primary magnetic-btn" onclick="setTimeout(() => document.getElementById('domain-search-input')?.focus(), 450)">
                    <i class="fas fa-globe" style="margin-right: 6px;"></i> Search Domains
                </a>
                <a href="{{ route('login') }}" class="btn-secondary magnetic-btn" style="background: rgba(255,255,255,0.14); border-color: rgba(255,255,255,0.3); color: white;">
                    <i class="fas fa-user-shield" style="margin-right: 6px;"></i> Login to Portal
                </a>
                <a href="#services" class="btn-secondary magnetic-btn" style="background: rgba(255,255,255,0.06); border-color: rgba(255,255,255,0.18); color: rgba(255,255,255,0.9);">View Services</a>
            </div>

            <!-- Quick Hero Domain Search Prompt -->
            <form onsubmit="event.preventDefault(); const q = document.getElementById('hero-domain-input').value.trim(); const target = document.getElementById('domain-search-input'); if (target) { if (q) target.value = q; document.getElementById('domains')?.scrollIntoView({ behavior: 'smooth' }); if (q && typeof checkDomainAvailability === 'function') { setTimeout(() => checkDomainAvailability(), 350); } else { setTimeout(() => target.focus(), 450); } }"
                  style="max-width: 540px; margin: 26px auto 0; display: flex; align-items: center; gap: 8px; background: rgba(15, 23, 42, 0.72); border: 1px solid rgba(255, 255, 255, 0.22); backdrop-filter: blur(12px); padding: 6px 6px 6px 16px; border-radius: 999px; box-shadow: 0 20px 40px -12px rgba(0,0,0,0.45);">
                <i class="fas fa-search" style="color: var(--primary); font-size: 14px;"></i>
                <input type="text" id="hero-domain-input" placeholder="Search your domain (e.g. mybrand.co.ke, .com)..." style="flex: 1; background: transparent; border: none; outline: none; color: #ffffff; font-size: 14px; min-width: 0;">
                <button type="submit" style="background: var(--primary); color: #ffffff; border: none; padding: 10px 20px; border-radius: 999px; font-size: 13px; font-weight: 700; cursor: pointer; white-space: nowrap;">Find Domain</button>
            </form>
        </div>
    </header>

    <!-- GSAP Journey Timeline -->
    <div class="gsap-journey-track hide-mobile" style="position: fixed; top: 0; left: 60px; width: 2px; height: 100vh; z-index: 10; pointer-events: none;">
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(to bottom, transparent, rgba(184, 150, 42, 0.1) 10%, rgba(184, 150, 42, 0.1) 90%, transparent);"></div>
        <div class="gsap-journey-progress" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: var(--primary); box-shadow: 0 0 15px var(--primary); transform: scaleY(0); transform-origin: top;"></div>
        
        <!-- Glowing Node that travels with the line -->
        <div class="gsap-journey-node" style="position: absolute; top: 0; left: -5px; width: 12px; height: 12px; border-radius: 50%; background: var(--bg-surface); border: 2px solid var(--primary); box-shadow: 0 0 10px var(--primary); transform: translateY(0); opacity: 0;"></div>
    </div>

    <section id="services" style="padding: 120px 5% 60px; position: relative; z-index: 20;">
        <div class="section-header reveal" style="margin-bottom: 44px;">
            <h2 style="font-size: 44px; color: var(--text-main);">Our Core Pillars.</h2>
            <p>Innovative digital solutions, robust networking, and custom software development.</p>
        </div>

        <div class="bento-showcase" id="services-bento-showcase">
            <!-- Top Row: Welcome Service Tile + Core Service Pillars -->
            <div class="bento-row-top">
                <div class="bento-tile bento-welcome bento-anim-item bento-from-left bento-delay-1">
                    <div>
                        <div style="font-size: 14px; font-weight: 700; color: #0c4a6e; letter-spacing: 0.02em; margin-bottom: 6px;">Luxenet Services</div>
                        <h3 style="font-size: clamp(1.85rem, 3vw, 2.4rem); font-weight: 800; line-height: 1.1; letter-spacing: -0.03em; margin: 0 0 12px 0; color: #0c4a6e;">Our Core<br>Services</h3>
                        <p style="font-size: 15px; line-height: 1.5; opacity: 0.85; max-width: 280px; margin: 0 0 22px 0;">End-to-end digital transformation, enterprise networking, and custom software engineering built for reliability.</p>
                        <a href="#contact" class="bento-arrow-btn bento-arrow-outline" title="Request a Consultation" aria-label="Request a Consultation">
                            <i class="fas fa-arrow-up-right-from-square" style="font-size: 14px;"></i>
                        </a>
                    </div>
                    <div style="display: flex; align-items: flex-end; justify-content: space-between; margin-top: 24px;">
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; opacity: 0.6;">Service Scope</span>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                <span style="font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: rgba(12, 74, 110, 0.1); color: #0c4a6e;">Digital</span>
                                <span style="font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: rgba(217, 119, 6, 0.14); color: #b45309;">Networks</span>
                                <span style="font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; background: rgba(15, 23, 42, 0.08); color: inherit;">Software</span>
                            </div>
                        </div>
                        <div style="width: 82px; height: 82px; border-radius: 22px; background: linear-gradient(135deg, #0c4a6e, #0284c7); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 30px; box-shadow: 0 14px 28px -8px rgba(2, 132, 199, 0.45);">
                            <i class="fas fa-layer-group"></i>
                        </div>
                    </div>
                </div>

                <div class="bento-right-stack">
                    <div class="bento-pill-bar bento-anim-item bento-from-right bento-delay-1">
                        <span>Core Service Pillars</span>
                        <a href="#contact" style="font-size: 12px; font-weight: 700; color: #ffffff; text-decoration: none; background: rgba(255,255,255,0.2); padding: 5px 14px; border-radius: 999px;">
                            Get Started <i class="fas fa-arrow-right" style="margin-left: 4px; font-size: 10px;"></i>
                        </a>
                    </div>

                    <div class="bento-stories-grid">
                        <!-- Slot 1: Digital Solutions Slider -->
                        <div class="bento-tile bento-slider-card bento-anim-item bento-from-left bento-delay-2" data-bento-slider data-interval="4400">
                            <div style="flex: 1; min-height: 0;">
                                <a href="#contact" class="bento-slide-item active">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary);">Digital Solutions</span>
                                        <i class="fas fa-lightbulb" style="color: #0284c7; font-size: 14px;"></i>
                                    </div>
                                    <div style="margin: 8px 0 4px;">
                                        <div style="font-size: 16px; font-weight: 800; line-height: 1.25;">Strategy &amp; Automation</div>
                                        <p style="font-size: 12.5px; color: var(--text-muted); margin: 6px 0 0;">Strategic digital transformation and workflow automation for modern businesses.</p>
                                    </div>
                                </a>
                                <a href="#domains" class="bento-slide-item">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: var(--primary);">Cloud &amp; Domains</span>
                                        <i class="fas fa-globe" style="color: #0284c7; font-size: 14px;"></i>
                                    </div>
                                    <div style="margin: 8px 0 4px;">
                                        <div style="font-size: 16px; font-weight: 800; line-height: 1.25;">.co.ke &amp; Global DNS</div>
                                        <p style="font-size: 12.5px; color: var(--text-muted); margin: 6px 0 0;">Instant domain registration, Cloudflare edge security, and managed SSL hosting.</p>
                                    </div>
                                </a>
                            </div>
                            <div class="bento-dots">
                                <button type="button" class="bento-dot active" aria-label="Digital Solutions"></button>
                                <button type="button" class="bento-dot" aria-label="Cloud and Domains"></button>
                            </div>
                        </div>

                        <!-- Slot 2: Amber Cloud & Managed IT Card -->
                        <div class="bento-tile bento-slider-card bento-slider-amber bento-anim-item bento-from-bottom bento-delay-3" style="grid-column: 1; grid-row: 2;" data-bento-slider data-interval="5200">
                            <div style="flex: 1; min-height: 0;">
                                <a href="#contact" class="bento-slide-item active">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.85;">Cloud &amp; Hosting</span>
                                        <i class="fas fa-server" style="font-size: 14px; opacity: 0.85;"></i>
                                    </div>
                                    <div>
                                        <div style="font-size: 16px; font-weight: 900; line-height: 1.22;">High-Uptime Infrastructure</div>
                                        <p style="font-size: 12px; font-weight: 600; opacity: 0.85; margin: 5px 0 0;">Scalable VPS, automated backups, and 99.9% uptime SLA for critical workloads.</p>
                                    </div>
                                </a>
                                <a href="#contact" class="bento-slide-item">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.85;">IT Consulting</span>
                                        <i class="fas fa-compass" style="font-size: 14px; opacity: 0.85;"></i>
                                    </div>
                                    <div>
                                        <div style="font-size: 16px; font-weight: 900; line-height: 1.22;">Architecture Audits</div>
                                        <p style="font-size: 12px; font-weight: 600; opacity: 0.85; margin: 5px 0 0;">Performance tuning, security hardening, and cloud migration roadmaps.</p>
                                    </div>
                                </a>
                            </div>
                            <div class="bento-dots">
                                <button type="button" class="bento-dot active" aria-label="Cloud Infrastructure"></button>
                                <button type="button" class="bento-dot" aria-label="IT Consulting"></button>
                            </div>
                        </div>

                        <!-- Slot 3: Tall Crimson/Navy Card — Networking -->
                        <div class="bento-tile bento-slider-card bento-slider-tall-1 bento-anim-item bento-from-right bento-delay-2" data-bento-slider data-interval="4800">
                            <div style="flex: 1; min-height: 0;">
                                <a href="#contact" class="bento-slide-item active">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #fbbf24;">Networking</span>
                                        <i class="fas fa-network-wired" style="font-size: 16px; color: #fbbf24;"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 20px; font-weight: 800; line-height: 1.2; margin: 0 0 8px; color: #ffffff;">Enterprise Infrastructure &amp; ISP</h4>
                                        <p style="font-size: 13px; line-height: 1.5; color: rgba(255,255,255,0.85); margin: 0 0 14px;">Fiber backbone, MikroTik/ISP management, structured cabling, and perimeter security.</p>
                                        <span style="display: inline-block; background: #ffffff; color: #0f172a; padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 800;">Deploy Network &rarr;</span>
                                    </div>
                                </a>
                                <a href="#contact" class="bento-slide-item">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #fbbf24;">Cybersecurity</span>
                                        <i class="fas fa-shield-halved" style="font-size: 16px; color: #fbbf24;"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 20px; font-weight: 800; line-height: 1.2; margin: 0 0 8px; color: #ffffff;">Firewalls &amp; Zero-Trust</h4>
                                        <p style="font-size: 13px; line-height: 1.5; color: rgba(255,255,255,0.85); margin: 0 0 14px;">VPN tunneling, DDoS mitigation, and segmented enterprise Wi-Fi deployments.</p>
                                        <span style="display: inline-block; background: #ffffff; color: #0f172a; padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 800;">Secure Your Site &rarr;</span>
                                    </div>
                                </a>
                            </div>
                            <div class="bento-dots">
                                <button type="button" class="bento-dot active" aria-label="Networking"></button>
                                <button type="button" class="bento-dot" aria-label="Security"></button>
                            </div>
                        </div>

                        <!-- Slot 4: Tall Light/Surface Card — Software Development -->
                        <div class="bento-tile bento-slider-card bento-slider-tall-2 bento-anim-item bento-from-right bento-delay-3" data-bento-slider data-interval="5400">
                            <div style="flex: 1; min-height: 0;">
                                <a href="#contact" class="bento-slide-item active">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #0284c7;">Software Dev</span>
                                        <i class="fas fa-code" style="font-size: 16px; color: #0284c7;"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 20px; font-weight: 800; line-height: 1.2; margin: 0 0 8px;">Custom Apps &amp; POS</h4>
                                        <p style="font-size: 13px; line-height: 1.5; color: var(--text-muted); margin: 0 0 14px;">Custom web applications, POS systems, and specialized business logic built to scale.</p>
                                        <div style="border-radius: 12px; background: linear-gradient(135deg, #0b4f6c, #1e293b); color: #ffffff; padding: 12px;">
                                            <div style="font-size: 12px; font-weight: 700; margin-bottom: 3px;">API &amp; Payment Ready</div>
                                            <div style="font-size: 11px; color: rgba(255,255,255,0.8);">M-Pesa, MoMo, Paystack &amp; ERP</div>
                                        </div>
                                    </div>
                                </a>
                                <a href="#contact" class="bento-slide-item">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <span style="font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #0284c7;">Mobile &amp; Portals</span>
                                        <i class="fas fa-mobile-screen" style="font-size: 16px; color: #0284c7;"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-size: 20px; font-weight: 800; line-height: 1.2; margin: 0 0 8px;">Client &amp; Partner Portals</h4>
                                        <p style="font-size: 13px; line-height: 1.5; color: var(--text-muted); margin: 0 0 14px;">Self-service dashboards, billing automation, and real-time analytics suites.</p>
                                        <div style="border-radius: 12px; background: linear-gradient(135deg, #0284c7, #0c4a6e); color: #ffffff; padding: 12px;">
                                            <div style="font-size: 12px; font-weight: 700; margin-bottom: 3px;">Full-Stack Delivery</div>
                                            <div style="font-size: 11px; color: rgba(255,255,255,0.8);">Web, iOS, Android &amp; Cloud</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="bento-dots">
                                <button type="button" class="bento-dot active" aria-label="Custom Apps"></button>
                                <button type="button" class="bento-dot" aria-label="Client Portals"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Middle Row: Managed Support Tile + Mini-Stack + Full-Stack Feature Card -->
            <div class="bento-row-mid">
                <a href="#contact" class="bento-tile bento-media-tile bento-anim-item bento-from-left bento-delay-3" style="text-decoration: none;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <span style="font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #fbbf24;">24/7 NOC</span>
                        <span style="width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,0.12); display: inline-flex; align-items: center; justify-content: center; color: #ffffff;">
                            <i class="fas fa-headset"></i>
                        </span>
                    </div>
                    <div>
                        <h4 style="font-size: 20px; font-weight: 800; margin: 0 0 6px; color: #ffffff;">Managed Support &amp; Monitoring</h4>
                        <p style="font-size: 13px; color: rgba(255,255,255,0.75); margin: 0;">Proactive network telemetry, SLA-backed response, and ongoing maintenance.</p>
                    </div>
                </a>

                <div class="bento-mini-stack bento-anim-item bento-from-bottom bento-delay-4">
                    <div class="bento-tile bento-mini-tile">
                        <div style="font-size: 11px; font-weight: 700; color: #0284c7; text-transform: uppercase; letter-spacing: 0.08em;">Security First</div>
                        <div style="font-size: 15px; font-weight: 800; margin-top: 4px;">Zero-Trust &amp; DDoS</div>
                    </div>
                    <div class="bento-tile bento-mini-tile dark">
                        <div style="font-size: 11px; font-weight: 700; color: #fbbf24; text-transform: uppercase; letter-spacing: 0.08em;">Turnkey Delivery</div>
                        <div style="font-size: 15px; font-weight: 800; margin-top: 4px;">Design to Deployment</div>
                    </div>
                </div>

                <div class="bento-tile bento-feature-dark bento-anim-item bento-from-right bento-delay-4">
                    <div>
                        <h3 style="font-size: clamp(1.5rem, 2.6vw, 2rem); font-weight: 800; margin: 0 0 12px 0; color: #ffffff;">Full-Stack Technology Partner</h3>
                        <p style="font-size: 14.5px; line-height: 1.65; color: rgba(255, 255, 255, 0.86); margin: 0; max-width: 540px;">
                            We unify digital strategy, high-availability networking, and custom software engineering under one roof. Whether launching an ISP network, automating operations, or scaling an enterprise web suite, our team delivers cohesive, production-ready systems.
                        </p>
                    </div>
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-top: 22px; gap: 12px;">
                        <div style="display: flex; align-items: center;">
                            <span style="width: 34px; height: 34px; border-radius: 50%; background: #fbbf24; color: #0f172a; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #0b486b;"><i class="fas fa-lightbulb"></i></span>
                            <span style="width: 34px; height: 34px; border-radius: 50%; background: #38bdf8; color: #0f172a; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #0b486b; margin-left: -10px;"><i class="fas fa-network-wired"></i></span>
                            <span style="width: 34px; height: 34px; border-radius: 50%; background: #34d399; color: #0f172a; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #0b486b; margin-left: -10px;"><i class="fas fa-code"></i></span>
                            <span style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.85); margin-left: 10px;">Ready to build with Luxenet?</span>
                        </div>
                        <a href="#contact" class="bento-arrow-btn bento-arrow-white" title="Start a Project" aria-label="Start a Project">
                            <i class="fas fa-arrow-up-right-from-square" style="font-size: 14px;"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const showcase = document.getElementById('services-bento-showcase');
        if (showcase) {
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            showcase.classList.add('bento-assembled');
                            observer.unobserve(showcase);
                        }
                    });
                }, { threshold: 0.14 });
                observer.observe(showcase);
            } else {
                showcase.classList.add('bento-assembled');
            }
        }

        document.querySelectorAll('#services-bento-showcase [data-bento-slider]').forEach(function(slider) {
            const slides = slider.querySelectorAll('.bento-slide-item');
            const dots = slider.querySelectorAll('.bento-dot');
            if (slides.length <= 1) return;

            let current = 0;
            const intervalMs = parseInt(slider.getAttribute('data-interval') || '4500', 10);
            let timer = null;

            function goTo(index) {
                slides[current].classList.remove('active');
                if (dots[current]) dots[current].classList.remove('active');
                current = (index + slides.length) % slides.length;
                slides[current].classList.add('active');
                if (dots[current]) dots[current].classList.add('active');
            }

            function start() {
                if (timer) clearInterval(timer);
                timer = setInterval(function() { goTo(current + 1); }, intervalMs);
            }

            dots.forEach(function(dot, idx) {
                dot.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    goTo(idx);
                    start();
                });
            });

            slider.addEventListener('mouseenter', function() {
                if (timer) clearInterval(timer);
            });
            slider.addEventListener('mouseleave', start);

            start();
        });
    });
    </script>

    {{-- ===== FEATURED HARDWARE SHOP SECTION ===== --}}
    @php
        $featuredProducts = \App\Models\Product::where('stock', '>', 0)->latest()->take(3)->get();
    @endphp
    @if($featuredProducts->count() > 0)
    <section id="shop" style="padding: 100px 5%; background: #060d14; position: relative; z-index: 20; overflow: hidden;">
        {{-- Subtle background glow --}}
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 600px; height: 400px; background: radial-gradient(ellipse, rgba(184,150,42,0.06) 0%, transparent 70%); pointer-events: none;"></div>

        <div style="max-width: 1200px; margin: 0 auto;">
            <div class="section-header reveal" style="margin-bottom: 50px;">
                <label class="glitch-badge" data-text="Hardware & Networking" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 20px;">Hardware & Networking</label>
                <h2 style="font-size: clamp(2rem, 5vw, 2.8rem); font-weight: 800; letter-spacing: -0.03em; color: var(--text-main);">Luxenet Shop.</h2>
                <p style="color: var(--text-muted); font-size: 17px; max-width: 560px; margin: 12px auto 0;">Premium cables, routers, and networking accessories — directly sourced and tested by our engineers.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 28px; margin-bottom: 48px;">
                @foreach($featuredProducts as $product)
                <a href="{{ route('shop.show', $product) }}" class="card reveal" style="padding: 0; overflow: hidden; display: flex; flex-direction: column; border-radius: 20px; border: 1px solid rgba(255,255,255,0.06); background: rgba(255,255,255,0.02); text-decoration: none; transition: all 0.35s cubic-bezier(0.4,0,0.2,1);" onmouseover="this.style.borderColor='var(--primary)'; this.style.transform='translateY(-6px)'; this.style.boxShadow='0 12px 40px -10px rgba(184,150,42,0.15)';" onmouseout="this.style.borderColor='rgba(255,255,255,0.06)'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                    <div style="position: relative; padding-bottom: 65%; background: rgba(255,255,255,0.01); overflow: hidden; border-bottom: 1px solid rgba(255,255,255,0.04);">
                        @if($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" style="position:absolute; top:0; left:0; width:100%; height:100%; object-fit:cover; transition: transform 0.5s ease;" onmouseover="this.style.transform='scale(1.05)';" onmouseout="this.style.transform='scale(1)';">
                        @else
                            <div style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center;">
                                <i class="fas fa-network-wired" style="font-size: 3rem; color: rgba(255,255,255,0.08);"></i>
                            </div>
                        @endif
                    </div>
                    <div style="padding: 22px; flex-grow: 1; display: flex; flex-direction: column;">
                        <h3 style="font-size: 1.1rem; font-weight: 700; color: white; margin-bottom: 8px; line-height: 1.3;">{{ $product->name }}</h3>
                        <p style="font-size: 13px; color: rgba(255,255,255,0.45); line-height: 1.5; margin-bottom: 18px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; flex-grow: 1;">{{ $product->description }}</p>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.05);">
                            <span style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">{{ $product->getFormattedUsdPrice() }}</span>
                            <span style="font-size: 12px; font-weight: 600; color: var(--primary); display: flex; align-items: center; gap: 5px;">View <i class="fas fa-arrow-right" style="font-size: 10px;"></i></span>
                        </div>
                    </div>
                </a>
                @endforeach
            </div>

            <div class="reveal" style="text-align: center;">
                <a href="{{ route('shop.catalog') }}" class="btn-primary magnetic-btn" style="display: inline-flex; align-items: center; gap: 10px;">
                    <i class="fas fa-shopping-bag"></i> View Full Catalog
                </a>
            </div>
        </div>
    </section>
    @endif
    {{-- ===== END SHOP SECTION ===== --}}

    {{-- ===== DOMAIN AVAILABILITY SEARCH SECTION ===== --}}
    <section id="domains" style="background: var(--navy); padding: 90px 5%; position: relative; z-index: 20; border-top: 1px solid rgba(255,255,255,0.06);">
        <div style="max-width: 960px; margin: 0 auto;">
            <div class="section-header reveal" style="text-align: center; margin-bottom: 36px;">
                <label class="glitch-badge" data-text="Domain Registration" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 16px;">Domain Registration</label>
                <h2 style="font-size: clamp(2rem, 4.5vw, 2.75rem); font-weight: 800; letter-spacing: -0.03em; color: var(--text-main);">Find Your Perfect Domain Name.</h2>
                <p style="color: var(--text-muted); font-size: 16px; max-width: 620px; margin: 10px auto 0;">Check live availability instantly and register your business domain with LuxeNetworks.</p>
            </div>

            <div class="reveal domain-search-card" style="background: rgba(10, 20, 30, 0.72); backdrop-filter: blur(16px); border: 1px solid rgba(184, 150, 42, 0.28); border-radius: 20px; padding: 28px; box-shadow: 0 20px 50px rgba(0,0,0,0.35);">
                <form id="domain-search-form" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: stretch;">
                    <div style="flex: 1 1 280px; position: relative;">
                        <input
                            type="text"
                            id="domain-search-input"
                            placeholder="Search a domain (e.g. mycompany.com, brand.co.ke, shop.ug)"
                            style="width: 100%; height: 52px; padding: 0 18px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.14); background: #07111c; color: #ffffff; font-size: 15px; outline: none;"
                            required
                        >
                    </div>
                    <button
                        type="submit"
                        id="domain-search-btn"
                        style="height: 52px; padding: 0 28px; border-radius: 12px; border: none; background: var(--primary); color: #060d14; font-weight: 800; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;"
                    >
                        <i class="fas fa-search"></i> Check Availability
                    </button>
                </form>

                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; align-items: center;">
                    <span style="font-size: 12px; color: var(--text-muted); margin-right: 4px;">Popular extensions:</span>
                    @foreach(['.com', '.co.ke', '.ug', '.co.ug', '.net', '.org', '.io', '.africa'] as $ext)
                        <button
                            type="button"
                            class="domain-ext-chip"
                            data-ext="{{ $ext }}"
                            style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.12); color: #e2e8f0; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 600; cursor: pointer;"
                        >{{ $ext }}</button>
                    @endforeach
                    <a href="{{ route('domain.portal') }}" style="margin-left:auto;font-size:12px;font-weight:700;color:var(--primary);text-decoration:none;">
                        <i class="fas fa-user-shield" style="margin-right:4px;"></i> My Domains Portal &rarr;
                    </a>
                </div>

                <div id="domain-search-result" style="display: none; margin-top: 22px; padding: 20px; border-radius: 14px; border: 1px solid rgba(255,255,255,0.1); background: rgba(6, 13, 20, 0.85);"></div>
            </div>
        </div>
    </section>

    <!-- Domain Semi-Account Login / Purchase Approval Modal -->
    <div id="domainOrderModal" style="display:none;position:fixed;inset:0;z-index:2500;background:rgba(0,0,0,0.7);backdrop-filter:blur(8px);justify-content:center;align-items:center;padding:16px;">
        <div class="domain-modal-card" style="width:100%;max-width:460px;background:#0c1724;border:1px solid rgba(184,150,42,0.35);border-radius:18px;padding:28px;position:relative;color:#e2e8f0;box-shadow:0 24px 60px rgba(0,0,0,0.6);">
            <button type="button" onclick="document.getElementById('domainOrderModal').style.display='none';" style="position:absolute;top:14px;right:16px;background:none;border:none;color:#94a3b8;font-size:22px;cursor:pointer;">&times;</button>
            <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;color:var(--primary);margin-bottom:6px;">Domain Semi-Account</div>
            <h3 style="margin:0 0 6px;font-size:20px;color:#fff;">Register <span id="modal-domain-name" style="color:var(--primary);"></span></h3>
            <p style="margin:0 0 18px;font-size:13px;color:#94a3b8;">Price: <strong id="modal-domain-price" style="color:#fff;"></strong> &bull; An automated WhatsApp approval request is sent to our team.</p>

            <div style="display:flex;gap:8px;margin-bottom:18px;">
                <button type="button" id="tab-register-btn" onclick="window.__setDomainAuthMode('register')" style="flex:1;padding:9px;border-radius:8px;border:1px solid var(--primary);background:var(--primary);color:#060d14;font-weight:800;font-size:12px;cursor:pointer;">Create Semi-Account</button>
                <button type="button" id="tab-login-btn" onclick="window.__setDomainAuthMode('login')" style="flex:1;padding:9px;border-radius:8px;border:1px solid rgba(255,255,255,0.15);background:transparent;color:#e2e8f0;font-weight:700;font-size:12px;cursor:pointer;">Existing Account Login</button>
            </div>

            <form id="domain-order-form">
                <input type="hidden" id="order-auth-mode" value="register">
                <input type="hidden" id="order-domain-name" value="">

                <div id="register-only-fields">
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:11px;font-weight:700;color:#cbd5e1;margin-bottom:5px;text-transform:uppercase;">Full Name</label>
                        <input type="text" id="order-name" placeholder="John Doe" style="width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:#060d14;color:#fff;font-size:14px;">
                    </div>
                    <div style="margin-bottom:12px;">
                        <label style="display:block;font-size:11px;font-weight:700;color:#cbd5e1;margin-bottom:5px;text-transform:uppercase;">WhatsApp Phone Number</label>
                        <input type="text" id="order-phone" placeholder="+256700000000" style="width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:#060d14;color:#fff;font-size:14px;">
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#cbd5e1;margin-bottom:5px;text-transform:uppercase;">Email Address</label>
                    <input type="email" id="order-email" required placeholder="you@company.com" style="width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:#060d14;color:#fff;font-size:14px;">
                </div>
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#cbd5e1;margin-bottom:5px;text-transform:uppercase;">Password (min 6 chars)</label>
                    <input type="password" id="order-password" required placeholder="••••••••" style="width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:#060d14;color:#fff;font-size:14px;">
                </div>

                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#cbd5e1;margin-bottom:5px;text-transform:uppercase;">Payment Method</label>
                    <select id="order-gateway" style="width:100%;box-sizing:border-box;padding:10px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.14);background:#060d14;color:#fff;font-size:14px;">
                        <option value="paystack">Paystack (Card / Bank - USD)</option>
                        <option value="iotech">ioTec Pay (Uganda Mobile Money - UGX)</option>
                    </select>
                </div>

                <div id="order-error-box" style="display:none;margin-bottom:12px;padding:10px;border-radius:8px;background:rgba(239,68,68,0.16);color:#fca5a5;font-size:12.5px;"></div>

                <button type="submit" id="order-submit-btn" style="width:100%;padding:12px;border:none;border-radius:10px;background:var(--primary);color:#060d14;font-weight:800;font-size:14px;cursor:pointer;">
                    Submit &amp; Request Approval
                </button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('domain-search-form');
            const input = document.getElementById('domain-search-input');
            const btn = document.getElementById('domain-search-btn');
            const resultBox = document.getElementById('domain-search-result');
            const csrfToken = "{{ csrf_token() }}";
            const isDomainLoggedIn = {{ session()->has('domain_client_id') ? 'true' : 'false' }};

            document.querySelectorAll('.domain-ext-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const ext = chip.getAttribute('data-ext');
                    let val = (input.value || '').trim().replace(/^https?:\/\//i, '').replace(/^www\./i, '');
                    const base = val ? val.split('.')[0] : 'mybusiness';
                    input.value = base + ext;
                    input.focus();
                });
            });

            window.__setDomainAuthMode = function (mode) {
                document.getElementById('order-auth-mode').value = mode;
                const regFields = document.getElementById('register-only-fields');
                const regBtn = document.getElementById('tab-register-btn');
                const logBtn = document.getElementById('tab-login-btn');
                if (mode === 'login') {
                    regFields.style.display = 'none';
                    logBtn.style.background = 'var(--primary)';
                    logBtn.style.color = '#060d14';
                    logBtn.style.borderColor = 'var(--primary)';
                    regBtn.style.background = 'transparent';
                    regBtn.style.color = '#e2e8f0';
                    regBtn.style.borderColor = 'rgba(255,255,255,0.15)';
                } else {
                    regFields.style.display = 'block';
                    regBtn.style.background = 'var(--primary)';
                    regBtn.style.color = '#060d14';
                    regBtn.style.borderColor = 'var(--primary)';
                    logBtn.style.background = 'transparent';
                    logBtn.style.color = '#e2e8f0';
                    logBtn.style.borderColor = 'rgba(255,255,255,0.15)';
                }
            };

            window.__openDomainOrder = async function (domainName, priceFormatted) {
                if (isDomainLoggedIn) {
                    const res = await fetch("{{ route('domain.order') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({ domain_name: domainName })
                    });
                    const data = await res.json();
                    if (data.success && data.redirect) {
                        window.location.href = data.redirect;
                        return;
                    }
                }
                document.getElementById('modal-domain-name').textContent = domainName;
                document.getElementById('modal-domain-price').textContent = priceFormatted;
                document.getElementById('order-domain-name').value = domainName;
                document.getElementById('order-error-box').style.display = 'none';
                document.getElementById('domainOrderModal').style.display = 'flex';
            };

            const orderForm = document.getElementById('domain-order-form');
            if (orderForm) {
                orderForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const errBox = document.getElementById('order-error-box');
                    const submitBtn = document.getElementById('order-submit-btn');
                    errBox.style.display = 'none';
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting & notifying WhatsApp...';

                    try {
                        const payload = {
                            auth_mode: document.getElementById('order-auth-mode').value,
                            domain_name: document.getElementById('order-domain-name').value,
                            name: document.getElementById('order-name').value,
                            phone: document.getElementById('order-phone').value,
                            email: document.getElementById('order-email').value,
                            password: document.getElementById('order-password').value,
                            gateway: document.getElementById('order-gateway').value
                        };
                        const res = await fetch("{{ route('domain.order') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify(payload)
                        });
                        const data = await res.json();
                        if (!res.ok || !data.success) {
                            const firstErr = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Could not complete order.');
                            errBox.textContent = firstErr;
                            errBox.style.display = 'block';
                            return;
                        }
                        window.location.href = data.redirect;
                    } catch (err) {
                        errBox.textContent = 'Network error. Please try again.';
                        errBox.style.display = 'block';
                    } finally {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Submit & Request Approval';
                    }
                });
            }

            async function searchDomain(domain) {
                resultBox.style.display = 'block';
                resultBox.innerHTML = '<div style="color:#94a3b8;font-size:14px;"><i class="fas fa-spinner fa-spin" style="margin-right:8px;color:var(--primary);"></i>Checking live availability for <strong>' + domain.replace(/</g, '&lt;') + '</strong>...</div>';
                btn.disabled = true;

                try {
                    const res = await fetch("{{ route('domain.search') }}?domain=" + encodeURIComponent(domain), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();

                    if (!res.ok || data.error) {
                        resultBox.innerHTML = '<div style="color:#f87171;font-size:14px;font-weight:600;"><i class="fas fa-exclamation-circle" style="margin-right:6px;"></i>' + (data.error || 'Could not check domain availability.') + '</div>';
                        return;
                    }

                    if (data.available) {
                        resultBox.innerHTML =
                            '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">' +
                                '<div>' +
                                    '<span style="display:inline-block;padding:3px 10px;border-radius:999px;background:rgba(16,185,129,0.18);color:#34d399;font-size:11px;font-weight:800;letter-spacing:0.06em;margin-bottom:8px;">AVAILABLE</span>' +
                                    '<div style="font-size:20px;font-weight:800;color:#ffffff;">' + data.domain + '</div>' +
                                    '<div style="font-size:13px;color:#94a3b8;margin-top:4px;">Login or create a semi-account to submit for instant approval</div>' +
                                '</div>' +
                                '<div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">' +
                                    '<div style="text-align:right;">' +
                                        '<div style="font-size:11px;color:#94a3b8;text-transform:uppercase;letter-spacing:0.05em;">Registration Price</div>' +
                                        '<div style="font-size:22px;font-weight:800;color:var(--primary);">' + data.price_formatted + '</div>' +
                                    '</div>' +
                                    '<button type="button" onclick="window.__openDomainOrder(\'' + data.domain + '\', \'' + data.price_formatted + '\')" style="padding:12px 20px;border:none;border-radius:10px;background:var(--primary);color:#060d14;font-weight:800;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">' +
                                        '<i class="fas fa-lock"></i> Login &amp; Order Domain' +
                                    '</button>' +
                                '</div>' +
                            '</div>';
                    } else {
                        const baseName = data.domain.split('.')[0];
                        resultBox.innerHTML =
                            '<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">' +
                                '<div>' +
                                    '<span style="display:inline-block;padding:3px 10px;border-radius:999px;background:rgba(239,68,68,0.18);color:#f87171;font-size:11px;font-weight:800;letter-spacing:0.06em;margin-bottom:8px;">UNAVAILABLE</span>' +
                                    '<div style="font-size:20px;font-weight:800;color:#ffffff;">' + data.domain + '</div>' +
                                    '<div style="font-size:13px;color:#94a3b8;margin-top:4px;">This domain is already registered. Try another extension:</div>' +
                                '</div>' +
                                '<div style="display:flex;gap:8px;flex-wrap:wrap;">' +
                                    ['.co.ke', '.ug', '.net', '.org', '.io'].map(function (ext) {
                                        return '<button type="button" onclick="window.__retryDomain(\'' + baseName + ext + '\')" style="padding:8px 12px;border-radius:8px;border:1px solid rgba(255,255,255,0.15);background:rgba(255,255,255,0.06);color:#fff;font-size:12px;font-weight:600;cursor:pointer;">' + baseName + ext + '</button>';
                                    }).join('') +
                                '</div>' +
                            '</div>';
                    }
                } catch (err) {
                    resultBox.innerHTML = '<div style="color:#f87171;font-size:14px;">Network error while checking domain availability. Please try again.</div>';
                } finally {
                    btn.disabled = false;
                }
            }

            window.__retryDomain = function (domain) {
                input.value = domain;
                searchDomain(domain);
            };

            if (form) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const domain = (input.value || '').trim();
                    if (domain) searchDomain(domain);
                });
            }
        })();
    </script>

    {{-- ===== VPS & CLOUD SERVICES SECTION (LUXE SERVER HOSTING) ===== --}}
    <section id="vps-servers" style="background: var(--bg-surface); padding: 120px 5%; position: relative; z-index: 20; overflow: hidden;">
        <div style="position: absolute; top: 0; right: 0; width: 500px; height: 500px; background: radial-gradient(circle, rgba(184,150,42,0.05) 0%, transparent 70%); pointer-events: none;"></div>

        <div style="max-width: 1200px; margin: 0 auto;">
            <div class="section-header reveal" style="text-align: center; margin-bottom: 60px;">
                <label class="glitch-badge" data-text="LUXE Infrastructure" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 20px;">LUXE Infrastructure</label>
                <h2 style="font-size: clamp(2.2rem, 5vw, 3rem); font-weight: 800; letter-spacing: -0.03em; color: var(--text-main);">VPS & Cloud Server Services.</h2>
                <p style="color: var(--text-muted); font-size: 17px; max-width: 680px; margin: 12px auto 0;">Enterprise German high-performance cloud servers powered by AMD EPYC processors, 100% NVMe storage, and high-speed network connectivity (100 Mbps up to 1 Gbps max).</p>
            </div>

            {{-- 1. INTERACTIVE CUSTOM VPS SLIDER CONFIGURATOR --}}
            <div class="reveal" style="background: rgba(10, 20, 30, 0.6); backdrop-filter: blur(16px); border: 1px solid rgba(184, 150, 42, 0.25); border-radius: 24px; padding: 40px; margin-bottom: 70px; box-shadow: 0 20px 50px rgba(0,0,0,0.4); position: relative;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.08);">
                    <div>
                        <span style="background: rgba(184,150,42,0.15); color: var(--primary); padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;"><i class="fas fa-sliders-h" style="margin-right: 6px;"></i> Custom Configurator</span>
                        <h3 style="font-size: 1.8rem; font-weight: 700; color: white; margin-top: 10px;">Build Your Custom Server</h3>
                    </div>
                    <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 8px 16px; border-radius: 12px; font-size: 13px; color: rgba(255,255,255,0.7);">
                        <i class="fas fa-shield-alt" style="color: var(--primary); margin-right: 6px;"></i> Infrastructure SLA: <strong style="color: white;">100% Guaranteed Uptime</strong>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 40px;">
                    {{-- SLIDERS COLUMN --}}
                    <div style="display: flex; flex-direction: column; gap: 28px;">
                        
                        {{-- CPU Slider --}}
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 20px; border-radius: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <label style="font-weight: 700; color: white; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-microchip" style="color: var(--primary);"></i> CPU Cores
                                </label>
                                <span id="vps-cpu-val" style="font-weight: 800; color: var(--primary); font-size: 18px; background: rgba(184,150,42,0.1); padding: 2px 12px; border-radius: 8px;">4 Cores</span>
                            </div>
                            <input type="range" id="vps-cpu-slider" min="0" max="6" step="1" value="0" style="width: 100%; accent-color: var(--primary); cursor: pointer; height: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 8px;">
                                <span>4 Cores</span>
                                <span>8 Cores</span>
                                <span>16 Cores</span>
                                <span>32 Cores</span>
                            </div>
                            <div style="font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 8px; display: flex; justify-content: space-between;">
                                <span>AMD EPYC™ High-Frequency Processors</span>
                                <span style="color: #10b981; font-weight: 600;">Dedicated Allocation</span>
                            </div>
                        </div>

                        {{-- RAM Slider --}}
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 20px; border-radius: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <label style="font-weight: 700; color: white; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-memory" style="color: var(--primary);"></i> RAM Memory
                                </label>
                                <span id="vps-ram-val" style="font-weight: 800; color: var(--primary); font-size: 18px; background: rgba(184,150,42,0.1); padding: 2px 12px; border-radius: 8px;">8 GB RAM</span>
                            </div>
                            <input type="range" id="vps-ram-slider" min="0" max="5" step="1" value="0" style="width: 100%; accent-color: var(--primary); cursor: pointer; height: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 8px;">
                                <span>8 GB</span>
                                <span>30 GB</span>
                                <span>60 GB</span>
                                <span>128 GB</span>
                            </div>
                            <div style="font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 8px; display: flex; justify-content: space-between;">
                                <span>High-Speed ECC DDR5 Memory</span>
                                <span style="color: #10b981; font-weight: 600;">Unthrottled Bus</span>
                            </div>
                        </div>

                        {{-- Storage Slider --}}
                        <div style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); padding: 20px; border-radius: 16px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <label style="font-weight: 700; color: white; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-hdd" style="color: var(--primary);"></i> Storage Space
                                </label>
                                <span id="vps-storage-val" style="font-weight: 800; color: var(--primary); font-size: 18px; background: rgba(184,150,42,0.1); padding: 2px 12px; border-radius: 8px;">100 GB NVMe</span>
                            </div>
                            <input type="range" id="vps-storage-slider" min="0" max="4" step="1" value="0" style="width: 100%; accent-color: var(--primary); cursor: pointer; height: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 8px;">
                                <span>100 GB</span>
                                <span>200 GB</span>
                                <span>400 GB</span>
                                <span>1600 GB</span>
                            </div>
                            <div style="font-size: 12px; color: rgba(255,255,255,0.5); margin-top: 8px; display: flex; justify-content: space-between;">
                                <span>PCIe Gen4 Enterprise NVMe</span>
                                <span style="color: #10b981; font-weight: 600;">High IOPS Storage</span>
                            </div>
                        </div>

                    </div>

                    {{-- SUMMARY & DEPLOY COLUMN --}}
                    <div style="display: flex; flex-direction: column; justify-content: space-between; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.08); padding: 30px; border-radius: 20px;">
                        <div>
                            <h4 style="font-size: 1.2rem; font-weight: 700; color: white; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-server" style="color: var(--primary);"></i> Server Summary & Options
                            </h4>

                            <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 24px;">
                                <div style="display: flex; justify-content: space-between; font-size: 14px; border-bottom: 1px dashed rgba(255,255,255,0.08); padding-bottom: 8px;">
                                    <span style="color: rgba(255,255,255,0.6);">CPU Compute Plan:</span>
                                    <strong id="vps-calc-cpu-price" style="color: white;">$4.00 / mo</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px; border-bottom: 1px dashed rgba(255,255,255,0.08); padding-bottom: 8px;">
                                    <span style="color: rgba(255,255,255,0.6);">RAM Memory Plan:</span>
                                    <strong id="vps-calc-ram-price" style="color: white;">$5.00 / mo</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px; border-bottom: 1px dashed rgba(255,255,255,0.08); padding-bottom: 8px;">
                                    <span style="color: rgba(255,255,255,0.6);">NVMe Storage Plan:</span>
                                    <strong id="vps-calc-storage-price" style="color: white;">$8.00 / mo</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 14px; border-bottom: 1px dashed rgba(255,255,255,0.08); padding-bottom: 8px;">
                                    <span style="color: rgba(255,255,255,0.6);">Bandwidth Transfer:</span>
                                    <strong style="color: #10b981;">100 Mbps (Up to 1 Gbps Max)</strong>
                                </div>
                            </div>

                            {{-- Select OS and Region --}}
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 24px;">
                                <div>
                                    <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 6px;">Operating System</label>
                                    <select id="vps-os-select" style="width: 100%; background: #0e1726; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 10px; border-radius: 8px; font-size: 13px;">
                                        <option value="Ubuntu 24.04 LTS">Ubuntu 24.04 LTS</option>
                                        <option value="Debian 12">Debian 12</option>
                                        <option value="AlmaLinux 9">AlmaLinux 9</option>
                                        <option value="Windows Server 2022">Windows Server 2022</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 6px;">Location</label>
                                    <select id="vps-loc-select" style="width: 100%; background: #0e1726; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 10px; border-radius: 8px; font-size: 13px;">
                                        <option value="EU (Germany)">EU (Germany)</option>
                                        <option value="US (Central)">US (Central)</option>
                                        <option value="Asia (Singapore)">Asia (Singapore)</option>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-bottom: 24px;">
                                <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 6px;">Server Hostname</label>
                                <input type="text" id="vps-hostname-input" placeholder="e.g. node1.myserver.com" value="vps-custom.luxenet.cloud" style="width: 100%; background: #0e1726; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 10px; border-radius: 8px; font-size: 13px;">
                            </div>
                        </div>

                        <div style="background: rgba(184,150,42,0.08); border: 1px solid var(--primary); padding: 20px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 13px; color: rgba(255,255,255,0.7); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px;">Total Monthly Price</div>
                            <div style="font-size: 2.2rem; font-weight: 800; color: var(--primary);" id="vps-total-display">$17.00 <span style="font-size: 14px; color: rgba(255,255,255,0.6); font-weight: 400;">/ month</span></div>
                            <div style="font-size: 11px; color: #10b981; margin-top: 4px; font-weight: 600;"><i class="fas fa-check-circle"></i> Complete Server Package (Includes CPU, RAM & Storage)</div>
                            
                            <button id="btn-vps-deploy-custom" onclick="triggerCustomVpsPaystack()" class="btn-primary magnetic-btn" style="width: 100%; margin-top: 18px; padding: 14px; font-size: 16px; font-weight: 700; justify-content: center; display: flex; align-items: center; gap: 10px;">
                                <i class="fas fa-bolt"></i> Order & Deploy
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    {{-- ===== END VPS & CLOUD SERVICES SECTION ===== --}}

    {{-- Paystack / IOtech VPS Direct Checkout Modal --}}
    <div id="vps-checkout-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(12px); z-index: 10000; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: #09131d; border: 1px solid rgba(184, 150, 42, 0.4); width: 100%; max-width: 520px; border-radius: 24px; padding: 32px; box-shadow: 0 25px 60px rgba(0,0,0,0.6); position: relative; max-height: 92vh; overflow-y: auto;">
            <button onclick="closeVpsModal()" style="position: absolute; top: 20px; right: 20px; background: rgba(255,255,255,0.1); border: none; color: white; width: 32px; height: 32px; border-radius: 50%; cursor: pointer;">&times;</button>
            
            <div style="text-align: center; margin-bottom: 24px;">
                <i class="fas fa-server" style="font-size: 2.2rem; color: var(--primary); margin-bottom: 12px;"></i>
                <h3 style="font-size: 1.5rem; font-weight: 800; color: white;">Confirm Server Provisioning</h3>
                <p style="font-size: 13px; color: rgba(255,255,255,0.6); margin-top: 4px;">Instant Automated Deployment</p>
            </div>

            <form id="vps-checkout-form" onsubmit="submitVpsOrder(event)">
                <input type="hidden" id="modal-plan-name">
                <input type="hidden" id="modal-vcpus">
                <input type="hidden" id="modal-ram-gb">
                <input type="hidden" id="modal-storage-gb">
                <input type="hidden" id="modal-total-price">

                <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 16px; border-radius: 12px; margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px;">
                        <span style="color: rgba(255,255,255,0.6);">Selected Plan:</span>
                        <strong id="modal-summary-plan" style="color: white;">-</strong>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px;">
                        <span style="color: rgba(255,255,255,0.6);">Specs:</span>
                        <span id="modal-summary-specs" style="color: var(--primary); font-weight: 600;">-</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 15px; font-weight: 700; border-top: 1px dashed rgba(255,255,255,0.1); padding-top: 8px; margin-top: 8px;">
                        <span style="color: white;">Total Monthly Charge:</span>
                        <span id="modal-summary-price" style="color: var(--primary); font-size: 1.2rem;">$0.00</span>
                    </div>
                    <div id="modal-local-price" style="text-align:right; font-size:12px; color: rgba(255,255,255,0.4); margin-top:4px;"></div>
                </div>

                {{-- Country / Gateway Selector --}}
                <div style="margin-bottom: 20px;">
                    <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 10px;">Your Location &amp; Payment Gateway</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <label id="vps-country-global" onclick="selectVpsCountry('GLOBAL')" style="cursor:pointer; border: 2px solid rgba(184,150,42,0.6); border-radius: 10px; padding: 12px; display:flex; align-items:center; gap:8px; background: rgba(184,150,42,0.08); transition: all 0.2s;">
                            <span style="font-size:1.3rem;">🌐</span>
                            <div>
                                <div style="font-size:13px; font-weight:700; color:white;">Global</div>
                                <div style="font-size:11px; color:rgba(255,255,255,0.5);">Paystack</div>
                            </div>
                        </label>
                        <label id="vps-country-ug" onclick="selectVpsCountry('UG')" style="cursor:pointer; border: 2px solid rgba(255,255,255,0.1); border-radius: 10px; padding: 12px; display:flex; align-items:center; gap:8px; background: rgba(255,255,255,0.02); transition: all 0.2s;">
                            <span style="font-size:1.3rem;">🇺🇬</span>
                            <div>
                                <div style="font-size:13px; font-weight:700; color:white;">Uganda</div>
                                <div style="font-size:11px; color:rgba(255,255,255,0.5);">IOtech (UGX)</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- IOtech phone input (shown for Uganda only) --}}
                <div id="vps-iotech-fields" style="display:none; margin-bottom: 16px;">
                    <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 4px;">Uganda Mobile Money Number</label>
                    <input type="tel" id="vps-iotech-phone" placeholder="e.g. 0712 345 678" style="width: 100%; background: #04080e; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 12px; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                    <small style="color:rgba(255,255,255,.38); font-size:11px; margin-top:4px; display:block;">An M-Pesa/MTN MoMo prompt will be sent to this number.</small>
                </div>

                <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 24px;">
                    <div>
                        <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 4px;">Email Address for Server Credentials</label>
                        <input type="email" id="modal-customer-email" required value="{{ auth()->check() ? auth()->user()->email : '' }}" placeholder="your-email@domain.com" style="width: 100%; background: #04080e; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 12px; border-radius: 8px; font-size: 14px;">
                    </div>
                    <div>
                        <label style="font-size: 12px; font-weight: 600; color: rgba(255,255,255,0.7); display: block; margin-bottom: 4px;">Server Hostname</label>
                        <input type="text" id="modal-server-hostname" placeholder="srv1.mycompany.com" style="width: 100%; background: #04080e; border: 1px solid rgba(255,255,255,0.15); color: white; padding: 12px; border-radius: 8px; font-size: 14px;">
                    </div>
                </div>

                <button type="submit" id="modal-paystack-btn" class="btn-primary magnetic-btn" style="width: 100%; padding: 14px; font-size: 16px; font-weight: 700; justify-content: center; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-bolt"></i> Order &amp; Deploy
                </button>
            </form>
        </div>
    </div>

    <!-- Notable Projects -->
    <section id="projects" style="padding: 100px 5%; background: var(--bg-surface);">
        <div class="section-header reveal">
            <label class="glitch-badge" data-text="Our Portfolio" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 20px;">Our Portfolio</label>
            <h2 style="font-size: clamp(2rem, 5vw, 2.8rem); font-weight: 800; letter-spacing: -0.03em; color: var(--text-main);">Notable Projects.</h2>
            <p style="color: var(--text-muted); font-size: 17px; max-width: 560px; margin: 12px auto 0;">Real-world impact across our three core pillars.</p>
        </div>

        <div style="max-width: 1200px; margin: 0 auto;">
            @foreach(['Networking', 'Digital Solutions', 'Software Development'] as $pillar)
                @if(isset($works[$pillar]))
                <div class="reveal" style="margin-bottom: 60px;">
                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 30px;">
                        <div style="background: var(--primary); width: 4px; height: 32px; border-radius: 4px;"></div>
                        <h3 style="font-size: 24px; font-weight: 700; color: var(--text-main);">{{ $pillar }}</h3>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px;">
                        @foreach($works[$pillar] as $work)
                        <a href="{{ $work->link }}" target="_blank" class="project-card">
                            <div class="project-icon-wrap"><i class="{{ $work->icon ?? 'fas fa-rocket' }}"></i></div>
                            <div style="flex: 1;">
                                <div style="font-size: 16px; font-weight: 700; color: var(--text-main);">{{ $work->title }}</div>
                                <div style="font-size: 12px; color: var(--primary);">{{ $pillar }}</div>
                                <p style="font-size: 14px; color: var(--text-muted); margin-top: 8px;">{{ $work->description }}</p>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </section>

    <!-- Latest Blogs Section -->
    @if(isset($latestBlogs) && $latestBlogs->count() > 0)
    <section id="blogs" style="padding: 120px 5%; background: var(--navy); color: white;">
        <div class="section-header reveal" style="margin-bottom: 60px;">
            <label class="glitch-badge" data-text="Insights" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 16px;">Insights</label>
            <h2 style="font-size: clamp(2rem, 5vw, 3rem); font-weight: 800; letter-spacing: -0.03em; color: white;">Latest News &amp; Updates.</h2>
            <p style="color: #94a3b8; font-size: 18px; max-width: 600px; margin: 12px auto 0;">Deep dives into network architecture, cloud security, and software solutions.</p>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 32px; max-width: 1200px; margin: 0 auto;">
            @foreach($latestBlogs as $blog)
            <article class="reveal" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 20px; overflow: hidden; display: flex; flex-direction: column; transition: all 0.3s;">
                @if($blog->featured_image)
                <a href="{{ route('blogs.show', $blog->slug) }}" style="display: block; height: 210px; overflow: hidden;">
                    <img src="{{ asset('storage/'.$blog->featured_image) }}" alt="{{ $blog->title }}" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s;">
                </a>
                @endif
                <div style="padding: 28px; display: flex; flex-direction: column; flex: 1;">
                    <div style="font-size: 12px; color: var(--primary); font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 10px;">
                        {{ $blog->published_at->format('M d, Y') }}
                    </div>
                    <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 12px; line-height: 1.35;">
                        <a href="{{ route('blogs.show', $blog->slug) }}" style="color: white; text-decoration: none;">{{ $blog->title }}</a>
                    </h3>
                    <p style="color: #94a3b8; font-size: 14px; line-height: 1.65; margin-bottom: 20px; flex: 1;">
                        {{ Str::limit(strip_tags($blog->content), 120) }}
                    </p>
                    <a href="{{ route('blogs.show', $blog->slug) }}" style="color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        Read Article <i class="fas fa-arrow-right" style="font-size: 11px;"></i>
                    </a>
                </div>
            </article>
            @endforeach
        </div>

        <div style="text-align: center; margin-top: 48px;">
            <a href="{{ route('blogs.index') }}" class="btn btn-outline" style="border-color: rgba(255,255,255,0.2); color: white; padding: 14px 28px; border-radius: 100px; text-decoration: none; font-weight: 700;">
                View All Articles <i class="fas fa-arrow-right" style="margin-left: 8px;"></i>
            </a>
        </div>
    </section>
    @endif

    <!-- Partners Section -->
    @if($partners->count() > 0)
    <section id="partners" class="partners-section">
        <div style="max-width: 1200px; margin: 0 auto;">
            <h3 style="text-align: center; margin-bottom: 40px; font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.3em; color: var(--primary); opacity: 0.8;">Trusted Network Partners</h3>
            <div class="partners-grid">
                @foreach($partners as $partner)
                <div class="partner-logo" title="{{ $partner->name }}">
                    <img src="{{ asset('storage/'.$partner->logo) }}" alt="{{ $partner->name }}">
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    @if($reviews->isNotEmpty())
    <!-- Reviews Section -->
    <section class="relative isolate overflow-hidden bg-gray-900 px-6 py-24 sm:py-32 lg:px-8 border-t border-gray-800">
      <div class="absolute inset-0 -z-10 bg-[radial-gradient(45rem_50rem_at_top,var(--color-indigo-500),transparent)] opacity-10"></div>
      <div class="absolute inset-y-0 right-1/2 -z-10 mr-16 w-[200%] origin-bottom-left skew-x-[-30deg] bg-gray-900 shadow-xl ring-1 shadow-indigo-500/5 ring-white/5 sm:mr-28 lg:mr-0 xl:mr-16 xl:origin-center"></div>
      
      <div class="mx-auto max-w-2xl lg:max-w-4xl">
        <div style="text-align: center; margin-bottom: 40px;">
          <h3 style="font-size: 11px; text-transform: uppercase; font-weight: 800; letter-spacing: 0.3em; color: var(--primary);">Client Testimonials</h3>
        </div>
        
        <div class="reviews-container">
          @foreach($reviews as $review)
            <div class="review-item" style="display: none;">
              <figure class="mt-10">
                <blockquote class="text-center text-xl/8 font-semibold text-white sm:text-2xl/9">
                  <p>“{{ $review->content }}”</p>
                </blockquote>
                <figcaption class="mt-10">
                  <img src="{{ $review->author_image ?? 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?ixlib=rb-1.2.1&auto=format&fit=facearea&facepad=2&w=256&h=256&q=80' }}" alt="{{ $review->author_name }}" class="mx-auto size-10 rounded-full object-cover" style="width: 40px; height: 40px;" />
                  <div class="mt-4 flex items-center justify-center space-x-3 text-base">
                    <div class="font-semibold text-white">{{ $review->author_name }}</div>
                    @if($review->author_role)
                      <svg viewBox="0 0 2 2" width="3" height="3" aria-hidden="true" class="fill-white">
                        <circle r="1" cx="1" cy="1" />
                      </svg>
                      <div class="text-gray-400">{{ $review->author_role }}</div>
                    @endif
                  </div>
                </figcaption>
              </figure>
            </div>
          @endforeach
        </div>
      </div>
    </section>

    <style>
      .review-item.active {
        display: block !important;
        animation: fadeInReview 0.8s ease-in-out;
      }
      @keyframes fadeInReview {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
      }
    </style>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const reviews = document.querySelectorAll('.review-item');
        if (reviews.length > 1) {
          let index = 0;
          reviews[0].classList.add('active');
          setInterval(() => {
            reviews[index].classList.remove('active');
            index = (index + 1) % reviews.length;
            reviews[index].classList.add('active');
          }, 5000);
        } else if (reviews.length === 1) {
          reviews[0].classList.add('active');
        }
      });
    </script>
    @endif

    <!-- Tech Meet & Greet CTA -->
    <section class="meet-greet-cta">
        <div style="max-width: 1200px; margin: 0 auto;">
            <div class="cta-card reveal">
                <div class="cta-content">
                    <h3>Invite people for Tech Meet & Greet</h3>
                    <p>Connect with the brightest minds in networking and infrastructure. Join our elite community of tech innovators.</p>
                </div>
                <a href="{{ route('meet-greet') }}" class="btn-cta">Explore Event <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <section id="pricing" style="padding: 120px 5%;">
        <div class="section-header reveal">
            <label class="glitch-badge" data-text="Transparent Pricing" style="color: var(--primary); border: 1px solid var(--primary); padding: 4px 14px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.12em; background: var(--accent-glow); display: inline-block; margin-bottom: 20px;">Transparent Pricing</label>
            <h2 style="font-size: 44px; font-weight: 800; color: var(--text-main); letter-spacing: -0.02em;">Tailored Solutions.</h2>
            <p style="color: var(--text-muted); margin-top: 12px;">Choose a plan that fits your business scale and complexity.</p>
        </div>
        <div class="pricing-grid">
            <div class="card price-card reveal">
                <h3>Networking</h3>
                <div class="price">UGX 150k<span>/mo</span></div>
                <p style="color: var(--text-muted); margin-bottom: 24px; font-size: 14px;">Ideal for small ISPs and network hubs needing basic automation.</p>
                <ul style="text-align: left; margin-bottom: 32px; list-style: none; padding: 0; font-size: 14px; color: var(--text-muted);">
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Automated Billing</li>
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Network Monitoring</li>
                    <li><i class="fas fa-check text-primary mr-2"></i> User Access Mgmt</li>
                </ul>
                <a href="{{ route('register') }}" class="btn-secondary magnetic-btn" style="display: block; width: 100%;">Get Started</a>
            </div>
            <div class="card price-card reveal" style="border-color: var(--primary); box-shadow: 0 20px 40px -20px var(--accent-glow);">
                <div style="background: var(--primary); color: white; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 6px; display: inline-block; margin-bottom: 12px; text-transform: uppercase;">Most Popular</div>
                <h3>Digital Solutions</h3>
                <div class="price">UGX 500k<span>/mo</span></div>
                <p style="color: var(--text-muted); margin-bottom: 24px; font-size: 14px;">Full digital transformation and strategy for growing teams.</p>
                <ul style="text-align: left; margin-bottom: 32px; list-style: none; padding: 0; font-size: 14px; color: var(--text-muted);">
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Full CRM Integration</li>
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Advanced Analytics</li>
                    <li><i class="fas fa-check text-primary mr-2"></i> Custom Dashboards</li>
                </ul>
                <a href="{{ route('register') }}" class="btn-primary magnetic-btn" style="display: block; width: 100%;">Get Started</a>
            </div>
            <div class="card price-card reveal">
                <h3>Software Dev</h3>
                <div class="price">Custom</div>
                <p style="color: var(--text-muted); margin-bottom: 24px; font-size: 14px;">Bespoke software development and enterprise-scale systems.</p>
                <ul style="text-align: left; margin-bottom: 32px; list-style: none; padding: 0; font-size: 14px; color: var(--text-muted);">
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Custom POS Systems</li>
                    <li style="margin-bottom: 12px;"><i class="fas fa-check text-primary mr-2"></i> Dedicated Dev Team</li>
                    <li><i class="fas fa-check text-primary mr-2"></i> Full System Audits</li>
                </ul>
                <a href="#contact" class="btn-secondary magnetic-btn" style="display: block; width: 100%;">Contact Sales</a>
            </div>
        </div>
    </section>

    @php $siteSettings = \App\Models\Setting::pluck('value', 'key'); @endphp
    <section id="contact" style="background: var(--navy); padding: 80px 5%;">
        <div class="section-header reveal">
            <h2 style="color: white;">Contact Us.</h2>
            <p style="color: rgba(255,255,255,0.55);">Get in touch with our team.</p>
        </div>
        <div class="contact-info reveal">
            <div class="contact-item" style="color: rgba(255,255,255,0.8);">
                <i class="fas fa-envelope" style="color: var(--primary);"></i>
                <a href="mailto:{{ $siteSettings['contact_email'] ?? 'info@luxenetworks.co.ke' }}" style="color: rgba(255,255,255,0.88); text-decoration: none;">{{ $siteSettings['contact_email'] ?? 'info@luxenetworks.co.ke' }}</a>
            </div>
            @if(!empty($siteSettings['contact_phone']))
            <div class="contact-item" style="color: rgba(255,255,255,0.8);">
                <i class="fas fa-phone" style="color: var(--primary);"></i>
                <a href="tel:{{ str_replace(' ', '', $siteSettings['contact_phone']) }}" style="color: rgba(255,255,255,0.88); text-decoration: none;">{{ $siteSettings['contact_phone'] }}</a>
            </div>
            @endif
            @if(!empty($siteSettings['contact_address']))
            <div class="contact-item" style="color: rgba(255,255,255,0.8);">
                <i class="fas fa-map-marker-alt" style="color: var(--primary);"></i>
                <span style="color: rgba(255,255,255,0.88);">{{ $siteSettings['contact_address'] }}</span>
            </div>
            @endif
        </div>
    </section>

    <footer style="padding: 60px 10% 36px; border-top: 1px solid rgba(255,255,255,0.08); background: #060d14;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 40px; text-align: left; margin-bottom: 48px;">
            <div style="max-width: 300px;">
                <a href="#" class="logo" style="margin-bottom: 20px; display: block;">
                    <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet" style="height: 40px; width: auto;">
                </a>
                <p style="color: rgba(255,255,255,0.45); font-size: 14px; line-height: 1.7;">{{ $siteSettings['footer_about'] ?? 'Simplifying ISP business by replacing manual spreadsheets with intuitive, high-performance automation.' }}</p>
                <div style="margin-top: 20px; display: flex; gap: 15px;">
                    @if(!empty($siteSettings['social_facebook'])) <a href="{{ $siteSettings['social_facebook'] }}" target="_blank" style="color: rgba(255,255,255,0.5);"><i class="fab fa-facebook"></i></a> @endif
                    @if(!empty($siteSettings['social_twitter'])) <a href="{{ $siteSettings['social_twitter'] }}" target="_blank" style="color: rgba(255,255,255,0.5);"><i class="fab fa-twitter"></i></a> @endif
                    @if(!empty($siteSettings['social_linkedin'])) <a href="{{ $siteSettings['social_linkedin'] }}" target="_blank" style="color: rgba(255,255,255,0.5);"><i class="fab fa-linkedin"></i></a> @endif
                    @if(!empty($siteSettings['social_instagram'])) <a href="{{ $siteSettings['social_instagram'] }}" target="_blank" style="color: rgba(255,255,255,0.5);"><i class="fab fa-instagram"></i></a> @endif
                </div>
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 16px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 700;">Contact</h4>
                <a href="mailto:{{ $siteSettings['contact_email'] ?? 'info@luxenetworks.co.ke' }}" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">{{ $siteSettings['contact_email'] ?? 'info@luxenetworks.co.ke' }}</a>
                @if(!empty($siteSettings['contact_phone']))
                <a href="tel:{{ str_replace(' ', '', $siteSettings['contact_phone']) }}" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">{{ $siteSettings['contact_phone'] }}</a>
                @endif
            </div>
            <div>
                <h4 style="color: var(--primary); margin-bottom: 16px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 700;">Quick Links</h4>
                <a href="#services" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">Services</a>
                <a href="#projects" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">Projects</a>
                <a href="{{ route('shop.catalog') }}" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">Shop</a>
                <a href="#pricing" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block; margin-bottom: 8px;">Pricing</a>
                <a href="{{ route('terms') }}" style="font-size: 14px; color: rgba(255,255,255,0.65); text-decoration: none; display: block;">Terms &amp; Conditions</a>
            </div>
        </div>
        <div style="padding-top: 28px; border-top: 1px solid rgba(255,255,255,0.07); display: flex; justify-content: space-between; align-items: center; color: rgba(255,255,255,0.3); font-size: 13px; flex-wrap: wrap; gap: 12px;">
            <p>{!! $siteSettings['footer_copyright'] ?? '&copy; ' . date('Y') . ' Luxenetworks. All rights reserved.' !!}</p>
            <p>Developed & Managed by <a href="/" style="color: var(--primary); text-decoration: none; font-weight: 600;">Luxenetworks</a></p>
        </div>
    </footer>

    <!-- Capacity Request Modal -->
    <div id="capacityModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 2000; background: rgba(0,0,0,0.5); backdrop-filter: blur(10px); justify-content: center; align-items: center;">
        <div style="width: 90%; max-width: 500px; position: relative;">
            <span style="position: absolute; top: 1.5rem; right: 1.5rem; font-size: 1.5rem; cursor: pointer; color: var(--text-muted);" onclick="document.getElementById('capacityModal').style.display='none';">&times;</span>
            <h3 style="margin-bottom: 0.5rem; font-size: 24px;">Dedicated Capacity</h3>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 24px;">A mandatory survey fee of 50,000 UGX applies.</p>
            <form action="{{ route('capacity.request') }}" method="POST">
                @csrf
                <div style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Full Name</label>
                    <input type="text" name="name" required style="width: 100%;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Email Address</label>
                    <input type="email" name="email" required style="width: 100%;">
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Phone Number</label>
                    <input type="text" name="phone" required style="width: 100%;">
                </div>
                <div style="margin-bottom: 24px;">
                    <label style="display: block; margin-bottom: 8px; font-size: 14px; color: var(--text-muted);">Desired Capacity</label>
                    <select name="capacity" required style="width: 100%;">
                        <option value="500mbps">500 Mbps</option>
                        <option value="1GBps">1 GBps</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary" style="width: 100%; border: none; cursor: pointer;">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- Live Network Monitor -->
    <div id="live-monitor" style="position: fixed; bottom: 24px; right: 24px; z-index: 1000; background: rgba(2, 6, 23, 0.9); backdrop-filter: blur(12px); border: 1px solid var(--primary); border-radius: 16px; padding: 16px; width: 280px; box-shadow: 0 10px 40px rgba(0,0,0,0.4); display: none;" class="reveal hide-mobile">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid rgba(192, 126, 0, 0.2); padding-bottom: 8px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <div style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; animation: pulse 1.5s infinite;"></div>
                <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); letter-spacing: 0.1em;">Network Live</span>
            </div>
            <i class="fas fa-microchip" style="color: var(--primary); font-size: 12px; opacity: 0.6;"></i>
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
            <div>
                <label style="display: block; font-size: 10px; color: var(--text-muted); text-transform: uppercase;">Active</label>
                <div id="stat-active" style="font-size: 18px; font-weight: 700; color: white;">0</div>
            </div>
            <div>
                <label style="display: block; font-size: 10px; color: var(--text-muted); text-transform: uppercase;">Today</label>
                <div id="stat-today" style="font-size: 18px; font-weight: 700; color: white;">0</div>
            </div>
        </div>
        <div style="background: rgba(0,0,0,0.3); border-radius: 8px; padding: 10px; font-family: 'Courier New', monospace; font-size: 10px; color: #10b981; height: 60px; overflow: hidden; position: relative;">
            <div id="live-feed" style="position: absolute; bottom: 10px; left: 10px; width: calc(100% - 20px);">
                <div style="opacity: 0.5;">> System initialized...</div>
            </div>
        </div>
    </div>

    <style>
        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.7; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>

    <script>
        // Mock WebSocket / Live Ticker Logic
        const liveMonitor = document.getElementById('live-monitor');
        const liveFeed = document.getElementById('live-feed');
        const statActive = document.getElementById('stat-active');
        const statToday = document.getElementById('stat-today');

        function updateStats() {
            fetch('{{ url('/api/stats') }}')
                .then(res => res.json())
                .then(data => {
                    statActive.innerText = data.active;
                    statToday.innerText = data.today;
                    addFeedItem(`Connection: ${data.label}`);
                })
                .catch(err => console.error('Stats fail', err));
        }

        function addFeedItem(text) {
            const div = document.createElement('div');
            div.innerHTML = `<span style="color: var(--primary)">></span> ${text}`;
            div.style.marginBottom = '4px';
            div.style.animation = 'fadeIn 0.3s ease-out';
            liveFeed.appendChild(div);
            if(liveFeed.children.length > 3) liveFeed.removeChild(liveFeed.firstChild);
        }

        // Show after loader
        setTimeout(() => {
            liveMonitor.style.display = 'block';
            updateStats();
            setInterval(updateStats, 10000); // Pulse every 10s
            
            // Start Typewriter
            const titleEl = document.querySelector('.hero-title');
            const descEl = document.querySelector('.hero-desc');
            const titleText = "Digital Solutions. Networking. Software.";
            const descText = "We empower businesses through strategic digital transformation, enterprise-grade networking, and custom software engineering.";

            function typeWriter(element, text, speed, callback) {
                let i = 0;
                element.innerHTML = '';
                function type() {
                    if (i < text.length) {
                        element.innerHTML += text.charAt(i);
                        i++;
                        setTimeout(type, speed);
                    } else if (callback) {
                        callback();
                    }
                }
                type();
            }

            typeWriter(titleEl, titleText, 50, () => {
                titleEl.classList.remove('typewriter-cursor');
                descEl.classList.add('typewriter-cursor');
                typeWriter(descEl, descText, 20);
            });
        }, 2000);

        // Particle Effect
        const canvas = document.getElementById('particle-canvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        let mouse = { x: null, y: null, radius: 150 };

        window.addEventListener('mousemove', (e) => {
            mouse.x = e.x;
            mouse.y = e.y;
        });

        class Particle {
            constructor(x, y) {
                this.x = x;
                this.y = y;
                this.baseX = x;
                this.baseY = y;
                this.size = 1.5;
                this.density = (Math.random() * 40) + 5;
                this.color = 'rgba(184, 150, 42, 0.3)';
            }
            draw() {
                ctx.fillStyle = this.color;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.closePath();
                ctx.fill();
            }
            update() {
                let dx = mouse.x - this.x;
                let dy = mouse.y - this.y;
                let distance = Math.sqrt(dx * dx + dy * dy);
                
                if (distance < mouse.radius) {
                    let forceDirectionX = dx / distance;
                    let forceDirectionY = dy / distance;
                    let maxDistance = mouse.radius;
                    let force = (maxDistance - distance) / maxDistance;
                    let directionX = forceDirectionX * force * this.density;
                    let directionY = forceDirectionY * force * this.density;

                    this.x -= directionX;
                    this.y -= directionY;
                    this.color = '#b8962a';
                    this.size = 2.5;
                } else {
                    if (this.x !== this.baseX) {
                        let dx = this.x - this.baseX;
                        this.x -= dx / 10;
                    }
                    if (this.y !== this.baseY) {
                        let dy = this.y - this.baseY;
                        this.y -= dy / 10;
                    }
                    this.color = 'rgba(184, 150, 42, 0.3)';
                    this.size = 1.5;
                }
            }
        }

        function initParticles() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            particles = [];
            let numberOfParticles = (canvas.width * canvas.height) / 8000;
            for (let i = 0; i < numberOfParticles; i++) {
                let x = Math.random() * canvas.width;
                let y = Math.random() * canvas.height;
                particles.push(new Particle(x, y));
            }
        }

        function animateParticles() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particles.length; i++) {
                particles[i].draw();
                particles[i].update();
            }
            requestAnimationFrame(animateParticles);
        }

        initParticles();
        animateParticles();

        window.addEventListener('resize', () => {
            initParticles();
        });

        // Magnetic Buttons
        const magneticBtns = document.querySelectorAll('.magnetic-btn');
        magneticBtns.forEach(btn => {
            btn.addEventListener('mousemove', (e) => {
                const rect = btn.getBoundingClientRect();
                const x = e.clientX - rect.left - rect.width / 2;
                const y = e.clientY - rect.top - rect.height / 2;
                btn.style.transform = `translate(${x * 0.3}px, ${y * 0.5}px) scale(1.05)`;
            });
            btn.addEventListener('mouseleave', () => {
                btn.style.transform = 'translate(0px, 0px) scale(1)';
            });
        });

        // Card Spotlight
        document.querySelectorAll('.card').forEach(card => {
            card.onmousemove = e => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                card.style.setProperty("--mouse-x", `${x}px`);
                card.style.setProperty("--mouse-y", `${y}px`);
            };
        });

        // Scroll Effects
        const mainNav = document.querySelector('nav');
        window.onscroll = () => {
            const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            
            // Progress Bar
            const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (winScroll / height) * 100;
            document.getElementById("scroll-progress").style.width = scrolled + "%";

            // Nav Background
            if (winScroll > 50) {
                mainNav.classList.add('scrolled');
            } else {
                mainNav.classList.remove('scrolled');
            }
        };
    </script>
    
    <script type="module">
        import { animate, createTimeline, createTimer, stagger, utils } from 'https://esm.sh/animejs';

        const creatureEl = document.querySelector('#creature');
        if (creatureEl) {
            const viewport = { w: window.innerWidth * .5, h: window.innerHeight * .5 };
            const cursor = { x: 0, y: 0 };
            const rows = 13;
            const grid = [rows, rows];
            const from = 'center';
            const scaleStagger = stagger([2, 5], { ease: 'inQuad', grid, from });
            const opacityStagger = stagger([1, .1], { grid, from });

            for (let i = 0; i < (rows * rows); i++) {
                creatureEl.appendChild(document.createElement('div'));
            }

            const particuleEls = creatureEl.querySelectorAll('div');

            utils.set(creatureEl, {
                width: rows * 10 + 'em',
                height: rows * 10 + 'em'
            });

            utils.set(particuleEls, {
                x: 0,
                y: 0,
                scale: scaleStagger,
                opacity: opacityStagger,
                background: stagger([80, 20], { grid, from,
                    modifier: v => `hsl(4, 70%, ${v}%)`,
                }),
                boxShadow: stagger([8, 1], { grid, from,
                    modifier: v => `0px 0px ${utils.round(v, 0)}em 0px var(--red)`,
                }),
                zIndex: stagger([rows * rows, 1], { grid, from, modifier: utils.round(0) }),
            });

            const pulse = () => {
                animate(particuleEls, {
                    keyframes: [
                    {
                        scale: 5,
                        opacity: 1,
                        delay: stagger(90, { start: 1650, grid, from }),
                        duration: 150,
                    }, {
                        scale: scaleStagger,
                        opacity: opacityStagger,
                        ease: 'inOutQuad',
                        duration: 600
                    }
                    ],
                });
            }

            const mainLoop = createTimer({
                frameRate: 15, // Animate to the new cursor position every ~66ms (15fps)
                onUpdate: () => {
                    animate(particuleEls, {
                    x: cursor.x,
                    y: cursor.y,
                    delay: stagger(40, { grid, from }),
                    duration: stagger(120, { start: 750, ease: 'inQuad', grid, from }),
                    ease: 'inOut',
                    composition: 'blend', // This allows the animations to overlap nicely
                    });
                }
            });

            const autoMove = createTimeline()
            .add(cursor, {
                x: [-viewport.w * .45, viewport.w * .45],
                modifier: x => x + Math.sin(mainLoop.currentTime * .0007) * viewport.w * .5,
                duration: 3000,
                ease: 'inOutExpo',
                alternate: true,
                loop: true,
                onBegin: pulse,
                onLoop: pulse,
            }, 0)
            .add(cursor, {
                y: [-viewport.h * .45, viewport.h * .45],
                modifier: y => y + Math.cos(mainLoop.currentTime * .00012) * viewport.h * .5,
                duration: 1000,
                ease: 'inOutQuad',
                alternate: true,
                loop: true,
            }, 0);

            const manualMovementTimeout = createTimer({
                duration: 1500,
                onComplete: () => autoMove.play(),
            });

            const followPointer = e => {
                const event = e.type === 'touchmove' ? e.touches[0] : e;
                cursor.x = event.pageX - viewport.w;
                cursor.y = event.pageY - viewport.h;
                autoMove.pause();
                manualMovementTimeout.restart();
            }

            document.addEventListener('mousemove', followPointer);
            document.addEventListener('touchmove', followPointer);
        }
    </script>
    <script>
        // LUXE VPS Configurator & Direct Checkout Logic
        const CPU_STEPS = [4, 6, 8, 12, 16, 24, 32];
        const RAM_STEPS = [8, 16, 30, 60, 96, 128];
        const STORAGE_STEPS = [100, 200, 400, 800, 1600];

        // Individual category pricing steps (Base + $3 markup per category included)
        const CPU_PRICES = [4.00, 6.00, 8.00, 12.00, 16.00, 24.00, 32.00];
        const RAM_PRICES = [5.00, 7.00, 11.00, 19.00, 27.00, 35.00];
        const STORAGE_PRICES = [8.00, 10.00, 14.00, 22.00, 38.00];

        function updateVpsConfigurator() {
            const cpuSlider = document.getElementById('vps-cpu-slider');
            const ramSlider = document.getElementById('vps-ram-slider');
            const storageSlider = document.getElementById('vps-storage-slider');
            if (!cpuSlider || !ramSlider || !storageSlider) return;

            const cpuIdx = parseInt(cpuSlider.value) || 0;
            const ramIdx = parseInt(ramSlider.value) || 0;
            const storageIdx = parseInt(storageSlider.value) || 0;

            const cpus = CPU_STEPS[cpuIdx] || 4;
            const ram = RAM_STEPS[ramIdx] || 8;
            const storage = STORAGE_STEPS[storageIdx] || 100;

            document.getElementById('vps-cpu-val').innerText = cpus + ' Cores';
            document.getElementById('vps-ram-val').innerText = ram + ' GB RAM';
            document.getElementById('vps-storage-val').innerText = storage + ' GB NVMe';

            const cpuPrice = CPU_PRICES[cpuIdx] || 4.00;
            const ramPrice = RAM_PRICES[ramIdx] || 5.00;
            const storagePrice = STORAGE_PRICES[storageIdx] || 8.00;
            const totalPrice = (cpuPrice + ramPrice + storagePrice).toFixed(2);

            document.getElementById('vps-calc-cpu-price').innerText = '$' + cpuPrice.toFixed(2) + ' / mo';
            document.getElementById('vps-calc-ram-price').innerText = '$' + ramPrice.toFixed(2) + ' / mo';
            document.getElementById('vps-calc-storage-price').innerText = '$' + storagePrice.toFixed(2) + ' / mo';
            document.getElementById('vps-total-display').innerHTML = '$' + totalPrice + ' <span style="font-size: 14px; color: rgba(255,255,255,0.6); font-weight: 400;">/ month</span>';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const cpuSlider = document.getElementById('vps-cpu-slider');
            const ramSlider = document.getElementById('vps-ram-slider');
            const storageSlider = document.getElementById('vps-storage-slider');

            if (cpuSlider && ramSlider && storageSlider) {
                cpuSlider.addEventListener('input', updateVpsConfigurator);
                ramSlider.addEventListener('input', updateVpsConfigurator);
                storageSlider.addEventListener('input', updateVpsConfigurator);
                updateVpsConfigurator();
            }
        });

        function triggerCustomVpsPaystack() {
            const cpuSlider = document.getElementById('vps-cpu-slider');
            const ramSlider = document.getElementById('vps-ram-slider');
            const storageSlider = document.getElementById('vps-storage-slider');

            const cpuIdx = parseInt(cpuSlider ? cpuSlider.value : 0) || 0;
            const ramIdx = parseInt(ramSlider ? ramSlider.value : 0) || 0;
            const storageIdx = parseInt(storageSlider ? storageSlider.value : 0) || 0;

            const cpus = CPU_STEPS[cpuIdx] || 4;
            const ram = RAM_STEPS[ramIdx] || 8;
            const storage = STORAGE_STEPS[storageIdx] || 100;

            const cpuPrice = CPU_PRICES[cpuIdx] || 4.00;
            const ramPrice = RAM_PRICES[ramIdx] || 5.00;
            const storagePrice = STORAGE_PRICES[storageIdx] || 8.00;
            const totalPrice = (cpuPrice + ramPrice + storagePrice).toFixed(2);

            const hostname = document.getElementById('vps-hostname-input') ? document.getElementById('vps-hostname-input').value : 'vps-custom.luxenet.cloud';
            orderVpsTier('Custom Cloud VPS', cpus, ram, storage, parseFloat(totalPrice), hostname);
        }

        function orderVpsTier(planName, cpus, ram, storage, totalPrice, customHostname = '') {
            document.getElementById('modal-plan-name').value = planName;
            document.getElementById('modal-vcpus').value = cpus;
            document.getElementById('modal-ram-gb').value = ram;
            document.getElementById('modal-storage-gb').value = storage;
            document.getElementById('modal-total-price').value = totalPrice;

            document.getElementById('modal-summary-plan').innerText = planName;
            document.getElementById('modal-summary-specs').innerText = cpus + ' Cores | ' + ram + 'GB RAM | ' + storage + 'GB NVMe';
            document.getElementById('modal-summary-price').innerText = '$' + parseFloat(totalPrice).toFixed(2);

            if (customHostname) {
                document.getElementById('modal-server-hostname').value = customHostname;
            } else {
                document.getElementById('modal-server-hostname').value = planName.toLowerCase().replace(/ /g, '-') + '.luxenet.cloud';
            }

            selectVpsCountry(vpsSelectedCountry);

            const modal = document.getElementById('vps-checkout-modal');
            modal.style.display = 'flex';
        }

        function closeVpsModal() {
            document.getElementById('vps-checkout-modal').style.display = 'none';
        }

        let vpsSelectedCountry = 'GLOBAL';

        function selectVpsCountry(country) {
            vpsSelectedCountry = country;
            const globalEl = document.getElementById('vps-country-global');
            const ugEl = document.getElementById('vps-country-ug');
            const iotechFields = document.getElementById('vps-iotech-fields');
            const btn = document.getElementById('modal-paystack-btn');
            const priceEl = document.getElementById('modal-total-price');
            const totalPrice = priceEl ? parseFloat(priceEl.value || 0) : 0;

            if (country === 'UG') {
                if (ugEl) {
                    ugEl.style.border = '2px solid rgba(184,150,42,0.8)';
                    ugEl.style.background = 'rgba(184,150,42,0.12)';
                }
                if (globalEl) {
                    globalEl.style.border = '2px solid rgba(255,255,255,0.1)';
                    globalEl.style.background = 'rgba(255,255,255,0.02)';
                }
                if (iotechFields) iotechFields.style.display = 'block';
                const ugxPrice = Math.round(totalPrice * 4000); // USD × 4000 = UGX
                const localPriceEl = document.getElementById('modal-local-price');
                if (localPriceEl) {
                    localPriceEl.innerText = '≈ UGX ' + ugxPrice.toLocaleString() + ' (IOtech UGX • 1 USD = 4,000 UGX)';
                }
                if (btn) btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via IOtech (UGX)';
            } else {
                if (globalEl) {
                    globalEl.style.border = '2px solid rgba(184,150,42,0.8)';
                    globalEl.style.background = 'rgba(184,150,42,0.12)';
                }
                if (ugEl) {
                    ugEl.style.border = '2px solid rgba(255,255,255,0.1)';
                    ugEl.style.background = 'rgba(255,255,255,0.02)';
                }
                if (iotechFields) iotechFields.style.display = 'none';
                const localPriceEl = document.getElementById('modal-local-price');
                if (localPriceEl) {
                    localPriceEl.innerText = 'Paystack Global (Cards & M-Pesa)';
                }
                if (btn) btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via Paystack (Global)';
            }
        }

        function submitVpsOrder(e) {
            e.preventDefault();
            if (vpsSelectedCountry === 'UG') {
                submitVpsIotechOrder();
            } else {
                submitVpsPaystackOrder();
            }
        }

        function submitVpsIotechOrder() {
            const btn = document.getElementById('modal-paystack-btn');
            const phoneInput = document.getElementById('vps-iotech-phone');
            const phone = phoneInput ? phoneInput.value.trim() : '';

            if (!phone) {
                alert('Please enter your Uganda Mobile Money phone number.');
                if (phoneInput) phoneInput.focus();
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Initiating IOtech Payment...';

            const email = document.getElementById('modal-customer-email').value;
            const hostname = document.getElementById('modal-server-hostname').value;
            const os = document.getElementById('vps-os-select') ? document.getElementById('vps-os-select').value : 'Ubuntu 24.04 LTS';
            const location = document.getElementById('vps-loc-select') ? document.getElementById('vps-loc-select').value : 'EU (Germany)';
            const planName = document.getElementById('modal-plan-name').value;
            const vcpus = document.getElementById('modal-vcpus').value;
            const ramGb = document.getElementById('modal-ram-gb').value;
            const storageGb = document.getElementById('modal-storage-gb').value;
            const totalPrice = document.getElementById('modal-total-price').value;

            fetch('{{ route("vps.checkout.initiate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    country:     'UG',
                    gateway:     'iotech',
                    phone:       phone,
                    email:       email,
                    hostname:    hostname,
                    os:          os,
                    location:    location,
                    plan_name:   planName,
                    vcpus:       vcpus,
                    ram_gb:      ramGb,
                    storage_gb:  storageGb,
                    total_price: totalPrice,
                    currency:    'USD'
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via IOtech (UGX)';

                if (!data.success) {
                    alert(data.message || 'Error preparing IOtech order. Please try again.');
                    return;
                }

                // Redirect to sandbox (no live keys) or live checkout
                const redirectUrl = data.authorization_url || data.checkout_url;
                if (redirectUrl) {
                    window.location.href = redirectUrl;
                    return;
                }

                alert('📲 Payment Prompt Sent!\n\nPlease check your phone (' + phone + ') and enter your Mobile Money PIN to complete the order.\n\nAmount: UGX ' + (data.amount_ugx ? data.amount_ugx.toLocaleString() : '') + '\nRef: ' + data.reference);
                pollVpsOrderStatus(data.reference);
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via IOtech (UGX)';
                console.error('IOtech VPS checkout error:', err);
                alert('Server error connecting to IOtech payment.');
            });
        }

        function pollVpsOrderStatus(reference) {
            let polls = 0;
            const interval = setInterval(() => {
                polls++;
                if (polls > 30) {
                    clearInterval(interval);
                    return;
                }

                fetch('{{ route("vps.checkout.status") }}?reference=' + encodeURIComponent(reference))
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.status === 'paid') {
                            clearInterval(interval);
                            closeVpsModal();
                            alert('🎉 Payment Confirmed!\n\nYour LUXE Cloud VPS (' + data.plan_name + ') is being provisioned!\nOrder Ref: ' + reference);
                            window.location.reload();
                        }
                    })
                    .catch(err => console.error(err));
            }, 3500);
        }

        function submitVpsPaystackOrder() {
            const btn = document.getElementById('modal-paystack-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing Paystack...';

            const email = document.getElementById('modal-customer-email').value;
            const hostname = document.getElementById('modal-server-hostname').value;
            const os = document.getElementById('vps-os-select') ? document.getElementById('vps-os-select').value : 'Ubuntu 24.04 LTS';
            const location = document.getElementById('vps-loc-select') ? document.getElementById('vps-loc-select').value : 'EU (Germany)';
            const planName = document.getElementById('modal-plan-name').value;
            const vcpus = document.getElementById('modal-vcpus').value;
            const ramGb = document.getElementById('modal-ram-gb').value;
            const storageGb = document.getElementById('modal-storage-gb').value;
            const totalPrice = document.getElementById('modal-total-price').value;

            // Validate Paystack key before even calling the server
            const resolvedKey = (typeof LUXE_PAYSTACK_KEY !== 'undefined' && LUXE_PAYSTACK_KEY)
                ? LUXE_PAYSTACK_KEY
                : '';

            if (!resolvedKey) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via Paystack (Global)';
                alert('Payment gateway is not configured. Please contact support.');
                return;
            }

            // Convert USD price to KES for Paystack charge
            const usdPrice   = parseFloat(totalPrice);
            const kesPrice   = Math.round(usdPrice * USD_TO_KES);
            const kesKobo    = kesPrice * 100;

            fetch('{{ route("vps.checkout.initiate") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    country:     'GLOBAL',
                    gateway:     'paystack',
                    email:       email,
                    hostname:    hostname,
                    os:          os,
                    location:    location,
                    plan_name:   planName,
                    vcpus:       vcpus,
                    ram_gb:      ramGb,
                    storage_gb:  storageGb,
                    total_price: totalPrice,   // stored in USD
                    currency:    'USD'          // order stored in USD
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via Paystack (Global)';

                if (!data.success) {
                    alert(data.message || 'Error preparing VPS order. Please try again.');
                    return;
                }

                const openPaystackPopup = function() {
                    if (typeof PaystackPop === 'undefined') {
                        alert('Paystack SDK failed to load. Please refresh and try again.');
                        return;
                    }
                    let handler = PaystackPop.setup({
                        key:      resolvedKey,
                        email:    data.email,
                        amount:   kesKobo,
                        currency: 'KES',
                        ref:      data.reference,
                        label:    'LUXE VPS – ' + data.plan_name + ' (USD $' + usdPrice.toFixed(2) + ' • Paystack Global)',
                        metadata: {
                            custom_fields: [
                                { display_name: 'Plan',       variable_name: 'plan_name',  value: data.plan_name },
                                { display_name: 'USD Amount', variable_name: 'usd_amount', value: '$' + usdPrice.toFixed(2) },
                                { display_name: 'KES Equivalent', variable_name: 'kes_amount', value: 'KES ' + kesPrice.toLocaleString() }
                            ]
                        },
                        onClose: function() {
                            console.log('Paystack popup closed by user.');
                        },
                        callback: function(response) {
                            verifyVpsPaystackPayment(response.reference);
                        }
                    });
                    handler.openIframe();
                };

                // Ensure Paystack SDK is loaded before opening popup
                if (typeof PaystackPop === 'undefined') {
                    let s = document.createElement('script');
                    s.src = 'https://js.paystack.co/v1/inline.js';
                    s.onload = openPaystackPopup;
                    s.onerror = function() { alert('Could not load Paystack. Check your internet connection.'); };
                    document.body.appendChild(s);
                } else {
                    openPaystackPopup();
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-bolt"></i> Order & Deploy via Paystack (Global)';
                console.error('VPS checkout error:', err);
                alert('Server error connecting to checkout. Please try again.');
            });
        }

        function verifyVpsPaystackPayment(reference) {
            fetch('{{ route("vps.checkout.verify") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ reference: reference })
            })
            .then(res => res.json())
            .then(data => {
                closeVpsModal();
                if (data.success) {
                    alert('🎉 Payment Verified!\n\nYour LUXE Cloud VPS (' + (data.order ? data.order.plan_name : 'Server') + ') has been ordered!\nRef: ' + reference + '\n\nProvisioning instructions sent to ' + (data.order ? data.order.email : 'your email.'));
                    window.location.reload();
                } else {
                    alert('Verification response: ' + data.message);
                }
            })
            .catch(err => console.error(err));
        }
    </script>
</body>
</html>
