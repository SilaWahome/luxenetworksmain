<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authorizing Mobile Money Payment | Luxenet Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            background-color: #060d14;
            color: white;
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .pending-container {
            max-width: 620px;
            margin: 100px auto 60px;
            padding: 0 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .pending-card {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 28px;
            padding: 44px 36px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
        }

        .pending-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #b8962a, #d4af37, #f59e0b, #b8962a);
            background-size: 200% 100%;
            animation: gradient-slide 3s linear infinite;
        }

        @keyframes gradient-slide {
            0% { background-position: 0% 0%; }
            100% { background-position: 200% 0%; }
        }

        /* Pulse icon animation */
        .pulse-phone-wrap {
            position: relative;
            width: 90px;
            height: 90px;
            margin: 0 auto 26px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pulse-ring {
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 2px solid rgba(212, 175, 55, 0.4);
            animation: ring-pulse 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        }

        .pulse-ring:nth-child(2) {
            animation-delay: 0.6s;
        }

        @keyframes ring-pulse {
            0% { transform: scale(0.85); opacity: 0.8; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        .phone-circle {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(184, 150, 42, 0.25), rgba(212, 175, 55, 0.1));
            border: 1.5px solid rgba(212, 175, 55, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.9rem;
            color: #d4af37;
            position: relative;
            z-index: 2;
        }

        .phone-flag {
            position: absolute;
            bottom: -2px;
            right: -2px;
            font-size: 1.1rem;
            background: #060d14;
            border-radius: 50%;
            padding: 2px;
        }

        .pending-title {
            font-size: 1.75rem;
            font-weight: 800;
            color: white;
            margin-bottom: 10px;
            letter-spacing: -0.02em;
        }

        .pending-subtitle {
            color: #9ca3af;
            font-size: 0.95rem;
            line-height: 1.55;
            margin-bottom: 28px;
        }

        .highlight-phone {
            color: #d4af37;
            font-weight: 700;
        }

        /* Order Box */
        .order-summary-box {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 18px;
            padding: 18px 22px;
            margin-bottom: 26px;
            text-align: left;
        }

        .order-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 0.88rem;
            color: #9ca3af;
        }

        .order-row:last-child {
            margin-bottom: 0;
            padding-top: 10px;
            border-top: 1px dashed rgba(255, 255, 255, 0.08);
            font-weight: 700;
            font-size: 1.05rem;
            color: white;
        }

        .order-val {
            color: white;
            font-weight: 600;
        }

        .order-amount {
            color: #d4af37 !important;
            font-weight: 800 !important;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 24px;
            border-radius: 30px;
            font-size: 0.92rem;
            font-weight: 700;
            margin-bottom: 24px;
            transition: all 0.3s;
        }

        .status-badge.pending {
            background: rgba(212, 175, 55, 0.12);
            color: #d4af37;
            border: 1px solid rgba(212, 175, 55, 0.3);
        }

        .status-badge.success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.4);
        }

        .status-badge.failed {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.4);
        }

        /* Step instructions */
        .instruction-steps {
            background: rgba(184, 150, 42, 0.05);
            border: 1px solid rgba(184, 150, 42, 0.2);
            border-radius: 16px;
            padding: 18px 20px;
            text-align: left;
            margin-bottom: 28px;
        }

        .instruction-title {
            font-size: 0.82rem;
            font-weight: 800;
            color: #d4af37;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .steps-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 0.85rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .steps-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.45;
        }

        .step-num {
            background: #b8962a;
            color: #060d14;
            font-size: 0.72rem;
            font-weight: 800;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 2px;
        }

        .btn-check-now {
            background: linear-gradient(135deg, #b8962a, #d4af37);
            color: #060d14;
            font-weight: 800;
            font-size: 0.95rem;
            padding: 13px 26px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            width: 100%;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-check-now:hover {
            opacity: 0.95;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(184, 150, 42, 0.35);
        }

        .btn-cancel {
            display: inline-block;
            margin-top: 14px;
            color: #9ca3af;
            font-size: 0.85rem;
            text-decoration: none;
            transition: color 0.2s;
        }

        .btn-cancel:hover {
            color: white;
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <nav style="padding: 20px 5%; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.06);">
        <a href="{{ url('/') }}" style="display: flex; align-items: center; gap: 8px; text-decoration: none;">
            <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet" style="height: 34px;">
        </a>
        <a href="{{ route('shop.cart') }}" style="color: #9ca3af; font-size: 0.88rem; text-decoration: none; display: flex; align-items: center; gap: 6px;">
            <i class="fas fa-arrow-left"></i> Return to Cart
        </a>
    </nav>

    <div class="pending-container">
        <div class="pending-card">

            <div class="pulse-phone-wrap">
                <div class="pulse-ring"></div>
                <div class="pulse-ring"></div>
                <div class="phone-circle">
                    <i class="fas fa-mobile-alt"></i>
                    <span class="phone-flag">🇺🇬</span>
                </div>
            </div>

            <h1 class="pending-title">Check Your Phone!</h1>
            <p class="pending-subtitle">
                A Mobile Money payment prompt has been sent to<br>
                <span class="highlight-phone">{{ $order->phone ?: 'your mobile number' }}</span>.
            </p>

            <div id="status-badge" class="status-badge pending">
                <i class="fas fa-spinner fa-spin"></i>
                <span id="status-text">Awaiting Mobile Money PIN...</span>
            </div>

            <div class="order-summary-box">
                <div class="order-row">
                    <span>Order Reference</span>
                    <span class="order-val">#{{ substr($reference, 0, 18) }}...</span>
                </div>
                <div class="order-row">
                    <span>Provider</span>
                    <span class="order-val">ioTec Pay (MTN / Airtel UGX)</span>
                </div>
                <div class="order-row">
                    <span>Total Amount</span>
                    <span class="order-amount">UGX {{ number_format($order->total_amount, 0) }}</span>
                </div>
            </div>

            <div class="instruction-steps">
                <div class="instruction-title">
                    <i class="fas fa-shield-alt"></i> Quick 3-Step Verification
                </div>
                <ul class="steps-list">
                    <li>
                        <span class="step-num">1</span>
                        <span>Unlock your phone and look out for the USSD Mobile Money popup prompt.</span>
                    </li>
                    <li>
                        <span class="step-num">2</span>
                        <span>Enter your secret <strong>Mobile Money PIN</strong> to authorize the transfer.</span>
                    </li>
                    <li>
                        <span class="step-num">3</span>
                        <span>Keep this browser tab open. This page will automatically confirm your order as soon as payment is completed.</span>
                    </li>
                </ul>
            </div>

            <button type="button" class="btn-check-now" id="check-btn" onclick="checkPaymentStatus(true)">
                <i class="fas fa-sync-alt"></i> I Have Entered My PIN (Verify Now)
            </button>

            <div>
                <a href="{{ route('shop.cart') }}" class="btn-cancel">
                    <i class="fas fa-times-circle mr-1"></i> Cancel or Change Phone Number
                </a>
            </div>

        </div>
    </div>

    <script>
        const reference = '{{ $reference }}';
        const statusUrl = '{{ route('shop.checkout.status') }}?reference=' + encodeURIComponent(reference);
        let pollCount = 0;
        const maxPolls = 60; // Poll for up to 3 minutes (60 * 3s = 180s)
        let isPolling = true;

        async function checkPaymentStatus(isManual = false) {
            const statusBadge = document.getElementById('status-badge');
            const statusText  = document.getElementById('status-text');
            const checkBtn    = document.getElementById('check-btn');

            if (isManual) {
                checkBtn.disabled = true;
                checkBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking status...';
            }

            try {
                const response = await fetch(statusUrl, {
                    headers: { 'Accept': 'application/json' }
                });

                if (!response.ok) {
                    throw new Error('Status check failed');
                }

                const data = await response.json();

                if (data.status === 'paid' && data.redirect_url) {
                    isPolling = false;
                    statusBadge.className = 'status-badge success';
                    statusBadge.innerHTML = '<i class="fas fa-check-circle"></i> Payment Confirmed! Redirecting...';
                    checkBtn.style.display = 'none';

                    setTimeout(() => {
                        window.location.href = data.redirect_url;
                    }, 1200);
                    return;
                }

                if (data.status === 'failed') {
                    isPolling = false;
                    statusBadge.className = 'status-badge failed';
                    statusBadge.innerHTML = '<i class="fas fa-times-circle"></i> ' + (data.message || 'Payment failed or cancelled.');
                    checkBtn.innerHTML = '<i class="fas fa-redo"></i> Try Again in Cart';
                    checkBtn.onclick = () => window.location.href = '{{ route('shop.cart') }}';
                    checkBtn.disabled = false;
                    return;
                }

                // Still pending
                if (isManual) {
                    checkBtn.disabled = false;
                    checkBtn.innerHTML = '<i class="fas fa-sync-alt"></i> I Have Entered My PIN (Verify Now)';
                }

                const dots = '.'.repeat((pollCount % 3) + 1);
                statusText.innerText = 'Waiting for Mobile Money PIN confirmation' + dots;

            } catch (err) {
                console.warn('Polling check error:', err);
                if (isManual) {
                    checkBtn.disabled = false;
                    checkBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Check Again';
                }
            }
        }

        // Automatic polling every 3 seconds
        const pollInterval = setInterval(() => {
            if (!isPolling) {
                clearInterval(pollInterval);
                return;
            }

            pollCount++;
            if (pollCount > maxPolls) {
                clearInterval(pollInterval);
                isPolling = false;
                const statusBadge = document.getElementById('status-badge');
                statusBadge.className = 'status-badge failed';
                statusBadge.innerHTML = '<i class="fas fa-clock"></i> Payment verification timed out.';
                document.getElementById('check-btn').innerHTML = '<i class="fas fa-sync-alt"></i> Retry Check';
                document.getElementById('check-btn').disabled = false;
                return;
            }

            checkPaymentStatus(false);
        }, 3000);
    </script>
</body>
</html>
