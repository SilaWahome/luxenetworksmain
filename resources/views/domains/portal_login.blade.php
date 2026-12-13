<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Portal | LuxeNetworks</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .portal-auth-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 44px 16px;
        }
        .portal-auth-card {
            width: 100%;
            max-width: 460px;
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 18px;
            padding: 34px;
            box-shadow: var(--lx-shadow);
        }
        .portal-auth-card h1 {
            margin: 0 0 6px;
            font-size: 24px;
            font-weight: 800;
            color: var(--lx-ink);
        }
        .portal-auth-card p.sub {
            margin: 0 0 22px;
            font-size: 14px;
            color: var(--lx-muted);
        }
        .tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 22px;
            background: var(--lx-surface-alt);
            padding: 4px;
            border-radius: 12px;
            border: 1px solid var(--lx-border);
        }
        .tab-btn {
            flex: 1;
            padding: 10px;
            border-radius: 9px;
            border: none;
            background: transparent;
            color: var(--lx-muted);
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .tab-btn.active {
            background: var(--lx-surface);
            color: var(--lx-ink);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .portal-auth-card label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--lx-ink);
            margin-bottom: 6px;
        }
        .portal-auth-card input {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 14px;
            border-radius: 10px;
            border: 1px solid var(--lx-border);
            background: var(--lx-bg);
            color: var(--lx-ink);
            font-size: 14px;
            margin-bottom: 14px;
            outline: none;
        }
        .portal-auth-card input:focus {
            border-color: var(--lx-gold);
        }
        .submit-btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: var(--lx-gold);
            color: #0f172a;
            font-weight: 800;
            font-size: 14px;
            cursor: pointer;
            margin-top: 4px;
        }
        .submit-btn:hover { background: var(--lx-gold-bright); }
        .alert-err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .alert-ok {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .foot-link {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: var(--lx-muted);
        }
        .foot-link a {
            color: var(--lx-gold);
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body class="lx-body">
    @include('partials.frontend_header')

    <div class="portal-auth-wrap">
        <div class="portal-auth-card">
            <span style="display:inline-block;background:rgba(184,150,42,0.14);color:var(--lx-gold);font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;padding:4px 10px;border-radius:999px;margin-bottom:10px;">
                Domains &amp; Cloud VPS
            </span>
            <h1>Client Portal</h1>
            <p class="sub">Sign in or create your account to manage your domains, Cloudflare DNS, VPS servers, and payments.</p>

            @if($errors->any())
                <div class="alert-err">{{ $errors->first() }}</div>
            @endif
            @if(session('success'))
                <div class="alert-ok">{{ session('success') }}</div>
            @endif

            @php $defaultTab = old('name') || old('phone') ? 'register' : 'login'; @endphp
            <div class="tabs">
                <button type="button" id="btn-tab-login" class="tab-btn {{ $defaultTab === 'login' ? 'active' : '' }}" onclick="switchPortalTab('login')">Sign In</button>
                <button type="button" id="btn-tab-register" class="tab-btn {{ $defaultTab === 'register' ? 'active' : '' }}" onclick="switchPortalTab('register')">Create Account</button>
            </div>

            <form id="portal-login-form" action="{{ route('domain.portal.login') }}" method="POST" style="{{ $defaultTab === 'login' ? '' : 'display:none;' }}">
                @csrf
                <label>Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="you@company.com">

                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••">

                <button type="submit" class="submit-btn">Sign In to My Dashboard</button>
            </form>

            <form id="portal-register-form" action="{{ route('domain.portal.register') }}" method="POST" style="{{ $defaultTab === 'register' ? '' : 'display:none;' }}">
                @csrf
                <label>Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="John Doe">

                <label>WhatsApp Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+256700000000">

                <label>Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="you@company.com">

                <label>Password (min 6 characters)</label>
                <input type="password" name="password" required minlength="6" placeholder="••••••••">

                <button type="submit" class="submit-btn">Create Account &amp; Send OTP</button>
            </form>

            <div class="foot-link">
                Looking for a new domain? <a href="{{ url('/#domains') }}">Search &amp; Order Now</a>
            </div>
        </div>
    </div>

    @include('partials.frontend_footer')

    <script>
        function switchPortalTab(tab) {
            document.getElementById('portal-login-form').style.display = tab === 'login' ? 'block' : 'none';
            document.getElementById('portal-register-form').style.display = tab === 'register' ? 'block' : 'none';
            document.getElementById('btn-tab-login').classList.toggle('active', tab === 'login');
            document.getElementById('btn-tab-register').classList.toggle('active', tab === 'register');
        }
    </script>
</body>
</html>
