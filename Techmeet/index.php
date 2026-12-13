<?php
$config_file  = __DIR__ . '/config.json';
$event_title  = 'TECHMEET';
$event_date   = 'APR 06, 2026';
$event_time   = '2:30 PM';
$event_location = 'SILVERBACK LOUNGE';
$ticket_price = 0;
$currency     = 'KES';

if (file_exists($config_file)) {
    $cfg = json_decode(file_get_contents($config_file), true);
    if (!empty($cfg['event_title']))        $event_title    = $cfg['event_title'];
    if (!empty($cfg['event_date']))         $event_date     = $cfg['event_date'];
    if (!empty($cfg['event_time']))         $event_time     = $cfg['event_time'];
    if (!empty($cfg['event_location']))     $event_location = $cfg['event_location'];
    if (isset($cfg['event_ticket_price']))  $ticket_price   = floatval($cfg['event_ticket_price']);
    if (!empty($cfg['currency']))           $currency       = $cfg['currency'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($event_title) ?> – Claim Your Ticket</title>
    <meta name="description" content="Claim your VIP ticket for <?= htmlspecialchars($event_title) ?> on <?= htmlspecialchars($event_date) ?> at <?= htmlspecialchars($event_location) ?>">
    <link rel="stylesheet" href="style.css">
    <style>
        /* ── Payment-step extras ── */
        .step { display: none; }
        .step.active { display: block; animation: fadeIn 0.35s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: translateY(0); } }

        .price-badge {
            background: rgba(184,150,42,.15);
            border: 1px solid #b8962a;
            border-radius: 14px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .price-badge .label {
            font-size: .72rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            color: #b8962a;
            font-weight: 800;
            display: block;
            margin-bottom: .25rem;
        }
        .price-badge .amount {
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
        }
        .price-badge .note {
            font-size: .78rem;
            color: var(--text-secondary);
            margin-top: .4rem;
        }

        /* ── Polling / pending status box ── */
        .pending-box {
            background: rgba(100,180,255,.08);
            border: 1px solid rgba(100,180,255,.3);
            border-radius: 14px;
            padding: 1.5rem;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .spinner {
            width: 44px; height: 44px;
            border: 4px solid rgba(255,255,255,.15);
            border-top-color: #b8962a;
            border-radius: 50%;
            animation: spin .85s linear infinite;
            margin: 0 auto 1rem;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .pending-ref {
            font-size: .75rem;
            color: var(--text-secondary);
            word-break: break-all;
            margin-top: .5rem;
        }
        .back-link {
            background: transparent;
            border: 1px solid var(--glass-border);
            margin-top: .6rem;
        }

        /* ── ticket ── */
        .ticket-container { perspective: 1000px; }
        .ticket { animation: ticketReveal .6s cubic-bezier(.22,1,.36,1); }
        @keyframes ticketReveal {
            from { opacity: 0; transform: rotateY(-15deg) scale(.9); }
            to   { opacity: 1; transform: rotateY(0) scale(1); }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1 class="hero-title"><?= htmlspecialchars($event_title) ?></h1>
        <p class="subtitle">Confirm your attendance &amp; claim your VIP ticket</p>

        <!-- ═══ STEP 1 : Enter phone ══════════════════════════════ -->
        <div id="step-1" class="step active">
            <div class="form-group">
                <label for="phone">Enter your WhatsApp phone number</label>
                <input type="tel" id="phone" placeholder="e.g. 0712 345 678" autocomplete="tel">
            </div>
            <button id="btn-verify" onclick="verifyPhone()">Verify Registration</button>
            <div id="error-1" class="error-msg"></div>
        </div>

        <!-- ═══ STEP 2 : Pay ══════════════════════════════════════ -->
        <div id="step-2" class="step">
            <div class="form-group">
                <label>Registration found for:</label>
                <div id="display-name" style="font-size:1.4rem;font-weight:700;margin:.5rem 0 1.2rem;color:#fff;"></div>
            </div>

            <div class="price-badge">
                <span class="label">Ticket Fee</span>
                <div class="amount" id="display-price">KES 0</div>
                <div class="note">Payment processed securely via IOtech Gateway</div>
            </div>

            <div class="form-group">
                <label for="payment_phone">Mobile Money number to receive STK push</label>
                <input type="tel" id="payment_phone" placeholder="e.g. 0712 345 678" autocomplete="tel">
                <small style="color:var(--text-secondary);display:block;margin-top:.4rem;font-size:.78rem;">
                    A payment prompt will be sent to this number. Use it to authenticate your registration.
                </small>
            </div>

            <button id="btn-pay" onclick="initiatePayment()">
                <?= $ticket_price > 0 ? 'Pay &amp; Claim VIP Ticket' : 'Claim Free VIP Ticket' ?>
            </button>
            <button class="back-link" onclick="goTo(1)">← Go Back</button>
            <div id="error-2" class="error-msg"></div>
        </div>

        <!-- ═══ STEP 3 : Polling (waiting for M-Pesa) ════════════ -->
        <div id="step-3" class="step">
            <div class="pending-box">
                <div class="spinner"></div>
                <h3 style="color:#fff;margin-bottom:.5rem;">Check your phone!</h3>
                <p style="color:var(--text-secondary);font-size:.9rem;">
                    An IOtech payment prompt has been sent to <strong id="poll-phone" style="color:#fff;"></strong>.<br>
                    Enter your M-Pesa / Mobile Money PIN to complete payment.
                </p>
                <div class="pending-ref">Ref: <span id="poll-ref"></span></div>
            </div>
            <p id="poll-status" style="text-align:center;color:var(--text-secondary);font-size:.85rem;margin-bottom:1rem;">Waiting for payment confirmation…</p>
            <button class="back-link" onclick="cancelPoll()">✕ Cancel &amp; try again</button>
            <div id="error-3" class="error-msg"></div>
        </div>

        <!-- ═══ STEP 4 : VIP Ticket ═══════════════════════════════ -->
        <div id="step-4" class="step">
            <div class="ticket-container">
                <div class="ticket" id="ticket-content">
                    <div class="ticket-header">
                        <div class="pattern-overlay"></div>
                        <div class="header-content">
                            <div class="event-caps">TECHMEET TICKET</div>
                            <div class="event-title"><?= htmlspecialchars(strtoupper($event_title)) ?></div>
                        </div>
                        <div class="ticket-type">VIP ADMIT ONE</div>
                    </div>
                    <div class="ticket-body">
                        <div class="ticket-details">
                            <div class="detail-group">
                                <label>GUEST NAME</label>
                                <div class="value" id="ticket-name">---</div>
                            </div>
                            <div class="detail-group">
                                <label>TICKET ID</label>
                                <div class="value accent" id="ticket-id">#TM-0000</div>
                            </div>
                            <div class="detail-group">
                                <label>DATE &amp; TIME</label>
                                <div class="value"><?= htmlspecialchars($event_date) ?> | <?= htmlspecialchars($event_time) ?></div>
                            </div>
                            <div class="detail-group">
                                <label>LOCATION</label>
                                <div class="value"><?= htmlspecialchars($event_location) ?></div>
                            </div>
                        </div>
                        <div class="ticket-qr">
                            <img id="qr-code-img" src="" alt="QR Code">
                            <div class="qr-label">SCAN AT ENTRANCE</div>
                        </div>
                    </div>
                    <div class="ticket-footer">
                        <div class="footer-msg">"The future is built by those who lead with AI."</div>
                        <div class="arrival-note">Arrival: 2:00 PM (Sharp)</div>
                    </div>
                </div>
            </div>
            <button onclick="handleDownload()" style="margin-top:2rem;background:var(--secondary);color:#000;border:none;">
                Download / Print Ticket
            </button>
            <p style="text-align:center;margin-top:1.5rem;font-size:.85rem;color:var(--text-secondary);">
                Take a screenshot of this ticket and present it at the entrance.
            </p>
        </div>
    </div>
</div>

<style>
.error-msg { color:#ff4d4d; margin-top:.9rem; text-align:center; font-size:.88rem; min-height:1.2rem; }
</style>

<script>
// ── App state ─────────────────────────────────────────────────────
const state = {
    phone: '',
    name: '',
    ticket_price: <?= $ticket_price ?>,
    currency: '<?= $currency ?>',
    pay_phone: '',
    reference: '',
    poll_timer: null,
    poll_count: 0,
    MAX_POLLS: 40,   // ~2 minutes @ 3s interval
};

// ── Utilities ─────────────────────────────────────────────────────
function goTo(step) {
    document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
    document.getElementById('step-' + step).classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function setError(step, msg) {
    document.getElementById('error-' + step).innerText = msg;
}

function normalizePhone(phone) {
    phone = phone.replace(/[^0-9]/g, '');
    if (phone.startsWith('254') && phone.length === 12) phone = '0' + phone.substring(3);
    if (phone.startsWith('256') && phone.length === 12) phone = '0' + phone.substring(3);
    if (phone.length === 9 && phone[0] !== '0') phone = '0' + phone;
    return phone;
}

// ── Step 1: Verify phone ──────────────────────────────────────────
async function verifyPhone() {
    const raw = document.getElementById('phone').value.trim();
    setError(1, '');
    if (!raw) { setError(1, 'Please enter your phone number.'); return; }

    const btn = document.getElementById('btn-verify');
    btn.disabled = true; btn.innerText = 'Verifying…';

    try {
        const res  = await fetch('api.php?action=verify_phone&phone=' + encodeURIComponent(normalizePhone(raw)));
        const data = await res.json();

        if (!data.success) { setError(1, data.message); return; }

        state.phone = data.phone;
        state.name  = data.name;

        if (data.already_confirmed) {
            // Already paid — jump straight to ticket
            showTicket(data.ticket_id, data.name);
            return;
        }

        state.ticket_price = data.ticket_price ?? state.ticket_price;
        state.currency     = data.currency     ?? state.currency;

        document.getElementById('display-name').innerText = data.name;
        document.getElementById('payment_phone').value    = data.phone;

        const priceEl = document.getElementById('display-price');
        const btnPay  = document.getElementById('btn-pay');
        if (state.ticket_price > 0) {
            priceEl.innerText  = state.currency + ' ' + state.ticket_price.toLocaleString();
            btnPay.innerHTML   = 'Pay ' + state.currency + ' ' + state.ticket_price.toLocaleString() + ' &amp; Claim VIP Ticket';
        } else {
            priceEl.innerText  = 'FREE INVITE';
            btnPay.innerText   = 'Claim Free VIP Ticket';
        }
        goTo(2);
    } catch (e) {
        setError(1, 'Connection error. Please try again.');
    } finally {
        btn.disabled = false; btn.innerText = 'Verify Registration';
    }
}

// ── Step 2: Initiate payment (STK push) ──────────────────────────
async function initiatePayment() {
    const payPhone = document.getElementById('payment_phone').value.trim();
    setError(2, '');
    if (!payPhone) { setError(2, 'Please enter your Mobile Money phone number.'); return; }

    state.pay_phone = normalizePhone(payPhone);

    const btn = document.getElementById('btn-pay');
    btn.disabled = true;
    btn.innerText = state.ticket_price > 0 ? 'Sending payment prompt…' : 'Claiming ticket…';

    const form = new FormData();
    form.append('phone',         state.phone);
    form.append('name',          state.name);
    form.append('payment_phone', state.pay_phone);

    try {
        const res  = await fetch('api.php?action=initiate_payment', { method: 'POST', body: form });
        const data = await res.json();

        if (!data.success) { setError(2, data.message); return; }

        // Redirect to IOtech hosted checkout if URL provided
        if (data.checkout_url) {
            window.location.href = data.checkout_url;
            return;
        }

        // Free ticket — go straight to ticket display
        if (data.free) {
            showTicket(data.ticket_id, data.name);
            return;
        }

        // Paid & STK dispatched — show polling screen
        state.reference = data.reference;
        document.getElementById('poll-phone').innerText = state.pay_phone;
        document.getElementById('poll-ref').innerText   = data.reference;
        goTo(3);
        startPolling();
    } catch (e) {
        setError(2, 'Connection error. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = state.ticket_price > 0
            ? 'Pay ' + state.currency + ' ' + state.ticket_price.toLocaleString() + ' &amp; Claim VIP Ticket'
            : 'Claim Free VIP Ticket';
    }
}

// ── Step 3: Poll for payment confirmation ─────────────────────────
function startPolling() {
    state.poll_count = 0;
    clearInterval(state.poll_timer);
    state.poll_timer = setInterval(pollPayment, 3000);
}

async function pollPayment() {
    state.poll_count++;
    const statusEl = document.getElementById('poll-status');

    if (state.poll_count > state.MAX_POLLS) {
        clearInterval(state.poll_timer);
        setError(3, 'Payment timed out. Please try again or contact support.');
        statusEl.innerText = '';
        return;
    }

    try {
        const res  = await fetch('api.php?action=check_payment&reference=' + encodeURIComponent(state.reference));
        const data = await res.json();

        if (data.status === 'confirmed') {
            clearInterval(state.poll_timer);
            showTicket(data.ticket_id, data.name);
        } else if (data.status === 'failed') {
            clearInterval(state.poll_timer);
            setError(3, 'Payment failed or was cancelled. Please go back and try again.');
            statusEl.innerText = '';
        } else {
            const dots = '.'.repeat((state.poll_count % 3) + 1);
            statusEl.innerText = 'Waiting for payment confirmation' + dots;
        }
    } catch (e) {
        // Network blip — keep polling
    }
}

function cancelPoll() {
    clearInterval(state.poll_timer);
    setError(3, '');
    goTo(2);
}

// ── Step 4: Show ticket ───────────────────────────────────────────
function showTicket(ticketId, name) {
    document.getElementById('ticket-name').innerText = name;
    document.getElementById('ticket-id').innerText   = ticketId;
    const qrData = encodeURIComponent(ticketId + ' | ' + name);
    document.getElementById('qr-code-img').src = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + qrData;
    goTo(4);
}

// ── Download / print ──────────────────────────────────────────────
async function handleDownload() {
    try {
        const f = new FormData();
        f.append('phone', state.phone);
        await fetch('api.php?action=mark_downloaded', { method: 'POST', body: f });
    } catch (e) {}
    window.print();
}
</script>

</body>
</html>
