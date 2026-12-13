<style>
    :root {
        --lx-bg: #f8fafc;
        --lx-surface: #ffffff;
        --lx-surface-alt: #f1f5f9;
        --lx-ink: #0f172a;
        --lx-muted: #64748b;
        --lx-border: #e2e8f0;
        --lx-gold: #b8962a;
        --lx-gold-bright: #d4af37;
        --lx-accent: #f28b00;
        --lx-accent-hover: #d97706;
        --lx-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
    }
    [data-theme="dark"] {
        --lx-bg: #080f18;
        --lx-surface: #0f1926;
        --lx-surface-alt: #162334;
        --lx-ink: #f1f5f9;
        --lx-muted: #94a3b8;
        --lx-border: rgba(255, 255, 255, 0.1);
        --lx-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
    }
    body.lx-body {
        margin: 0;
        background: var(--lx-bg);
        color: var(--lx-ink);
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        line-height: 1.55;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }
    .lx-container {
        max-width: 1240px;
        margin: 0 auto;
        padding: 0 20px;
        width: 100%;
    }
    .lx-topbar {
        background: #0f172a;
        color: #cbd5e1;
        font-size: 12.5px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .lx-topbar-inner {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 7px 0;
    }
    .lx-topbar a { color: #cbd5e1; text-decoration: none; }
    .lx-topbar a:hover { color: #ffffff; }
    .lx-header {
        background: var(--lx-surface);
        border-bottom: 1px solid var(--lx-border);
        position: sticky;
        top: 0;
        z-index: 1000;
        box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
    }
    .lx-header-inner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        height: 70px;
    }
    .lx-brand {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        color: var(--lx-ink);
        font-weight: 800;
        font-size: 18px;
    }
    .lx-brand img {
        height: 34px;
        width: auto;
        background: #0f172a;
        padding: 4px 9px;
        border-radius: 8px;
    }
    .lx-nav {
        display: flex;
        align-items: center;
        gap: 22px;
    }
    .lx-nav a {
        text-decoration: none;
        color: var(--lx-muted);
        font-size: 14px;
        font-weight: 600;
        transition: color 0.2s;
    }
    .lx-nav a:hover, .lx-nav a.active { color: var(--lx-ink); }
    .lx-nav a.active { color: var(--lx-gold); }
    .lx-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .lx-icon-btn {
        background: var(--lx-surface-alt);
        border: 1px solid var(--lx-border);
        color: var(--lx-ink);
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        text-decoration: none;
        position: relative;
        font-size: 14px;
    }
    .lx-cart-dot {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--lx-accent);
        color: #fff;
        font-size: 10px;
        font-weight: 800;
        min-width: 18px;
        height: 18px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 4px;
    }
    .lx-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        border: 1px solid transparent;
        cursor: pointer;
        transition: all 0.2s;
    }
    .lx-btn-primary { background: var(--lx-gold); color: #0f172a; }
    .lx-btn-primary:hover { background: var(--lx-gold-bright); }
    .lx-btn-accent { background: var(--lx-accent); color: #ffffff; }
    .lx-btn-accent:hover { background: var(--lx-accent-hover); }
    .lx-btn-outline {
        background: var(--lx-surface);
        border-color: var(--lx-border);
        color: var(--lx-ink);
    }
    .lx-btn-outline:hover { border-color: var(--lx-gold); }
    .lx-footer {
        margin-top: auto;
        background: var(--lx-surface);
        border-top: 1px solid var(--lx-border);
        padding: 36px 0 24px;
        color: var(--lx-muted);
        font-size: 13px;
    }
    .lx-footer-grid {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 24px;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--lx-border);
        margin-bottom: 16px;
    }
    .lx-footer-links {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }
    .lx-footer-links a {
        color: var(--lx-muted);
        text-decoration: none;
        font-weight: 600;
    }
    .lx-footer-links a:hover { color: var(--lx-ink); }
    @media (max-width: 820px) {
        .lx-nav { display: none; }
    }
</style>

<div class="lx-topbar">
    <div class="lx-container lx-topbar-inner">
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
            <span><i class="fas fa-map-marker-alt" style="color:var(--lx-gold-bright);margin-right:5px;"></i> Cham Towers, Kampala &bull; Nairobi</span>
            <a href="https://wa.me/256763206676" target="_blank" rel="noopener"><i class="fab fa-whatsapp" style="color:#34d399;margin-right:5px;"></i> +256 763 206 676</a>
        </div>
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
            <a href="{{ route('login') }}"><i class="fas fa-lock" style="margin-right:4px;"></i> Partner Portal</a>
        </div>
    </div>
</div>

<header class="lx-header">
    <div class="lx-container lx-header-inner">
        <a href="{{ url('/') }}" class="lx-brand">
            <img src="{{ asset('images/logo-light.png') }}" alt="Luxenetworks">
            <span>LuxeNetworks</span>
        </a>

        <nav class="lx-nav" aria-label="Main navigation">
            <a href="{{ url('/') }}">Home</a>
            <a href="{{ url('/#domains') }}">Domains</a>
            <a href="{{ route('shop.catalog') }}" class="{{ request()->routeIs('shop.*') ? 'active' : '' }}">Shop</a>
            <a href="{{ route('blogs.index') }}" class="{{ request()->routeIs('blogs.*') ? 'active' : '' }}">Blog</a>
            <a href="{{ route('domain.portal') }}" class="{{ request()->routeIs('domain.portal*') ? 'active' : '' }}">Client Portal</a>
        </nav>

        <div class="lx-actions">
            <button type="button" class="lx-icon-btn" id="lx-theme-toggle" title="Toggle Light / Dark Mode" aria-label="Toggle theme">
                <i class="fas fa-moon" id="lx-theme-icon"></i>
            </button>

            @php $lxCartCount = collect(session()->get('cart', []))->sum('quantity'); @endphp
            <a href="{{ route('shop.cart') }}" class="lx-icon-btn" title="View Cart" aria-label="Shopping Cart">
                <i class="fas fa-shopping-cart"></i>
                @if($lxCartCount > 0)
                    <span class="lx-cart-dot">{{ $lxCartCount }}</span>
                @endif
            </a>

            <a href="{{ route('domain.portal') }}" class="lx-btn lx-btn-primary">
                <i class="fas fa-user-shield"></i> My Account
            </a>
        </div>
    </div>
</header>

