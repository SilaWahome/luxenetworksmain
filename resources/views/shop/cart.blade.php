<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Your Cart | Luxenet Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background-color: #f4f6f9; color: #0f172a; font-family: 'Inter', sans-serif; }
        nav { background: #ffffff !important; border-bottom: 1px solid #e2e8f0 !important; }
        nav .nav-links a, nav .cart-badge-nav, nav .btn-login { color: #0f172a !important; }
        nav .logo img { background: #0f172a; padding: 4px 9px; border-radius: 8px; }
        .currency-selector { background: #f1f5f9 !important; border-color: #e2e8f0 !important; }
        .currency-selector span, .currency-selector select { color: #0f172a !important; }

        .cart-container { max-width: 1100px; margin: 0 auto; padding: 110px 5% 80px; }
        .cart-header { border-bottom: 1px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 32px; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; }
        .cart-title { font-size: 2.1rem; font-weight: 800; color: #0f172a; }

        /* ---- Promo Banner ---- */
        .promo-banner {
            background: #fffbeb;
            border: 1px solid #fcd34d;
            border-radius: 16px;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 28px;
        }
        .promo-icon { font-size: 1.6rem; }
        .promo-text strong { color: #b45309; font-size: 1.05rem; }
        .promo-text p { color: #78350f; font-size: 0.85rem; margin-top: 2px; }
        .promo-badge { margin-left: auto; background: #f28b00; color: #ffffff; font-weight: 800; font-size: 0.8rem; padding: 6px 14px; border-radius: 20px; white-space: nowrap; letter-spacing: 0.03em; text-transform: uppercase; }

        .cart-layout {
            display: grid;
            grid-template-columns: 1.6fr 1fr;
            gap: 32px;
            align-items: start;
        }
        @media(max-width: 800px) { .cart-layout { grid-template-columns: 1fr; } }

        .cart-item-list {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .cart-item {
            display: flex;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid #e2e8f0;
            gap: 18px;
            transition: background 0.2s;
        }
        .cart-item:hover { background: #f8fafc; }
        .cart-item:last-child { border-bottom: none; }
        .cart-item-img {
            width: 70px; height: 70px; flex-shrink: 0;
            object-fit: cover; border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: flex; align-items: center; justify-content: center; overflow: hidden;
        }
        .cart-item-info { flex-grow: 1; }
        .cart-item-name { font-weight: 700; font-size: 1rem; margin-bottom: 4px; color: #0f172a; }
        .cart-item-price { color: #b8962a; font-weight: 700; font-size: 0.95rem; }
        .cart-item-quantity { color: #64748b; font-size: 0.82rem; margin-top: 3px; }
        .cart-item-quantity span { color: #0f172a !important; }
        .btn-remove-item { background: none; border: none; color: #ef4444; cursor: pointer; font-size: 1rem; transition: opacity 0.2s; padding: 8px; }
        .btn-remove-item:hover { opacity: 0.7; }

        /* ---- Summary Card ---- */
        .summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 28px;
            position: sticky;
            top: 90px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, 0.06);
        }
        .summary-title { font-size: 1.15rem; font-weight: 800; color: #0f172a; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 13px; font-size: 0.9rem; color: #475569; }
        .summary-row.highlight { color: #0f172a; font-weight: 600; }
        .summary-total-row {
            display: flex; justify-content: space-between;
            margin-top: 20px; border-top: 1px solid #e2e8f0;
            padding-top: 18px; font-weight: 800; font-size: 1.2rem; color: #0f172a;
        }
        .discount-row { color: #059669 !important; }
        .discount-val { color: #059669; font-weight: 700; }

        /* ---- Delivery Selector ---- */
        .delivery-section { margin: 20px 0 18px; }
        .delivery-label { font-size: 0.85rem; color: #9ca3af; margin-bottom: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.07em; }
        .delivery-options { display: flex; flex-direction: column; gap: 10px; }
        .delivery-option {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.25s ease;
            background: #f8fafc;
        }
        .delivery-option:hover { border-color: #d4af37; background: #fffbeb; }
        .delivery-option.selected { border-color: #b8962a; background: #fffbeb; }
        .delivery-option input[type="radio"] { accent-color: #b8962a; margin-top: 2px; flex-shrink: 0; }
        .delivery-option-label { font-size: 0.9rem; font-weight: 700; color: #0f172a; }
        .delivery-option-sub { font-size: 0.78rem; color: #64748b; margin-top: 3px; line-height: 1.4; }
        .delivery-option-price { margin-left: auto; font-weight: 800; font-size: 0.95rem; color: #b8962a; white-space: nowrap; padding-left: 10px; }
        .summary-card input[type="text"],
        .summary-card input[type="email"],
        .summary-card input[type="tel"] {
            background: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            color: #0f172a !important;
        }
        .summary-card label { color: #334155 !important; }
        .wa-divider { font-size: 0.75rem; color: #64748b; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.08em; }
        .wa-note { font-size: 0.75rem; color: #64748b; margin-top: 10px; line-height: 1.5; }
        .courier-note {
            font-size: 0.78rem; color: rgba(255,180,0,0.85);
            background: rgba(255,180,0,0.06); border: 1px solid rgba(255,180,0,0.15);
            border-radius: 10px; padding: 10px 13px; margin-top: 8px; display: none;
            line-height: 1.5;
        }
        .courier-note.visible { display: block; }

        /* ---- Checkout Btn ---- */
        .btn-checkout {
            background: linear-gradient(135deg, #b8962a, #d4af37);
            color: #060d14; font-weight: 800; font-size: 1rem;
            width: 100%; padding: 15px; border-radius: 14px; border: none;
            cursor: pointer; transition: all 0.3s ease;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            margin-top: 22px; letter-spacing: 0.01em;
        }
        .btn-checkout:hover { opacity: 0.95; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(184,150,42,0.35); }
        .btn-checkout:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

        /* ---- WhatsApp Quick Order ---- */
        .whatsapp-panel {
            margin-top: 16px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 16px;
            padding: 18px 20px;
            text-align: center;
        }
        .btn-whatsapp {
            display: flex; align-items: center; justify-content: center; gap: 10px;
            background: #25d366; color: white; font-weight: 700; font-size: 0.9rem;
            padding: 12px 20px; border-radius: 12px; text-decoration: none;
            transition: all 0.3s; width: 100%;
        }
        .btn-whatsapp:hover { background: #1ebe5d; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(37,211,102,0.3); }
    </style>
</head>
<body>

    <nav>
        <a href="{{ url('/') }}" class="logo">
            <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet" style="height: 36px;">
        </a>
        <div class="nav-links hide-tablet">
            <a href="{{ url('/') }}">Home</a>
            <a href="{{ route('blogs.index') }}">Blog</a>
            <a href="{{ route('shop.catalog') }}" style="color: var(--primary);">Shop</a>
        </div>
        <div class="flex items-center gap-6">
            <!-- Currency Selector -->
            <div class="currency-selector" style="display: flex; align-items: center; gap: 5px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 10px;">
                <span style="font-size: 10px; font-weight: 700; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 0.05em;">Currency:</span>
                <select onchange="location = this.value;" style="background: none; border: none; color: white; font-weight: 700; font-size: 11px; cursor: pointer; outline: none; padding-right: 5px;">
                    <option value="{{ route('shop.currency', 'USD') }}" {{ $currency == 'USD' ? 'selected' : '' }} style="background: #060d14; color: white;">USD ($)</option>
                    <option value="{{ route('shop.currency', 'KES') }}" {{ $currency == 'KES' ? 'selected' : '' }} style="background: #060d14; color: white;">KES (KSh)</option>
                    <option value="{{ route('shop.currency', 'UGX') }}" {{ $currency == 'UGX' ? 'selected' : '' }} style="background: #060d14; color: white;">UGX (USh)</option>
                </select>
            </div>

            <a href="{{ route('shop.cart') }}" class="cart-badge-nav text-white text-lg mr-4" style="color: var(--primary);">
                <i class="fas fa-shopping-cart"></i>
                @php $cartCount = count(session()->get('cart', [])); @endphp
                @if($cartCount > 0)
                    <span class="cart-count">{{ $cartCount }}</span>
                @endif
            </a>
            <a href="{{ route('login') }}" class="btn-login"><i class="fas fa-user mr-2"></i> Partner Portal</a>
        </div>
    </nav>

    <main class="cart-container">

        @if(session('error'))
            <div style="background: rgba(239,68,68,0.1); border: 1px solid rgba(239,68,68,0.2); color: #f87171; padding: 15px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; text-align: center;">
                {{ session('error') }}
            </div>
        @endif

        <div class="cart-header">
            <h1 class="cart-title">Your Basket</h1>
            <a href="{{ route('shop.catalog') }}" style="font-size: 0.9rem; color: var(--primary); display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-arrow-left" style="font-size: 0.8rem;"></i> Continue Shopping
            </a>
        </div>

        @if(!empty($cart))

            {{-- Promo Banner --}}
            <div class="promo-banner">
                <div class="promo-icon">🎉</div>
                <div class="promo-text">
                    @if($currency === 'UGX')
                        <strong>Online Order Discount — Save UGX 10,000!</strong>
                    @elseif($currency === 'KES')
                        <strong>Online Order Discount — Save KES 400!</strong>
                    @else
                        <strong>Online Order Discount — Save $3.00!</strong>
                    @endif
                    <p>A special discount is automatically applied when you check out on our website.</p>
                </div>
                <div class="promo-badge">
                    @if($currency === 'UGX')
                        - UGX 10,000
                    @elseif($currency === 'KES')
                        - KES 400.00
                    @else
                        - $3.00
                    @endif
                </div>
            </div>

            <div class="cart-layout">
                {{-- Cart Items --}}
                <div class="cart-item-list">
                    @foreach($cart as $id => $item)
                        @php
                            // item['price'] is stored in USD; 1 USD = 130 KES, 1 USD = 4000 UGX
                            $itemPriceUsd = (float) $item['price'];
                            $itemPriceConverted = match ($currency) {
                                'UGX' => round($itemPriceUsd * 4000),
                                'KES' => round($itemPriceUsd * 130, 2),
                                default => round($itemPriceUsd, 2),
                            };
                        @endphp
                        <div class="cart-item">
                            <div class="cart-item-img">
                                @if($item['image'])
                                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">
                                @else
                                    <i class="fas fa-network-wired" style="font-size:1.5rem; color: rgba(255,255,255,0.15);"></i>
                                @endif
                            </div>
                            <div class="cart-item-info">
                                <h3 class="cart-item-name">{{ $item['name'] }}</h3>
                                <div class="cart-item-price">
                                    @if($currency === 'UGX')
                                        UGX {{ number_format($itemPriceConverted, 0) }}
                                    @elseif($currency === 'KES')
                                        KES {{ number_format($itemPriceConverted, 2) }}
                                    @else
                                        ${{ number_format($itemPriceConverted, 2) }}
                                    @endif
                                    @if($currency !== 'USD')
                                        <span style="font-size:0.75rem;color:#9ca3af;font-weight:500;">(${{ number_format($itemPriceUsd, 2) }} USD)</span>
                                    @endif
                                </div>
                                <div class="cart-item-quantity">Qty: <span style="color:white; font-weight:700;">{{ $item['quantity'] }}</span></div>
                            </div>
                            <div>
                                <form action="{{ route('shop.cart.remove', $id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-remove-item" title="Remove">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Order Summary --}}
                <div class="summary-card">
                    <h2 class="summary-title"><i class="fas fa-receipt" style="color:var(--primary); margin-right:8px;"></i>Order Summary</h2>

                    <div class="summary-row">
                        <span>Items Subtotal</span>
                        <span>
                            @if($currency === 'UGX')
                                UGX {{ number_format($total, 0) }}
                            @elseif($currency === 'KES')
                                KES {{ number_format($total, 2) }}
                            @else
                                ${{ number_format($total, 2) }}
                            @endif
                        </span>
                    </div>
                    <div class="summary-row discount-row">
                        <span>🎉 Online Discount</span>
                        <span class="discount-val">
                            @if($currency === 'UGX')
                                - UGX 10,000
                            @elseif($currency === 'KES')
                                - KES 400.00
                            @else
                                - $3.00
                            @endif
                        </span>
                    </div>

                    {{-- Delivery Zone Selector --}}
                    <div class="delivery-section">
                        <div class="delivery-label"><i class="fas fa-truck" style="margin-right:6px;"></i>Delivery Zone</div>
                        <div class="delivery-options">

                            <label class="delivery-option selected" id="opt-kampala" onclick="selectDelivery('kampala', this)">
                                <input type="radio" name="delivery_zone" value="kampala" checked>
                                <div style="flex:1">
                                    <div class="delivery-option-label">
                                        @if($currency === 'UGX')
                                            Within Kampala
                                        @else
                                            Within Nairobi
                                        @endif
                                    </div>
                                    <div class="delivery-option-sub">
                                        @if($currency === 'UGX')
                                            Standard delivery within Kampala city and suburbs.
                                        @else
                                            Standard delivery within Nairobi city and suburbs.
                                        @endif
                                    </div>
                                </div>
                                <div class="delivery-option-price">
                                    @if($currency === 'UGX')
                                        UGX 10,000
                                    @elseif($currency === 'KES')
                                        KES 400.00
                                    @else
                                        $3.00
                                    @endif
                                </div>
                            </label>

                            <label class="delivery-option" id="opt-outside" onclick="selectDelivery('outside', this)">
                                <input type="radio" name="delivery_zone" value="outside">
                                <div style="flex:1">
                                    <div class="delivery-option-label">
                                        @if($currency === 'UGX')
                                            Outside Kampala
                                        @else
                                            Outside Nairobi
                                        @endif
                                    </div>
                                    <div class="delivery-option-sub">
                                        @if($currency === 'UGX')
                                            Upcountry delivery — courier/bus charges apply.
                                        @else
                                            Upcountry delivery via local courier services.
                                        @endif
                                    </div>
                                </div>
                                <div class="delivery-option-price" style="color:#f59e0b;">Courier</div>
                            </label>

                        </div>

                        <div class="courier-note" id="courier-note">
                            <i class="fas fa-info-circle" style="color:#f59e0b; margin-right:6px;"></i>
                            <strong style="color:#f59e0b;">Bus/Courier charges apply.</strong>
                            Your order will be dispatched via a trusted courier or bus service to your nearest town. Our team will contact you to arrange delivery details.
                            <br><br>
                            @if($currency === 'UGX')
                                📲 WhatsApp us at <strong style="color:white;">+256 763 206 676</strong> to confirm your upcountry location and get a delivery quote.
                            @else
                                📲 WhatsApp us at <strong style="color:white;">+254 700 000 000</strong> to confirm your upcountry location and get a delivery quote.
                            @endif
                        </div>
                    </div>

                    <div class="summary-row highlight" id="delivery-fee-row">
                        <span>Delivery Fee</span>
                        <span id="delivery-fee-display">
                            @if($currency === 'UGX')
                                UGX 10,000
                            @elseif($currency === 'KES')
                                KES 400.00
                            @else
                                $3.00
                            @endif
                        </span>
                    </div>

                    <div class="summary-total-row">
                        <span>Grand Total</span>
                        <span style="color: var(--primary);" id="grand-total">
                            @if($currency === 'UGX')
                                UGX {{ number_format($total - 10000 + 10000, 0) }}
                            @elseif($currency === 'KES')
                                KES {{ number_format($total - 400 + 400, 2) }}
                            @else
                                ${{ number_format($total - 3 + 3, 2) }}
                            @endif
                        </span>
                    </div>

                    {{-- Payment Gateway Selection --}}
                    <div style="margin-bottom: 22px; padding-bottom: 18px; border-bottom: 1px solid rgba(255,255,255,0.06);">
                        <div style="font-size: 11px; font-weight: 700; color: rgba(255,255,255,0.5); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 10px;">
                            <i class="fas fa-credit-card" style="margin-right: 5px; color: #b8962a;"></i> Select Payment Gateway
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <label class="delivery-option {{ $currency !== 'UGX' ? 'selected' : '' }}" id="pay-opt-paystack" onclick="selectPaymentGateway('paystack')" style="margin:0;">
                                <input type="radio" name="gateway_radio" value="paystack" {{ $currency !== 'UGX' ? 'checked' : '' }}>
                                <div style="flex:1">
                                    <div class="delivery-option-label" style="display:flex; align-items:center; gap:6px;">
                                        <span>💳</span> Paystack
                                    </div>
                                    <div class="delivery-option-sub">
                                        M-Pesa, Card, Bank (KES)
                                    </div>
                                </div>
                            </label>

                            <label class="delivery-option {{ $currency === 'UGX' ? 'selected' : '' }}" id="pay-opt-iotech" onclick="selectPaymentGateway('iotech')" style="margin:0;">
                                <input type="radio" name="gateway_radio" value="iotech" {{ $currency === 'UGX' ? 'checked' : '' }}>
                                <div style="flex:1">
                                    <div class="delivery-option-label" style="display:flex; align-items:center; gap:6px;">
                                        <span>📱</span> ioTec MoMo
                                    </div>
                                    <div class="delivery-option-sub">
                                        MTN / Airtel UGX
                                    </div>
                                </div>
                            </label>
                        </div>
                        @if($currency === 'UGX')
                        <div style="font-size: 11px; color: rgba(212,175,55,0.85); margin-top: 10px; text-align: center; background: rgba(184,150,42,0.08); padding: 6px 10px; border-radius: 8px;">
                            <i class="fas fa-calculator" style="margin-right: 4px;"></i> Rate: 1 KES = 30 UGX
                        </div>
                        @endif
                    </div>

                    <form action="{{ route('shop.checkout') }}" method="POST" id="checkout-form">
                        @csrf
                        <input type="hidden" name="delivery_zone" id="delivery-zone-input" value="kampala">
                        <input type="hidden" name="delivery_fee" id="delivery-fee-input" value="{{ $currency === 'UGX' ? 10000 : 400 }}">
                        <input type="hidden" name="gateway" id="gateway-input" value="{{ $currency === 'UGX' ? 'iotech' : 'paystack' }}">

                        {{-- Contact Details --}}
                        <div style="margin-bottom: 14px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <div>
                                <label style="display:block; font-size:11px; font-weight:600; color:#9ca3af; margin-bottom:5px;">Your Name</label>
                                <input type="text" name="name" placeholder="Full name" value="{{ auth()->check() ? auth()->user()->name : old('name') }}"
                                    style="width:100%; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:9px 12px; color:white; font-size:13px; outline:none;">
                            </div>
                            <div>
                                <label style="display:block; font-size:11px; font-weight:600; color:#9ca3af; margin-bottom:5px;">Email (For receipt)</label>
                                <input type="email" name="email" placeholder="name@example.com" value="{{ auth()->check() ? auth()->user()->email : old('email') }}"
                                    style="width:100%; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:10px; padding:9px 12px; color:white; font-size:13px; outline:none;">
                            </div>
                        </div>

                        {{-- ioTec MoMo Uganda Phone Input --}}
                        <div id="iotech-phone-group" style="margin-bottom: 16px; display: {{ $currency === 'UGX' ? 'block' : 'none' }};">
                            <label for="momo-phone-input" style="display:block; font-size:12px; font-weight:700; color:#d4af37; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:6px;">
                                <i class="fas fa-mobile-alt" style="margin-right:4px;"></i> MTN / Airtel MoMo Phone <span style="color:#ef4444;">*</span>
                            </label>
                            <div style="position: relative;">
                                <input type="tel" name="phone" id="momo-phone-input" placeholder="e.g. 0772 123456 or 0701 234567" 
                                    value="{{ auth()->check() ? auth()->user()->phone : old('phone') }}"
                                    style="width:100%; background:rgba(255,255,255,0.04); border:1.5px solid rgba(184,150,42,0.45); border-radius:12px; padding:11px 14px 11px 42px; color:white; font-size:14px; font-weight:600; outline:none; transition:border-color 0.2s;"
                                    onfocus="this.style.borderColor='#d4af37'" onblur="this.style.borderColor='rgba(184,150,42,0.45)'">
                                <span style="position:absolute; left:14px; top:50%; transform:translateY(-50%); font-size:15px;">🇺🇬</span>
                            </div>
                            <div style="font-size:11px; color:#9ca3af; margin-top:5px; line-height:1.4;">
                                <i class="fas fa-info-circle" style="color:#d4af37; margin-right:3px;"></i> An instant PIN prompt will be sent to this phone to complete your payment.
                            </div>
                        </div>

                        {{-- Gateway Banners --}}
                        <div id="banner-paystack" style="display: {{ $currency !== 'UGX' ? 'block' : 'none' }}; background: rgba(30,90,227,0.08); border: 1px solid rgba(30,90,227,0.25); border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; font-size: 13px;">
                            <div style="display:flex; align-items:center; gap:8px; color: #60a5fa; font-weight:700; margin-bottom:4px;">
                                🌐 Pay via Paystack (KES)
                            </div>
                            <div style="color: rgba(255,255,255,0.65); font-size: 12px; line-height: 1.4;">
                                You will be routed to Paystack to complete payment securely via M-Pesa, Card, or Bank transfer.
                            </div>
                        </div>

                        <div id="banner-iotech" style="display: {{ $currency === 'UGX' ? 'block' : 'none' }}; background: rgba(184,150,42,0.08); border: 1px solid rgba(184,150,42,0.3); border-radius: 12px; padding: 14px 16px; margin-bottom: 16px; font-size: 13px;">
                            <div style="display:flex; align-items:center; gap:8px; color: #d4af37; font-weight:700; margin-bottom:4px;">
                                🇺🇬 Pay via ioTec MoMo (UGX)
                            </div>
                            <div style="color: rgba(255,255,255,0.65); font-size: 12px; line-height: 1.4;">
                                A prompt will be dispatched to your MTN / Airtel line for instant authorization.
                            </div>
                        </div>

                        <button type="submit" class="btn-checkout" id="checkout-btn">
                            <i class="fas fa-lock"></i>
                            {{ $currency === 'UGX' ? 'Pay via ioTec MoMo (UGX)' : 'Pay with Paystack (KES)' }}
                        </button>
                    </form>

                    {{-- WhatsApp Quick Order --}}
                    <div class="whatsapp-panel">
                        <div class="wa-divider">⚡ OR Quick Order via</div>
                        @php
                            $waItems = collect(session()->get('cart', []))->map(fn($i) => "{$i['quantity']}x {$i['name']}")->join(', ');
                            $waMsg = urlencode("Hi Luxenet! I'd like to order: {$waItems}. Please assist with delivery.");
                        @endphp
                        <a href="https://wa.me/256763206676?text={{ $waMsg }}" target="_blank" class="btn-whatsapp">
                            <i class="fab fa-whatsapp" style="font-size:1.3rem;"></i> Order on WhatsApp
                        </a>
                        <p class="wa-note">
                            <i class="fas fa-phone" style="color:#25d366; margin-right:4px;"></i>
                            <strong style="color:white;">+256 763 206 676</strong><br>
                            Send us your order via WhatsApp for quick assistance &amp; instant response.
                        </p>
                    </div>
                </div>
            </div>

        @else
            <div style="text-align: center; padding: 80px 20px; background: rgba(255,255,255,0.01); border: 1px dashed rgba(255,255,255,0.08); border-radius: 24px;">
                <i class="fas fa-shopping-basket" style="font-size:3.5rem; color: rgba(255,255,255,0.08); display:block; margin-bottom:20px;"></i>
                <h3 style="font-size:1.5rem; font-weight:700;">Your basket is empty</h3>
                <p style="color:#6b7280; margin-top:8px; max-width:400px; margin-inline:auto;">Looks like you haven't added anything yet. Head back to the store to explore our catalog.</p>
                <a href="{{ route('shop.catalog') }}" class="btn-login inline-flex items-center gap-2 mt-6">
                    <i class="fas fa-arrow-left"></i> Return to Shop
                </a>

                {{-- WhatsApp Quick Order for empty cart too --}}
                <div style="margin-top: 40px; max-width: 380px; margin-inline: auto;">
                    <div class="whatsapp-panel">
                        <div class="wa-divider">⚡ Know what you need? Order directly</div>
                        <a href="https://wa.me/256763206676?text={{ urlencode('Hi Luxenet! I\'d like to make an order. Please assist.') }}" target="_blank" class="btn-whatsapp">
                            <i class="fab fa-whatsapp" style="font-size:1.3rem;"></i> Chat with Us on WhatsApp
                        </a>
                        <p class="wa-note">
                            <strong style="color:white;">+256 763 206 676</strong><br>
                            Tell us what item you need — we'll respond instantly!
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </main>

    <footer class="py-12 border-t border-white/5 mt-20 text-center">
        <p style="color:#374151; font-size:0.875rem;">© {{ date('Y') }} Luxenet. All rights reserved.</p>
    </footer>

    <script>
        const itemsTotal = {{ $total }};
        const discount   = {{ $currency === 'KES' ? 400 : ($currency === 'UGX' ? 10000 : 3) }};
        const localDeliveryFee = {{ $currency === 'KES' ? 400 : ($currency === 'UGX' ? 10000 : 3) }};
        const currency   = '{{ $currency }}';
        let activeGateway = '{{ $currency === 'UGX' ? 'iotech' : 'paystack' }}';

        function selectPaymentGateway(gw) {
            activeGateway = gw;
            document.getElementById('gateway-input').value = gw;

            // Highlight chosen card
            const paystackCard = document.getElementById('pay-opt-paystack');
            const iotechCard = document.getElementById('pay-opt-iotech');
            if (paystackCard) {
                paystackCard.classList.toggle('selected', gw === 'paystack');
                paystackCard.querySelector('input').checked = (gw === 'paystack');
            }
            if (iotechCard) {
                iotechCard.classList.toggle('selected', gw === 'iotech');
                iotechCard.querySelector('input').checked = (gw === 'iotech');
            }

            // Show appropriate banner
            const paystackBanner = document.getElementById('banner-paystack');
            const iotechBanner = document.getElementById('banner-iotech');
            const iotechPhoneGroup = document.getElementById('iotech-phone-group');
            if (paystackBanner) paystackBanner.style.display = (gw === 'paystack') ? 'block' : 'none';
            if (iotechBanner) iotechBanner.style.display = (gw === 'iotech') ? 'block' : 'none';
            if (iotechPhoneGroup) iotechPhoneGroup.style.display = (gw === 'iotech') ? 'block' : 'none';

            updateCheckoutButtonText();
        }

        // Form submit validation
        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            if (activeGateway === 'iotech') {
                const phoneInput = document.getElementById('momo-phone-input');
                if (phoneInput && !phoneInput.value.trim()) {
                    e.preventDefault();
                    phoneInput.focus();
                    phoneInput.style.borderColor = '#ef4444';
                    alert('Please enter your MTN or Airtel Uganda phone number for Mobile Money payment.');
                    return false;
                }
            }
            const btn = document.getElementById('checkout-btn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Processing Checkout...';
        });

        function updateCheckoutButtonText() {
            const checkoutBtn = document.getElementById('checkout-btn');
            if (!checkoutBtn) return;
            const deliveryZone = document.getElementById('delivery-zone-input').value;
            const suffix = (deliveryZone === 'outside') ? ' (Courier Billed Separately)' : '';
            if (activeGateway === 'paystack') {
                checkoutBtn.innerHTML = '<i class="fas fa-lock"></i> Pay with Paystack (KES)' + suffix;
            } else {
                checkoutBtn.innerHTML = '<i class="fas fa-lock"></i> Pay via ioTec MoMo (UGX)' + suffix;
            }
        }

        function selectDelivery(zone, el) {
            // Update selected styling
            document.querySelectorAll('.delivery-option').forEach(o => {
                if (o.id && (o.id.startsWith('opt-'))) {
                    o.classList.remove('selected');
                }
            });
            el.classList.add('selected');

            const feeDisplay = document.getElementById('delivery-fee-display');
            const grandTotal = document.getElementById('grand-total');
            const deliveryInput = document.getElementById('delivery-zone-input');
            const feeInput = document.getElementById('delivery-fee-input');
            const courierNote = document.getElementById('courier-note');
            const feeRow = document.getElementById('delivery-fee-row');

            deliveryInput.value = zone;

            if (zone === 'kampala') {
                feeInput.value = localDeliveryFee;
                feeDisplay.textContent = formatCurrency(localDeliveryFee);
                feeRow.style.color = '';
                grandTotal.textContent = formatCurrency(itemsTotal - discount + localDeliveryFee);
                courierNote.classList.remove('visible');
            } else {
                // Outside Kampala/Nairobi — courier charges not fixed
                feeInput.value = 0;
                feeDisplay.innerHTML = '<span style="color:#f59e0b;">Courier charges apply</span>';
                feeRow.style.color = '#f59e0b';
                grandTotal.textContent = formatCurrency(itemsTotal - discount) + ' + courier';
                courierNote.classList.add('visible');
            }
            updateCheckoutButtonText();
        }

        function formatCurrency(amount) {
            if (currency === 'KES') {
                return 'KES ' + amount.toLocaleString('en-KE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            } else if (currency === 'UGX') {
                return 'UGX ' + amount.toLocaleString('en-UG', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
            } else {
                return '$' + amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }

        // Init grand total display
        document.getElementById('grand-total').textContent = formatCurrency(itemsTotal - discount + localDeliveryFee);
        document.getElementById('delivery-fee-display').textContent = formatCurrency(localDeliveryFee);
        updateCheckoutButtonText();
    </script>

</body>
</html>
