<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ioTec Pay — Mobile Money STK Push | LUXE Networks</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --iotech-blue:  #1e5ae3;
            --iotech-dark:  #0d328c;
            --momo-yellow:  #ffcc00;
            --airtel-red:   #e60000;
            --bg:           #0b0f19;
            --card-bg:      #111827;
            --card-border:  #1f2937;
            --emerald:      #10b981;
            --amber:        #f59e0b;
            --cyan:         #22d3ee;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            color: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            -webkit-font-smoothing: antialiased;
        }

        .card {
            width: 100%;
            max-width: 480px;
            background: var(--card-bg);
            border-radius: 24px;
            border: 1px solid var(--card-border);
            box-shadow: 0 40px 80px rgba(0,0,0,.7);
            overflow: hidden;
            position: relative;
        }

        /* Top gradient bar */
        .top-bar {
            height: 4px;
            background: linear-gradient(90deg, var(--momo-yellow), var(--iotech-blue), var(--airtel-red));
        }

        /* Header */
        .header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--card-border);
            background: rgba(20, 29, 48, 0.6);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .logo-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 40px; height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--iotech-blue), var(--iotech-dark));
            display: flex; align-items: center; justify-content: center;
            color: #fff;
            box-shadow: 0 0 16px rgba(30,90,227,.35);
        }

        .logo-icon svg { width: 20px; height: 20px; }

        .logo-text { font-size: 18px; font-weight: 800; color: #fff; letter-spacing: -.02em; }
        .logo-text span { color: var(--cyan); }
        .logo-sub { font-size: 11px; color: #94a3b8; margin-top: 1px; }

        .sandbox-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(245, 158, 11, 0.12);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .ping {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #fbbf24;
            animation: ping 1.2s ease-in-out infinite;
        }

        @keyframes ping {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: .4; transform: scale(1.4); }
        }

        /* Amount block */
        .amount-block {
            padding: 20px 24px;
            background: rgba(15, 23, 42, 0.5);
            border-bottom: 1px solid rgba(31,41,55,.8);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .merchant-name { font-size: 13px; font-weight: 700; color: #fff; }
        .merchant-label { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #64748b; margin-bottom: 4px; }
        .merchant-purpose { font-size: 11px; color: var(--emerald); font-weight: 600; margin-top: 2px; }

        .amount-value { font-family: 'JetBrains Mono', monospace; font-size: 28px; font-weight: 700; color: var(--cyan); text-align: right; }
        .amount-label { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #64748b; margin-bottom: 4px; text-align: right; }

        /* Body */
        .body { padding: 24px; display: flex; flex-direction: column; gap: 20px; }

        /* Networks pill */
        .networks {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: rgba(15,23,42,.6);
            border-radius: 12px;
            border: 1px solid var(--card-border);
            flex-wrap: wrap;
        }

        .network-label { font-size: 11px; color: #64748b; font-weight: 600; }

        .network-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .network-pill.mtn   { background: rgba(255,204,0,.08); border: 1px solid rgba(255,204,0,.3); color: #fbbf24; }
        .network-pill.airtel{ background: rgba(230,0,0,.08);   border: 1px solid rgba(230,0,0,.3);   color: #f87171; }

        .dot { width: 7px; height: 7px; border-radius: 50%; }
        .dot.yellow { background: var(--momo-yellow); }
        .dot.red    { background: var(--airtel-red); }

        /* Details table */
        .details {
            background: rgba(2,6,23,.6);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .detail-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; }
        .detail-key { color: #64748b; }
        .detail-val { font-weight: 700; color: #e2e8f0; }
        .detail-val.phone-mono {
            font-family: 'JetBrains Mono', monospace;
            background: rgba(245,158,11,.08);
            border: 1px solid rgba(245,158,11,.2);
            color: #fbbf24;
            padding: 2px 7px;
            border-radius: 6px;
        }

        /* USSD simulation box */
        .ussd-box {
            background: linear-gradient(180deg, #111827, #0b0f19);
            border: 1px solid rgba(34,211,238,.2);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .ussd-icon {
            width: 36px; height: 36px; flex-shrink: 0;
            border-radius: 10px;
            background: rgba(34,211,238,.08);
            border: 1px solid rgba(34,211,238,.25);
            display: flex; align-items: center; justify-content: center;
            color: var(--cyan);
        }

        .ussd-icon svg { width: 18px; height: 18px; animation: bounce 1.8s ease-in-out infinite; }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(-4px); }
        }

        .ussd-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: var(--cyan); }
        .ussd-desc  { font-size: 12px; color: #cbd5e1; line-height: 1.6; margin-top: 4px; }

        /* Buttons */
        .btn-confirm {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #059669, #10b981, #0d9488);
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: .03em;
            cursor: pointer;
            transition: all .25s;
            box-shadow: 0 10px 28px rgba(5, 150, 105, .25);
            text-decoration: none;
        }

        .btn-confirm:hover { filter: brightness(1.1); transform: translateY(-2px); box-shadow: 0 14px 32px rgba(5,150,105,.35); }
        .btn-confirm:active { transform: translateY(0); }

        .btn-cancel {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            font-size: 12px;
            color: #64748b;
            background: none;
            border: none;
            cursor: pointer;
            transition: color .2s;
            font-family: inherit;
            padding: 6px;
            text-decoration: none;
        }

        .btn-cancel:hover { color: #f87171; }

        /* Footer */
        .footer {
            background: #080c14;
            padding: 12px 24px;
            text-align: center;
            font-size: 11px;
            color: #334155;
            border-top: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .footer svg { width: 13px; height: 13px; color: var(--cyan); }
    </style>
</head>
<body>

    <div class="card">
        <div class="top-bar"></div>

        <!-- Header -->
        <div class="header">
            <div class="logo-wrap">
                <div class="logo-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </div>
                <div>
                    <div class="logo-text">ioTec<span>Pay</span></div>
                    <div class="logo-sub">Uganda Mobile Money Gateway</div>
                </div>
            </div>
            <span class="sandbox-badge">
                <span class="ping"></span>
                Sandbox Mode
            </span>
        </div>

        <!-- Amount -->
        <div class="amount-block">
            <div>
                <div class="merchant-label">Recipient / Merchant</div>
                <div class="merchant-name">LUXE Networks</div>
                <div class="merchant-purpose">Purpose: {{ ucfirst($sessionData['order_type'] ?? 'Order') }}</div>
            </div>
            <div>
                <div class="amount-label">Total Payable</div>
                <div class="amount-value">UGX {{ number_format($sessionData['amount'] ?? 0) }}</div>
            </div>
        </div>

        <!-- Body -->
        <div class="body">

            <!-- Networks -->
            <div class="networks">
                <span class="network-label">Supported Networks:</span>
                <span class="network-pill mtn"><span class="dot yellow"></span> MTN MoMo (*165#)</span>
                <span class="network-pill airtel"><span class="dot red"></span> Airtel Money (*185#)</span>
            </div>

            <!-- Details -->
            <div class="details">
                <div class="detail-row">
                    <span class="detail-key">Customer:</span>
                    <span class="detail-val">{{ $sessionData['name'] ?? 'Valued Customer' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-key">Mobile Money MSISDN:</span>
                    <span class="detail-val phone-mono">{{ $sessionData['phone'] ?? '+256700000000' }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-key">Transaction Reference:</span>
                    <span class="detail-val" style="font-family:'JetBrains Mono',monospace;font-size:11px;color:#94a3b8">{{ $reference }}</span>
                </div>
            </div>

            <!-- USSD Simulation -->
            <div class="ussd-box">
                <div class="ussd-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <div class="ussd-title">Instant USSD Push Notification</div>
                    <p class="ussd-desc">
                        A secure payment prompt has been <em>simulated</em> to
                        <strong style="color:#fff">{{ $sessionData['phone'] ?? 'your handset' }}</strong>.
                        In live mode, the subscriber enters their secret Mobile Money PIN to approve the transfer.
                    </p>
                </div>
            </div>

            <!-- Confirm Form -->
            <form action="{{ route('iotech.sandbox.pay', ['reference' => $reference]) }}" method="POST">
                @csrf
                <button type="submit" class="btn-confirm">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    Simulate PIN Authorization &amp; Complete Payment
                </button>
            </form>

            <!-- Cancel -->
            <a href="{{ route('iotech.sandbox.cancel', ['reference' => $reference]) }}" class="btn-cancel">
                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Cancel transaction and return
            </a>

        </div>

        <!-- Footer -->
        <div class="footer">
            <svg fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>Secured via ioTec Pay OAuth 2.0 &amp; Mobile Money Integration</span>
        </div>
    </div>

</body>
</html>
