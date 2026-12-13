<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register & Pay | {{ $settings['event_title'] ?? 'Tech Meet & Greet' }}</title>
    <meta name="description" content="Register for {{ $settings['event_title'] ?? 'Tech Meet & Greet' }} and claim your ticket.">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Paystack inline JS --}}
    <script src="https://js.paystack.co/v1/inline.js"></script>

    <style>
        :root {
            --ev-bg:     #060d14;
            --ev-gold:   #b8962a;
            --ev-glow:   rgba(184,150,42,.18);
            --ev-green:  #00cc88;
            --ev-red:    #ff4d4d;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--ev-bg);
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: stretch;
        }

        /* ── Layout ── */
        .wrapper { display: flex; width: 100%; min-height: 100vh; }

        .visual-panel {
            flex: 1;
            background:
                linear-gradient(135deg, rgba(6,13,20,.92), rgba(184,150,42,.12)),
                url('{{ asset('images/cloud-shaped-heads-collage.jpg') }}') center/cover;
            display: flex; align-items: center; justify-content: center;
            padding: 60px; position: relative;
        }
        .visual-panel::after {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(circle at center, transparent 30%, var(--ev-bg));
        }
        .visual-inner { position: relative; z-index: 2; max-width: 480px; }
        .visual-inner .tag {
            background: var(--ev-glow); border: 1px solid var(--ev-gold);
            color: var(--ev-gold); font-size: 10px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .12em;
            padding: 4px 12px; border-radius: 6px; display: inline-block; margin-bottom: 24px;
        }
        .visual-inner h2 { font-size: 46px; font-weight: 800; line-height: 1.08; margin-bottom: 20px; }
        .visual-inner p  { color: rgba(255,255,255,.55); font-size: 17px; line-height: 1.65; }

        .price-callout {
            margin-top: 36px;
            background: rgba(184,150,42,.1);
            border: 1px solid rgba(184,150,42,.35);
            border-radius: 18px;
            padding: 24px 28px;
        }
        .price-callout .usd-label { font-size: 11px; color: var(--ev-gold); font-weight: 800; text-transform: uppercase; letter-spacing: .1em; }
        .price-callout .usd-amount { font-size: 3.2rem; font-weight: 800; line-height: 1; margin: 8px 0 4px; }
        .price-callout .conversion { font-size: 12px; color: rgba(255,255,255,.45); }

        /* ── Form panel ── */
        .form-panel {
            width: 560px; flex-shrink: 0;
            background: var(--ev-bg);
            border-left: 1px solid rgba(255,255,255,.05);
            display: flex; align-items: flex-start; justify-content: center;
            padding: 48px 40px; overflow-y: auto;
        }
        .form-inner { width: 100%; max-width: 440px; }

        .brand { margin-bottom: 36px; }
        .brand img { height: 34px; }

        /* Steps */
        .step { display: none; }
        .step.active { display: block; animation: fadeUp .4s ease both; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Step indicator */
        .step-bar { display: flex; align-items: center; gap: 8px; margin-bottom: 32px; }
        .step-dot {
            width: 28px; height: 28px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; font-weight: 800; flex-shrink: 0;
            border: 2px solid rgba(255,255,255,.12);
            color: rgba(255,255,255,.35);
            transition: all .35s;
        }
        .step-dot.done  { background: var(--ev-green); border-color: var(--ev-green); color: #000; }
        .step-dot.active{ background: var(--ev-gold);  border-color: var(--ev-gold);  color: #000; }
        .step-line { flex: 1; height: 2px; background: rgba(255,255,255,.08); border-radius: 2px; }

        /* Section heading */
        .section-head { margin-bottom: 28px; }
        .section-head h3 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; margin-bottom: 6px; }
        .section-head p  { font-size: 14px; color: rgba(255,255,255,.45); }

        /* Input */
        .igroup { margin-bottom: 20px; position: relative; }
        .ilabel {
            display: block; font-size: 10px; font-weight: 800;
            text-transform: uppercase; letter-spacing: .1em;
            color: rgba(255,255,255,.38); margin-bottom: 7px; margin-left: 3px;
        }
        .ifield {
            width: 100%;
            background: rgba(255,255,255,.03);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 13px;
            padding: 13px 13px 13px 46px;
            color: #fff; font-size: 15px; font-family: inherit;
            transition: all .3s;
        }
        .ifield:focus {
            outline: none;
            border-color: var(--ev-gold);
            background: rgba(184,150,42,.05);
            box-shadow: 0 0 0 4px var(--ev-glow);
        }
        .igroup > i {
            position: absolute; left: 15px; top: 38px;
            color: rgba(255,255,255,.28); font-size: 13px; pointer-events: none;
        }
        textarea.ifield { padding-top: 13px; resize: none; }

        /* Buttons */
        .btn-primary {
            width: 100%; padding: 15px; border: none; border-radius: 13px;
            background: var(--ev-gold); color: #000;
            font-weight: 800; font-size: 15px; letter-spacing: .03em;
            cursor: pointer; transition: all .3s;
            box-shadow: 0 10px 28px rgba(184,150,42,.22);
        }
        .btn-primary:hover:not(:disabled) { filter: brightness(1.1); transform: translateY(-2px); }
        .btn-primary:disabled { opacity: .55; cursor: not-allowed; }
        .btn-ghost {
            width: 100%; padding: 13px; border: 1px solid rgba(255,255,255,.1);
            border-radius: 13px; background: transparent; color: rgba(255,255,255,.55);
            font-size: 14px; cursor: pointer; transition: all .3s; margin-top: 10px;
        }
        .btn-ghost:hover { border-color: rgba(255,255,255,.25); color: #fff; }

        /* Price badge */
        .pay-badge {
            background: rgba(184,150,42,.12);
            border: 1px solid rgba(184,150,42,.35);
            border-radius: 16px; padding: 20px 22px;
            margin-bottom: 24px;
        }
        .pay-badge .pb-label { font-size: 10px; color: var(--ev-gold); font-weight: 800; text-transform: uppercase; letter-spacing: .1em; }
        .pay-badge .pb-usd   { font-size: 2.6rem; font-weight: 800; margin: 6px 0 2px; }
        .pay-badge .pb-conv  { font-size: 12px; color: rgba(255,255,255,.45); }
        .pay-badge .pb-note  { font-size: 12px; color: rgba(255,255,255,.4); margin-top: 8px; border-top: 1px solid rgba(255,255,255,.06); padding-top: 8px; }

        /* Spinner / pending */
        .pending-box {
            background: rgba(100,180,255,.06);
            border: 1px solid rgba(100,180,255,.2);
            border-radius: 16px; padding: 28px;
            text-align: center; margin-bottom: 20px;
        }
        .spinner {
            width: 46px; height: 46px;
            border: 4px solid rgba(255,255,255,.1);
            border-top-color: var(--ev-gold);
            border-radius: 50%;
            animation: spin .8s linear infinite;
            margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Ticket */
        .ticket-wrap { perspective: 900px; }
        .ticket {
            background: #fff; color: #000;
            border-radius: 20px; overflow: hidden;
            box-shadow: 0 30px 60px rgba(0,0,0,.5);
            animation: ticketIn .6s cubic-bezier(.22,1,.36,1) both;
        }
        @keyframes ticketIn {
            from { opacity:0; transform: rotateY(-12deg) scale(.92); }
            to   { opacity:1; transform: rotateY(0) scale(1); }
        }
        .t-head {
            background: #111; color: #fff;
            padding: 24px 28px; position: relative; overflow: hidden;
            display: flex; justify-content: space-between; align-items: flex-start;
        }
        .t-head-bg {
            position:absolute; inset:0;
            background: url('{{ asset('images/cloud-shaped-heads-collage.jpg') }}') center/cover;
            opacity: .12; pointer-events: none;
        }
        .t-head-inner { position: relative; z-index: 2; }
        .t-event-tag  { font-size: 9px; letter-spacing: 3px; color: #b8962a; font-weight: 700; margin-bottom: 4px; }
        .t-event-name { font-size: 22px; font-weight: 800; }
        .t-badge { position: relative; z-index: 2; font-size: 9px; font-weight: 700; border: 1px solid rgba(255,255,255,.3); padding: 4px 8px; border-radius: 4px; letter-spacing: 1px; }

        .t-body { padding: 24px 28px; display: flex; justify-content: space-between; gap: 12px; }
        .t-detail { margin-bottom: 14px; }
        .t-detail:last-child { margin-bottom: 0; }
        .t-detail label { display: block; font-size: 9px; font-weight: 700; color: #9a9a9a; letter-spacing: 1.5px; margin-bottom: 3px; }
        .t-detail .val   { font-size: 14px; font-weight: 700; }
        .t-detail .val.accent { color: #008080; }
        .t-qr { text-align: center; flex-shrink: 0; }
        .t-qr img { width: 90px; height: 90px; display: block; margin-bottom: 6px; }
        .t-qr-label { font-size: 8px; font-weight: 700; color: #bbb; letter-spacing: 1px; }

        .t-foot {
            background: #f8fafc;
            border-top: 2px dashed #e2e8f0;
            padding: 18px 28px; position: relative;
        }
        .t-foot::before, .t-foot::after {
            content: ''; position: absolute; top: -10px;
            width: 20px; height: 20px;
            background: var(--ev-bg); border-radius: 50%;
        }
        .t-foot::before { left: -10px; }
        .t-foot::after  { right: -10px; }
        .t-foot-msg  { font-size: 12px; font-style: italic; color: #64748b; text-align: center; margin-bottom: 4px; }
        .t-foot-note { font-size: 10px; font-weight: 800; color: #E3242B; text-align: center; text-transform: uppercase; }

        /* Error */
        .err { color: var(--ev-red); font-size: 13px; margin-top: 10px; min-height: 1rem; text-align: center; }

        /* Payment selector */
        .pay-method-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 20px; }
        .pay-method {
            border: 2px solid rgba(255,255,255,.08);
            border-radius: 13px; padding: 14px 12px;
            cursor: pointer; transition: all .25s; text-align: center; position: relative;
        }
        .pay-method:hover { border-color: var(--ev-gold); }
        .pay-method.selected { border-color: var(--ev-gold); background: rgba(184,150,42,.08); }
        .pay-method input[type=radio] { position: absolute; opacity: 0; }
        .pay-method .pm-icon { font-size: 24px; margin-bottom: 6px; }
        .pay-method .pm-name { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; }
        .pay-method .pm-desc { font-size: 10px; color: rgba(255,255,255,.4); margin-top: 2px; }

        .free-banner {
            background: rgba(0,204,136,.1);
            border: 1px solid rgba(0,204,136,.3);
            border-radius: 13px; padding: 18px;
            text-align: center; margin-bottom: 20px;
        }
        .free-banner .fb-label { font-size: 10px; color: var(--ev-green); font-weight: 800; text-transform: uppercase; letter-spacing: .1em; }
        .free-banner .fb-big   { font-size: 2rem; font-weight: 800; margin: 6px 0 2px; }

        @media (max-width: 1024px) {
            .visual-panel { display: none; }
            .form-panel { width: 100%; border: none; padding: 36px 24px; }
        }
        @media print {
            body * { visibility: hidden; }
            .ticket, .ticket * { visibility: visible; }
            .ticket { position: absolute; left: 0; top: 0; width: 100%; }
        }
    </style>
</head>
<body>

<div class="wrapper">
    {{-- ── Visual panel ── --}}
    <div class="visual-panel">
        <div class="visual-inner">
            <div class="tag">Community Event</div>
            <h2>Connect with Tech Visionaries.</h2>
            <p>Secure your spot at the next Luxenet Tech Meet & Greet. Networking, Innovation, and Growth.</p>

            @php
                $priceUsd  = floatval($settings['event_ticket_price'] ?? 0);
                $priceUgx  = round($priceUsd * 4000);
                $priceKes  = round($priceUsd * 130);
            @endphp

            @if($priceUsd > 0)
            <div class="price-callout">
                <div class="usd-label"><i class="fas fa-tag mr-1"></i> Ticket Price</div>
                <div class="usd-amount">${{ number_format($priceUsd, 0) }} <span style="font-size:1.2rem;font-weight:400;opacity:.6;">USD</span></div>
                <div class="conversion">≈ UGX {{ number_format($priceUgx) }} &nbsp;|&nbsp; KES {{ number_format($priceKes) }}</div>
            </div>
            @else
            <div class="price-callout" style="background:rgba(0,204,136,.08);border-color:rgba(0,204,136,.3);">
                <div class="usd-label" style="color:var(--ev-green)"><i class="fas fa-gift mr-1"></i> Admission</div>
                <div class="usd-amount" style="font-size:2rem">FREE EVENT</div>
                <div class="conversion">No payment required — just register!</div>
            </div>
            @endif
        </div>
    </div>

    {{-- ── Form panel ── --}}
    <div class="form-panel">
        <div class="form-inner">

            <div class="brand">
                <a href="{{ url('/') }}">
                    <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet">
                </a>
            </div>

            {{-- Step progress bar --}}
            <div class="step-bar" id="stepBar">
                <div class="step-dot active" id="dot1">1</div>
                <div class="step-line"></div>
                <div class="step-dot" id="dot2">2</div>
                <div class="step-line"></div>
                <div class="step-dot" id="dot3">🎟</div>
            </div>

            {{-- ══════════════════ STEP 1 — Registration Form ══════════════════ --}}
            <div id="step-1" class="step active">
                <div class="section-head">
                    <h3>Your Details</h3>
                    <p>Fill in your info and we'll set up your ticket.</p>
                </div>

                <div class="igroup">
                    <label class="ilabel">Full Name</label>
                    <input id="reg-name" type="text" class="ifield" placeholder="John Doe" required>
                    <i class="fas fa-user"></i>
                </div>
                <div class="igroup">
                    <label class="ilabel">Email Address</label>
                    <input id="reg-email" type="email" class="ifield" placeholder="john@example.com" required>
                    <i class="fas fa-envelope"></i>
                </div>
                <div class="igroup">
                    <label class="ilabel">WhatsApp / Phone Number</label>
                    <input id="reg-phone" type="tel" class="ifield" placeholder="+254 700 000 000 or +256 700 000 000" required>
                    <i class="fas fa-phone-alt"></i>
                </div>
                <div class="igroup">
                    <label class="ilabel">Organization (Optional)</label>
                    <input id="reg-org" type="text" class="ifield" placeholder="Company or Institution">
                    <i class="fas fa-building"></i>
                </div>
                <div class="igroup">
                    <label class="ilabel">Why do you want to join?</label>
                    <textarea id="reg-motivation" class="ifield" style="height:90px" placeholder="Share your motivation..."></textarea>
                    <i class="fas fa-comment-alt" style="top:38px"></i>
                </div>

                <div class="err" id="err-1"></div>
                <button class="btn-primary" id="btn-next-1" onclick="goToPayment()">
                    <i class="fas fa-arrow-right mr-2"></i> Continue to Payment
                </button>
                <div style="margin-top:20px;text-align:center;font-size:13px;color:rgba(255,255,255,.4)">
                    Already registered? <a href="{{ url('Techmeet/index.php') }}" style="color:var(--ev-gold);font-weight:700">Get my ticket</a>
                </div>
                <div style="margin-top:10px;text-align:center;font-size:13px;color:rgba(255,255,255,.4)">
                    <a href="{{ route('meet-greet') }}" style="color:rgba(255,255,255,.4)">← Back to event page</a>
                </div>
            </div>

            {{-- ══════════════════ STEP 2 — Payment ══════════════════ --}}
            <div id="step-2" class="step">
                <div class="section-head">
                    <h3>Secure Payment</h3>
                    <p>One step away from your ticket.</p>
                </div>

                {{-- Price display --}}
                @if($priceUsd > 0)
                <div class="pay-badge" id="payBadge">
                    <div class="pb-label"><i class="fas fa-lock mr-1"></i> Ticket Fee</div>
                    <div class="pb-usd" id="pb-usd">${{ number_format($priceUsd, 0) }} <span style="font-size:1rem;font-weight:400;opacity:.6">USD</span></div>
                    <div class="pb-conv" id="pb-conv">Loading local amount…</div>
                    <div class="pb-note">Choose your payment method below.</div>
                </div>

                {{-- Payment method selection --}}
                <div class="pay-method-grid" id="methodGrid">
                    <label class="pay-method selected" id="method-iotech" for="pm-iotech">
                        <input type="radio" id="pm-iotech" name="pay_method" value="iotech" checked onchange="selectMethod('iotech')">
                        <div class="pm-icon">🇺🇬</div>
                        <div class="pm-name">M-Pesa / MTN</div>
                        <div class="pm-desc">Uganda (UGX)</div>
                    </label>
                    <label class="pay-method" id="method-paystack" for="pm-paystack">
                        <input type="radio" id="pm-paystack" name="pay_method" value="paystack" onchange="selectMethod('paystack')">
                        <div class="pm-icon">🌐</div>
                        <div class="pm-name">Card / M-Pesa</div>
                        <div class="pm-desc">Global (Paystack)</div>
                    </label>
                </div>

                {{-- IOtech phone input (UGX STK) --}}
                <div id="iotech-fields">
                    <div class="igroup">
                        <label class="ilabel">Uganda Mobile Money Number</label>
                        <input id="pay-phone" type="tel" class="ifield" placeholder="e.g. 0712 345 678">
                        <i class="fas fa-sim-card"></i>
                    </div>
                    <small style="color:rgba(255,255,255,.38);font-size:12px;display:block;margin-top:-12px;margin-bottom:16px;">
                        An M-Pesa/MTN prompt will be sent to this number to complete payment.
                    </small>
                </div>

                {{-- Paystack has no extra field — pops inline --}}
                <div id="paystack-fields" style="display:none">
                    <p style="font-size:13px;color:rgba(255,255,255,.5);margin-bottom:16px;">
                        A secure Paystack checkout will open. Pay via M-Pesa STK, card, or bank transfer.
                    </p>
                </div>

                @else
                {{-- Free event --}}
                <div class="free-banner">
                    <div class="fb-label"><i class="fas fa-gift mr-1"></i> Free Event</div>
                    <div class="fb-big">🎉 No Payment Needed</div>
                    <p style="font-size:13px;color:rgba(255,255,255,.5);margin-top:6px">Just click below to claim your ticket instantly.</p>
                </div>
                @endif

                <div class="err" id="err-2"></div>
                <button class="btn-primary" id="btn-pay" onclick="initiatePayment()">
                    @if($priceUsd > 0)
                        <i class="fas fa-credit-card mr-2"></i> Pay & Claim Ticket
                    @else
                        <i class="fas fa-ticket-alt mr-2"></i> Claim Free Ticket
                    @endif
                </button>
                <button class="btn-ghost" onclick="goStep(1)">← Go Back</button>
            </div>

            {{-- ══════════════════ STEP 3 — Polling (STK push only) ══════════════════ --}}
            <div id="step-3" class="step">
                <div class="pending-box">
                    <div class="spinner"></div>
                    <h3 style="font-size:20px;font-weight:800;margin-bottom:8px">Check your phone!</h3>
                    <p style="color:rgba(255,255,255,.5);font-size:14px;line-height:1.6">
                        A payment prompt has been sent to <strong id="poll-phone" style="color:#fff"></strong>.<br>
                        Enter your PIN to complete payment.
                    </p>
                    <div style="font-size:11px;color:rgba(255,255,255,.3);margin-top:10px;word-break:break-all">
                        Ref: <span id="poll-ref"></span>
                    </div>
                </div>
                <p id="poll-status" style="text-align:center;color:rgba(255,255,255,.4);font-size:13px;margin-bottom:14px">Waiting for confirmation…</p>
                <div class="err" id="err-3"></div>
                <button class="btn-ghost" onclick="cancelPoll()">✕ Cancel & try again</button>
            </div>

            {{-- ══════════════════ STEP 4 — Ticket ══════════════════ --}}
            <div id="step-4" class="step">
                <div class="section-head" style="text-align:center">
                    <div style="font-size:48px;margin-bottom:12px">🎉</div>
                    <h3>You're in!</h3>
                    <p>Your VIP ticket is ready. Present this at the entrance.</p>
                </div>

                <div class="ticket-wrap">
                    <div class="ticket" id="ticket-el">
                        <div class="t-head">
                            <div class="t-head-bg"></div>
                            <div class="t-head-inner">
                                <div class="t-event-tag">LUXENET PRESENTS</div>
                                <div class="t-event-name" id="t-event-name">{{ strtoupper($settings['event_title'] ?? 'TECHMEET') }}</div>
                            </div>
                            <div class="t-badge">VIP ADMIT ONE</div>
                        </div>
                        <div class="t-body">
                            <div>
                                <div class="t-detail">
                                    <label>GUEST NAME</label>
                                    <div class="val" id="t-name">—</div>
                                </div>
                                <div class="t-detail">
                                    <label>TICKET ID</label>
                                    <div class="val accent" id="t-id">#TM-0000</div>
                                </div>
                                <div class="t-detail">
                                    <label>DATE & TIME</label>
                                    <div class="val">{{ ($settings['event_date'] ?? 'TBA') }} | {{ ($settings['event_time'] ?? 'TBA') }}</div>
                                </div>
                                <div class="t-detail">
                                    <label>LOCATION</label>
                                    <div class="val">{{ $settings['event_location'] ?? 'TBA' }}</div>
                                </div>
                            </div>
                            <div class="t-qr">
                                <img id="t-qr" src="" alt="QR">
                                <div class="t-qr-label">SCAN AT DOOR</div>
                            </div>
                        </div>
                        <div class="t-foot">
                            <div class="t-foot-msg">"The future is built by those who lead with AI."</div>
                            <div class="t-foot-note">Arrival: {{ $settings['event_time'] ?? '2:00 PM' }}</div>
                        </div>
                    </div>
                </div>

                <button class="btn-primary" style="margin-top:24px" onclick="printTicket()">
                    <i class="fas fa-download mr-2"></i> Download / Print Ticket
                </button>
                <p style="text-align:center;margin-top:12px;font-size:12px;color:rgba(255,255,255,.35)">
                    Screenshot this ticket and show it at the entrance.
                </p>
            </div>

        </div>{{-- /form-inner --}}
    </div>{{-- /form-panel --}}
</div>{{-- /wrapper --}}

<script>
// ── Config (server-injected) ───────────────────────────────────────────────
const PRICE_USD  = {{ $priceUsd }};
const PRICE_UGX  = {{ $priceUgx }};
const PRICE_KES  = {{ $priceKes }};
const PAYSTACK_KEY = '{{ env('PAYSTACK_PUBLIC_KEY', '') }}';
const CSRF_TOKEN   = '{{ csrf_token() }}';

const state = {
    name: '', email: '', phone: '', org: '', motivation: '',
    payMethod: 'iotech',   // 'iotech' | 'paystack'
    payPhone: '',
    reference: '',
    pollTimer: null, pollCount: 0,
    MAX_POLLS: 50,
};

// ── Step navigation ───────────────────────────────────────────────────────
function goStep(n) {
    document.querySelectorAll('.step').forEach(s => s.classList.remove('active'));
    document.getElementById('step-' + n).classList.add('active');
    window.scrollTo({ top: 0, behavior: 'smooth' });

    // Update progress dots
    ['dot1','dot2','dot3'].forEach((id, i) => {
        const dot = document.getElementById(id);
        dot.classList.remove('active','done');
        if (i + 1 < n) dot.classList.add('done');
        else if (i + 1 === n) dot.classList.add('active');
    });
}

function err(step, msg) {
    document.getElementById('err-' + step).innerText = msg;
}

function normalizePhone(p) {
    p = p.replace(/[^0-9]/g, '');
    if (p.startsWith('254') && p.length === 12) p = '0' + p.substring(3);
    if (p.startsWith('256') && p.length === 12) p = '0' + p.substring(3);
    if (p.length === 9 && p[0] !== '0') p = '0' + p;
    return p;
}

// ── Step 1 → 2 ───────────────────────────────────────────────────────────
function goToPayment() {
    err(1, '');
    const name  = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const phone = document.getElementById('reg-phone').value.trim();

    if (!name)  { err(1, 'Please enter your full name.');  return; }
    if (!email || !/\S+@\S+\.\S+/.test(email)) { err(1, 'Please enter a valid email address.'); return; }
    if (!phone) { err(1, 'Please enter your phone number.'); return; }

    state.name       = name;
    state.email      = email;
    state.phone      = normalizePhone(phone);
    state.org        = document.getElementById('reg-org').value.trim();
    state.motivation = document.getElementById('reg-motivation').value.trim();

    // Pre-fill payment phone
    document.getElementById('pay-phone').value = document.getElementById('reg-phone').value.trim();

    // Update conversion text
    if (PRICE_USD > 0) {
        document.getElementById('pb-conv').innerText =
            '≈ UGX ' + PRICE_UGX.toLocaleString() + ' (IOtech)  |  KES ' + PRICE_KES.toLocaleString() + ' (Paystack)';
    }

    goStep(2);
}

// ── Payment method toggle ─────────────────────────────────────────────────
function selectMethod(method) {
    state.payMethod = method;
    document.getElementById('method-iotech').classList.toggle('selected', method === 'iotech');
    document.getElementById('method-paystack').classList.toggle('selected', method === 'paystack');
    document.getElementById('iotech-fields').style.display   = method === 'iotech'    ? 'block' : 'none';
    document.getElementById('paystack-fields').style.display = method === 'paystack'  ? 'block' : 'none';
}

// ── Step 2 — Initiate payment ─────────────────────────────────────────────
async function initiatePayment() {
    err(2, '');
    const btn = document.getElementById('btn-pay');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing…';

    try {
        // Free event
        if (PRICE_USD <= 0) {
            await claimFree();
            return;
        }

        if (state.payMethod === 'paystack') {
            await initiatePaystack();
        } else {
            await initiateIotech();
        }
    } catch(e) {
        err(2, 'Connection error. Please try again.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = PRICE_USD > 0
            ? '<i class="fas fa-credit-card mr-2"></i> Pay & Claim Ticket'
            : '<i class="fas fa-ticket-alt mr-2"></i> Claim Free Ticket';
    }
}

// Free claim
async function claimFree() {
    const fd = new FormData();
    fd.append('name',       state.name);
    fd.append('email',      state.email);
    fd.append('phone',      state.phone);
    fd.append('org',        state.org);
    fd.append('motivation', state.motivation);
    fd.append('_token',     CSRF_TOKEN);

    const res  = await fetch('{{ route('meet-greet.payment.initiate') }}', { method:'POST', body:fd });
    const data = await res.json();
    if (!data.success) { err(2, data.message); return; }
    showTicket(data.ticket_id, state.name);
}

// IOtech STK push
async function initiateIotech() {
    const rawPhone = document.getElementById('pay-phone').value.trim();
    if (!rawPhone) { err(2, 'Please enter your Uganda mobile money number.'); return; }
    state.payPhone = normalizePhone(rawPhone);

    const fd = new FormData();
    fd.append('name',        state.name);
    fd.append('email',       state.email);
    fd.append('phone',       state.phone);
    fd.append('org',         state.org);
    fd.append('motivation',  state.motivation);
    fd.append('pay_method',  'iotech');
    fd.append('pay_phone',   state.payPhone);
    fd.append('_token',      CSRF_TOKEN);

    const res  = await fetch('{{ route('meet-greet.payment.initiate') }}', { method:'POST', body:fd });
    const data = await res.json();

    if (!data.success) { err(2, data.message); return; }

    // Redirect to sandbox screen or live callback (ioTec Pay)
    const redirectUrl = data.authorization_url || data.checkout_url;
    if (redirectUrl) { window.location.href = redirectUrl; return; }

    state.reference = data.reference;
    document.getElementById('poll-phone').innerText = state.payPhone;
    document.getElementById('poll-ref').innerText   = data.reference;
    goStep(3);
    startPolling();
}

// Paystack inline
async function initiatePaystack() {
    if (!PAYSTACK_KEY) { err(2, 'Paystack is not configured. Please contact the administrator.'); return; }

    // First register the attendee on the server (pending)
    const fd = new FormData();
    fd.append('name',       state.name);
    fd.append('email',      state.email);
    fd.append('phone',      state.phone);
    fd.append('org',        state.org);
    fd.append('motivation', state.motivation);
    fd.append('pay_method', 'paystack');
    fd.append('_token',     CSRF_TOKEN);

    const res  = await fetch('{{ route('meet-greet.payment.initiate') }}', { method:'POST', body:fd });
    const data = await res.json();

    if (!data.success) { err(2, data.message); return; }

    state.reference = data.reference;

    const handler = PaystackPop.setup({
        key:       PAYSTACK_KEY,
        email:     state.email,
        amount:    Math.round(PRICE_KES * 100), // Paystack uses kobo/cents
        currency:  'KES',
        ref:       state.reference,
        metadata: {
            custom_fields: [
                { display_name: 'Name',  variable_name: 'name',  value: state.name },
                { display_name: 'Phone', variable_name: 'phone', value: state.phone },
            ]
        },
        callback: function(response) {
            verifyPaystack(response.reference);
        },
        onClose: function() {
            err(2, 'Payment window closed. You can try again.');
        }
    });
    handler.openIframe();
}

// Verify Paystack on our server
async function verifyPaystack(ref) {
    try {
        const res  = await fetch('{{ route('meet-greet.payment.verify') }}?reference=' + encodeURIComponent(ref) + '&_token=' + CSRF_TOKEN);
        const data = await res.json();
        if (data.success && data.status === 'confirmed') {
            showTicket(data.ticket_id, state.name);
        } else {
            err(2, data.message || 'Payment verification failed. Please contact support.');
        }
    } catch(e) {
        err(2, 'Verification error. Please contact support with ref: ' + ref);
    }
}

// ── Step 3 — Poll for IOtech payment ────────────────────────────────────
function startPolling() {
    state.pollCount = 0;
    clearInterval(state.pollTimer);
    state.pollTimer = setInterval(pollPayment, 3000);
}

async function pollPayment() {
    state.pollCount++;
    const statusEl = document.getElementById('poll-status');
    err(3, '');

    if (state.pollCount > state.MAX_POLLS) {
        clearInterval(state.pollTimer);
        err(3, 'Payment timed out. Please try again or contact support.');
        statusEl.innerText = '';
        return;
    }

    try {
        const res  = await fetch('{{ route('meet-greet.payment.check') }}?reference=' + encodeURIComponent(state.reference));
        const data = await res.json();

        if (data.status === 'confirmed') {
            clearInterval(state.pollTimer);
            showTicket(data.ticket_id, state.name);
        } else if (data.status === 'failed') {
            clearInterval(state.pollTimer);
            err(3, 'Payment failed or cancelled. Go back and try again.');
            statusEl.innerText = '';
        } else {
            const dots = '.'.repeat((state.pollCount % 3) + 1);
            statusEl.innerText = 'Waiting for payment confirmation' + dots;
        }
    } catch(e) { /* network blip — keep polling */ }
}

function cancelPoll() {
    clearInterval(state.pollTimer);
    err(3, '');
    goStep(2);
}

// ── Step 4 — Show ticket ────────────────────────────────────────────────
function showTicket(ticketId, name) {
    document.getElementById('t-name').innerText = name;
    document.getElementById('t-id').innerText   = ticketId;
    const qr = encodeURIComponent(ticketId + ' | ' + name);
    document.getElementById('t-qr').src = 'https://api.qrserver.com/v1/create-qr-code/?size=130x130&data=' + qr;
    goStep(4);

    // Mark downloaded
    try {
        const fd = new FormData();
        fd.append('phone',  state.phone);
        fd.append('_token', CSRF_TOKEN);
        fetch('{{ route('meet-greet.payment.downloaded') }}', { method:'POST', body:fd });
    } catch(e) {}
}

function printTicket() { window.print(); }

// ── Init ────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    // Auto-detect country from phone to pre-select method
    document.getElementById('reg-phone').addEventListener('blur', function() {
        const p = this.value.replace(/[^0-9]/g, '');
        if (p.startsWith('254') || p.startsWith('07') || p.startsWith('01')) {
            document.getElementById('pm-paystack').checked = true;
            selectMethod('paystack');
        } else if (p.startsWith('256') || p.startsWith('07')) {
            document.getElementById('pm-iotech').checked = true;
            selectMethod('iotech');
        }
    });
});
</script>
</body>
</html>
