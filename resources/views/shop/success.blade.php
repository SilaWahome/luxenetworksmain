<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Order Confirmation | Luxenet Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background-color: #060d14; color: white; font-family: 'Inter', sans-serif; }
        .success-container { max-width: 700px; margin: 0 auto; padding: 120px 5% 80px; }
        
        .success-card {
            background: rgba(255, 255, 255, 0.02);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(184, 150, 42, 0.05);
        }

        .icon-wrapper {
            width: 80px;
            height: 80px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        
        .icon-success {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .icon-pending {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.2);
        }

        .order-title { font-size: 2.25rem; font-weight: 800; margin-bottom: 8px; }
        .order-subtitle { color: #9ca3af; font-size: 1rem; margin-bottom: 30px; }

        .details-grid {
            background: rgba(255, 255, 255, 0.01);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 20px;
            text-align: left;
            margin-bottom: 30px;
        }

        .details-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.9rem;
        }
        .details-row:last-child { border-bottom: none; }
        .details-label { color: #9ca3af; }
        .details-value { font-weight: 700; }

        /* Bank Instructions Panel */
        .bank-panel {
            background: rgba(184, 150, 42, 0.04);
            border: 1px solid rgba(184, 150, 42, 0.2);
            border-radius: 16px;
            padding: 24px;
            text-align: left;
            margin-bottom: 30px;
        }
        .bank-title {
            color: #d4af37;
            font-weight: 800;
            font-size: 1.1rem;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .bank-instruction-text {
            font-size: 0.85rem;
            color: #d1d5db;
            line-height: 1.5;
            margin-bottom: 16px;
        }
        .bank-field {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed rgba(255, 255, 255, 0.1);
            font-size: 0.875rem;
        }
        .bank-field:last-child { border-bottom: none; }
        .bank-label { color: #9ca3af; }
        .bank-value { color: white; font-weight: 700; }

        .btn-home {
            background: linear-gradient(135deg, #b8962a, #d4af37);
            color: #060d14;
            font-weight: 800;
            font-size: 0.95rem;
            padding: 14px 28px;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-home:hover {
            opacity: 0.95;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(184, 150, 42, 0.3);
        }
    </style>
</head>
<body>

    <nav>
        <a href="{{ url('/') }}" class="logo">
            <img src="{{ asset('images/logo-light.png') }}" alt="Luxenet" style="height: 36px;">
        </a>
    </nav>

    <main class="success-container">
        <div class="success-card">
            @if($order->status === 'paid')
                <div class="icon-wrapper icon-success">
                    <i class="fas fa-check text-3xl"></i>
                </div>
                <h1 class="order-title">Payment Successful!</h1>
                <p class="order-subtitle">Thank you for your purchase. Your order has been confirmed.</p>
            @else
                <div class="icon-wrapper icon-pending">
                    <i class="fas fa-clock text-3xl"></i>
                </div>
                <h1 class="order-title">Order Successful</h1>
                <p class="order-subtitle">Your order is pending payment verification.</p>
            @endif

            <div class="details-grid">
                <div class="details-row">
                    <span class="details-label">Order Reference</span>
                    <span class="details-value">#{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Status</span>
                    <span class="details-value" style="color: {{ $order->status === 'paid' ? '#10b981' : '#f59e0b' }}; text-transform: uppercase;">{{ $order->status }}</span>
                </div>
                <div class="details-row">
                    <span class="details-label">Amount Billed</span>
                    <span class="details-value" style="color: #b8962a;">
                        @if($order->currency === 'KES')
                            KES {{ number_format($order->total_amount, 2) }}
                        @elseif($order->currency === 'UGX')
                            UGX {{ number_format($order->total_amount, 0) }}
                        @else
                            USD {{ number_format($order->total_amount, 2) }}
                        @endif
                    </span>
                </div>
                <div class="details-row">
                    <span class="details-label">Date &amp; Time</span>
                    <span class="details-value">{{ $order->created_at->format('M d, Y H:i') }}</span>
                </div>
            </div>

            <div class="mt-4">
                <a href="{{ route('shop.catalog') }}" class="btn-home">
                    <i class="fas fa-shopping-bag"></i> Continue Shopping
                </a>
            </div>
        </div>
    </main>

    <footer class="py-12 border-t border-white/5 mt-20 text-center">
        <p class="text-gray-600 text-sm">© {{ date('Y') }} Luxenet. All rights reserved.</p>
    </footer>

</body>
</html>
