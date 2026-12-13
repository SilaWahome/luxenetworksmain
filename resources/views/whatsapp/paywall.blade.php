<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Instant WhatsApp Payment | Luxenetworks</title>
    <script src="https://js.paystack.co/v1/inline.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: #060d14;
            color: #f3f4f6;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            align-items: center;
            padding: 12px;
        }
        @media (min-width: 520px) {
            body { justify-content: center; padding: 24px; }
        }
        .sheet {
            width: 100%;
            max-width: 440px;
            background: #0d1824;
            border: 1px solid rgba(37, 211, 102, 0.25);
            border-radius: 24px;
            padding: 24px 20px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.75);
            position: relative;
        }
        .handle {
            width: 44px;
            height: 5px;
            background: rgba(255, 255, 255, 0.18);
            border-radius: 99px;
            margin: 0 auto 16px;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .wa-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            background: rgba(37, 211, 102, 0.15);
            border: 1px solid rgba(37, 211, 102, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        .brand-title {
            font-size: 1rem;
            font-weight: 700;
            color: #fff;
        }
        .brand-sub {
            font-size: 0.75rem;
            color: #9ca3af;
        }
        .ref-pill {
            font-family: monospace;
            font-size: 0.72rem;
            padding: 4px 9px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.06);
            color: #d4af37;
            border: 1px solid rgba(212, 175, 55, 0.25);
        }
        .summary-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 18px;
        }
        .summary-label {
            font-size: 0.78rem;
            color: #9ca3af;
            margin-bottom: 4px;
        }
        .summary-purpose {
            font-size: 0.95rem;
            font-weight: 600;
            color: #e5e7eb;
            margin-bottom: 10px;
        }
        .summary-amount {
            font-size: 1.65rem;
            font-weight: 800;
            color: #25D366;
            letter-spacing: -0.02em;
        }
        .gateway-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 16px;
        }
        .gw-tab {
            padding: 11px 10px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.02);
            color: #9ca3af;
            font-size: 0.82rem;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .gw-tab.active {
            background: rgba(37, 211, 102, 0.14);
            border-color: #25D366;
            color: #fff;
        }
        .field-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #d1d5db;
            margin-bottom: 6px;
        }
        .phone-input {
            width: 100%;
            padding: 14px 14px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: #060d14;
            color: #fff;
            font-size: 1.05rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            outline: none;
            margin-bottom: 6px;
        }
        .phone-input:focus {
            border-color: #25D366;
            box-shadow: 0 0 0 3px rgba(37, 211, 102, 0.15);
        }
        .phone-hint {
            font-size: 0.74rem;
            color: #9ca3af;
            margin-bottom: 16px;
        }
        .btn-primary {
            width: 100%;
            padding: 15px 18px;
            border: none;
            border-radius: 14px;
            background: #25D366;
            color: #060d14;
            font-size: 0.98rem;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: opacity 0.2s, transform 0.1s;
        }
        .btn-primary:active { transform: scale(0.99); }
        .btn-primary:disabled { opacity: 0.6; cursor: wait; }
        .btn-secondary {
            width: 100%;
            margin-top: 10px;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid rgba(212, 175, 55, 0.35);
            background: rgba(212, 175, 55, 0.08);
            color: #f3f4f6;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .status-banner {
            margin-top: 14px;
            padding: 12px 14px;
            border-radius: 12px;
            font-size: 0.83rem;
            line-height: 1.45;
            display: none;
        }
        .status-banner.info {
            display: block;
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #a7f3d0;
        }
        .status-banner.error {
            display: block;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fecaca;
        }
        .verified-name {
            margin-top: 6px;
            font-weight: 700;
            color: #fff;
        }
        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(6, 13, 20, 0.3);
            border-top-color: #060d14;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            display: none;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
@php
    $isUganda = ($payment->gateway === 'iotech' || $payment->currency === 'UGX');
    $baseKes  = ($payment->currency === 'KES') ? (int) round($payment->amount) : (int) max(10, round($payment->amount / 30));
    $baseUgx  = ($payment->currency === 'UGX') ? (int) round($payment->amount) : (int) round($payment->amount * 30);
    $initialPhone = preg_replace('/[^0-9]/', '', $payment->phone ?? '');
    if (strlen($initialPhone) > 12) {
        $initialPhone = '';
    }
    $verifiedPayer = $payment->metadata['verified_payer_name'] ?? null;
@endphp

<div class="sheet">
    <div class="handle"></div>

    <div class="header">
        <div class="brand">
            <div class="wa-badge">📲</div>
            <div>
                <div class="brand-title">Luxenet WhatsApp Pay</div>
                <div class="brand-sub">Instant Mobile Money & M-Pesa Prompt</div>
            </div>
        </div>
        <span class="ref-pill">{{ $payment->reference }}</span>
    </div>

    <div class="summary-box">
        <div class="summary-label">Payment For</div>
        <div class="summary-purpose">{{ $payment->purpose }}</div>
        <div class="summary-amount" id="amountDisplay">
            {{ $isUganda ? 'UGX ' . number_format($baseUgx) : 'KES ' . number_format($baseKes) }}
        </div>
        @if($verifiedPayer)
            <div class="verified-name">👤 Verified Account: {{ $verifiedPayer }}</div>
        @endif
    </div>

    <div class="gateway-tabs">
        <button type="button" class="gw-tab {{ !$isUganda ? 'active' : '' }}" id="tabKe" onclick="selectGateway('paystack')">
            🇰🇪 Kenya (M-Pesa)<br>
            <small>Paystack • KES {{ number_format($baseKes) }}</small>
        </button>
        <button type="button" class="gw-tab {{ $isUganda ? 'active' : '' }}" id="tabUg" onclick="selectGateway('iotech')">
            🇺🇬 Uganda (MoMo)<br>
            <small>ioTec • UGX {{ number_format($baseUgx) }}</small>
        </button>
    </div>

    <form id="promptForm" onsubmit="sendPhonePrompt(event)">
        <label class="field-label" id="phoneLabel">
            {{ $isUganda ? 'Enter MTN or Airtel Uganda Number to Prompt:' : 'Enter Safaricom M-Pesa Number to Prompt:' }}
        </label>
        <input
            type="tel"
            id="phoneInput"
            class="phone-input"
            value="{{ $initialPhone }}"
            placeholder="{{ $isUganda ? 'e.g. 0770 112 233 or 0750 445 566' : 'e.g. 0712 001 122 or 0722 334 455' }}"
            required
        >
        <div class="phone-hint" id="phoneHint">
            {{ $isUganda
                ? 'We will call this line via ioTec to display the USSD PIN popup on your screen.'
                : 'We will call this line via Paystack to display the M-Pesa STK PIN popup on your screen.' }}
        </div>

        <button type="submit" class="btn-primary" id="submitBtn">
            <span class="spinner" id="btnSpinner"></span>
            <span id="btnText">📲 Send PIN Prompt to This Number</span>
        </button>
    </form>

    <button type="button" class="btn-secondary" id="paystackInlineBtn" onclick="openPaystackInline()" style="{{ $isUganda ? 'display:none;' : '' }}">
        ⚡ Or Pay via Paystack Express Popup (M-Pesa / Card)
    </button>

    <div id="statusBanner" class="status-banner"></div>
</div>

<script>
    let currentGateway = '{{ $isUganda ? "iotech" : "paystack" }}';
    const baseKes = {{ $baseKes }};
    const baseUgx = {{ $baseUgx }};
    const paymentRef = '{{ $payment->reference }}';
    let activePaystackRef = '{{ $payment->paystack_reference ?: $payment->reference }}';
    let pollTimer = null;

    function selectGateway(gw) {
        currentGateway = gw;
        document.getElementById('tabKe').classList.toggle('active', gw === 'paystack');
        document.getElementById('tabUg').classList.toggle('active', gw === 'iotech');

        const amountEl = document.getElementById('amountDisplay');
        const labelEl  = document.getElementById('phoneLabel');
        const inputEl  = document.getElementById('phoneInput');
        const hintEl   = document.getElementById('phoneHint');
        const inlineBtn = document.getElementById('paystackInlineBtn');

        if (gw === 'iotech') {
            amountEl.textContent = 'UGX ' + baseUgx.toLocaleString();
            labelEl.textContent  = 'Enter MTN or Airtel Uganda Number to Prompt:';
            inputEl.placeholder  = 'e.g. 0770 112 233 or 0750 445 566';
            hintEl.textContent   = 'We will call this line via ioTec to display the USSD PIN popup on your screen.';
            inlineBtn.style.display = 'none';
        } else {
            amountEl.textContent = 'KES ' + baseKes.toLocaleString();
            labelEl.textContent  = 'Enter Safaricom M-Pesa Number to Prompt:';
            inputEl.placeholder  = 'e.g. 0712 001 122 or 0722 334 455';
            hintEl.textContent   = 'We will call this line via Paystack to display the M-Pesa STK PIN popup on your screen.';
            inlineBtn.style.display = 'flex';
        }
    }

    async function sendPhonePrompt(e) {
        e.preventDefault();
        const phone = document.getElementById('phoneInput').value.trim();
        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const btnText = document.getElementById('btnText');
        const banner = document.getElementById('statusBanner');

        btn.disabled = true;
        spinner.style.display = 'inline-block';
        btnText.textContent = 'Calling Gateway & Sending Prompt...';
        banner.className = 'status-banner info';
        banner.textContent = 'Connecting to ' + (currentGateway === 'iotech' ? 'ioTec Mobile Money' : 'Paystack M-Pesa') + '...';

        try {
            const res = await fetch('/whatsapp/pay/' + encodeURIComponent(paymentRef) + '/trigger', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ phone: phone, gateway: currentGateway })
            });
            const data = await res.json();

            if (data.redirect_url) {
                window.location.href = data.redirect_url;
                return;
            }

            if (data.paystack_reference) {
                activePaystackRef = data.paystack_reference;
            }

            if (data.success) {
                banner.className = 'status-banner info';
                let html = '✅ <strong>' + (data.message || 'PIN Prompt sent!') + '</strong>';
                if (data.payer_name) {
                    html += '<div class="verified-name">👤 Verified Account: ' + data.payer_name + (data.vendor ? ' (' + data.vendor + ')' : '') + '</div>';
                }
                html += '<div style="margin-top:6px;font-size:0.78rem;opacity:0.9;">Waiting for you to enter your PIN on your phone... (Auto-confirming)</div>';
                banner.innerHTML = html;
                startPolling();
            } else {
                banner.className = 'status-banner error';
                let errHtml = '⚠️ <strong>' + (data.message || 'Could not trigger prompt.') + '</strong>';
                if (data.payer_name) {
                    errHtml += '<div class="verified-name">👤 Account: ' + data.payer_name + (data.vendor ? ' (' + data.vendor + ')' : '') + '</div>';
                }
                banner.innerHTML = errHtml;
            }
        } catch (err) {
            banner.className = 'status-banner error';
            banner.textContent = '⚠️ Network error sending prompt. Please try again.';
        } finally {
            btn.disabled = false;
            spinner.style.display = 'none';
            btnText.textContent = '📲 Re-send PIN Prompt to This Number';
        }
    }

    function openPaystackInline() {
        const handler = PaystackPop.setup({
            key: '{{ $paystackPublicKey }}',
            email: '{{ $payment->metadata["email"] ?? "wa-customer@luxenetworks.co.ke" }}',
            amount: baseKes * 100,
            currency: 'KES',
            ref: 'PSK_INL_' + Math.floor((Math.random() * 1000000000) + 1),
            callback: function(response) {
                window.location.href = '/whatsapp/payment/callback?reference=' + encodeURIComponent(paymentRef) + '&trxref=' + encodeURIComponent(response.reference);
            }
        });
        handler.openIframe();
    }

    function startPolling() {
        if (pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(async () => {
            try {
                const res = await fetch('/whatsapp/pay/' + encodeURIComponent(paymentRef) + '/status?paystack_ref=' + encodeURIComponent(activePaystackRef));
                const data = await res.json();
                if (data.status === 'paid' && data.redirect_url) {
                    clearInterval(pollTimer);
                    window.location.href = data.redirect_url;
                }
            } catch (e) {}
        }, 3000);
    }

    // Start polling automatically if a prompt was just sent from WhatsApp
    startPolling();
</script>
</body>
</html>

