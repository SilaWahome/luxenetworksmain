<footer class="lx-footer">
    <div class="lx-container">
        <div class="lx-footer-grid">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                    <img src="{{ asset('images/logo-light.png') }}" alt="Luxenetworks" style="height:28px;background:#0f172a;padding:3px 8px;border-radius:6px;">
                    <strong style="color:var(--lx-ink);font-size:15px;">LuxeNetworks</strong>
                </div>
                <p style="margin:0;max-width:380px;">Enterprise ISP Billing, Domain Registration, Cloud VPS Hosting &amp; Networking Hardware. Located at Cham Towers, Kampala.</p>
            </div>
            <div class="lx-footer-links">
                <a href="{{ url('/') }}">Home</a>
                <a href="{{ url('/#domains') }}">Domains</a>
                <a href="{{ route('shop.catalog') }}">Shop</a>
                <a href="{{ route('shop.cart') }}">Cart</a>
                <a href="{{ route('domain.portal') }}">Client Portal</a>
                <a href="{{ route('blogs.index') }}">Blog</a>
                <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <span>&copy; {{ date('Y') }} LuxeNetworks. All rights reserved.</span>
            <span>Payments powered by <strong>Paystack</strong> &amp; <strong>ioTec Pay</strong></span>
        </div>
    </div>
</footer>

<script>
    (function () {
        const root = document.documentElement;
        const btn = document.getElementById('lx-theme-toggle');
        const icon = document.getElementById('lx-theme-icon');
        const saved = localStorage.getItem('theme') || 'light';

        function applyTheme(theme) {
            if (theme === 'dark') {
                root.setAttribute('data-theme', 'dark');
                if (icon) { icon.className = 'fas fa-sun'; }
            } else {
                root.removeAttribute('data-theme');
                if (icon) { icon.className = 'fas fa-moon'; }
            }
        }

        applyTheme(saved);

        if (btn) {
            btn.addEventListener('click', function () {
                const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                localStorage.setItem('theme', next);
                applyTheme(next);
            });
        }
    })();
</script>

