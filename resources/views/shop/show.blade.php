<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $product->name }} | LuxeNetworks Shop</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .product-container {
            max-width: 1120px;
            margin: 32px auto 64px;
            padding: 0 20px;
            width: 100%;
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: var(--lx-muted);
            text-decoration: none;
            margin-bottom: 22px;
        }
        .back-link:hover { color: var(--lx-ink); }
        .product-card-wrap {
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 18px;
            padding: 32px;
            box-shadow: var(--lx-shadow);
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            gap: 40px;
            align-items: start;
        }
        @media (max-width: 820px) {
            .product-card-wrap { grid-template-columns: 1fr; gap: 24px; padding: 20px; }
        }
        .product-gallery {
            background: var(--lx-bg);
            border: 1px solid var(--lx-border);
            border-radius: 14px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            aspect-ratio: 1 / 1;
        }
        .product-gallery img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .meta-subtitle {
            color: var(--lx-accent);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            margin-bottom: 8px;
        }
        .product-title {
            font-size: clamp(1.6rem, 3vw, 2.2rem);
            font-weight: 800;
            line-height: 1.2;
            margin: 0 0 12px;
            color: var(--lx-ink);
        }
        .product-price {
            font-size: 28px;
            font-weight: 800;
            color: var(--lx-ink);
            margin-bottom: 4px;
        }
        .product-description {
            color: var(--lx-muted);
            font-size: 15px;
            line-height: 1.7;
            margin: 18px 0 24px;
            padding: 18px 0;
            border-top: 1px solid var(--lx-border);
            border-bottom: 1px solid var(--lx-border);
        }
        .stock-indicator {
            font-size: 13.5px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
        }
        .qty-selector {
            display: inline-flex;
            align-items: center;
            background: var(--lx-bg);
            border: 1px solid var(--lx-border);
            border-radius: 10px;
            padding: 4px;
        }
        .qty-btn {
            background: none;
            border: none;
            color: var(--lx-ink);
            font-size: 14px;
            cursor: pointer;
            width: 34px;
            height: 34px;
            border-radius: 8px;
        }
        .qty-btn:hover { background: var(--lx-surface-alt); }
        .qty-input {
            width: 48px;
            text-align: center;
            background: none;
            border: none;
            color: var(--lx-ink);
            font-weight: 700;
            font-size: 15px;
        }
        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .alert-ok {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            padding: 12px 18px;
            border-radius: 12px;
            margin-bottom: 22px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
    </style>
</head>
<body class="lx-body">
    @include('partials.frontend_header')

    @php $currency = session('currency', 'USD'); @endphp

    <main class="product-container">
        @if(session('success'))
            <div class="alert-ok">
                <span><i class="fas fa-check-circle" style="margin-right:6px;"></i> {{ session('success') }}</span>
                <a href="{{ route('shop.cart') }}" style="color:#047857;font-weight:800;text-decoration:underline;">View Cart &rarr;</a>
            </div>
        @endif

        <a href="{{ route('shop.catalog') }}" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Catalog
        </a>

        <div class="product-card-wrap">
            <div class="product-gallery">
                @if($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                @else
                    <i class="fas fa-network-wired" style="font-size:64px;color:var(--lx-muted);"></i>
                @endif
            </div>

            <div>
                <div class="meta-subtitle">Hardware &amp; Enterprise Catalog</div>
                <h1 class="product-title">{{ $product->name }}</h1>
                <div class="product-price">{{ $product->getFormattedPrice($currency) }}</div>
                @if($currency !== 'USD')
                    <div style="font-size:13px;color:var(--lx-muted);font-weight:600;">Base Price: {{ $product->getFormattedUsdPrice() }} USD</div>
                @endif

                <div class="product-description">
                    {{ $product->description ?? 'Enterprise-grade hardware tested by our engineering team.' }}
                </div>

                <div class="stock-indicator">
                    @if($product->stock > 5)
                        <i class="fas fa-check-circle" style="color:#10b981;"></i>
                        <span style="color:#059669;">In Stock ({{ $product->stock }} units available)</span>
                    @elseif($product->stock > 0)
                        <i class="fas fa-exclamation-circle" style="color:#f59e0b;"></i>
                        <span style="color:#d97706;">Low Stock (Only {{ $product->stock }} left)</span>
                    @else
                        <i class="fas fa-times-circle" style="color:#ef4444;"></i>
                        <span style="color:#dc2626;">Out of Stock</span>
                    @endif
                </div>

                @if($product->stock > 0)
                    <form action="{{ route('shop.cart.add', $product) }}" method="POST" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;">
                        @csrf
                        <div class="qty-selector">
                            <button type="button" class="qty-btn" onclick="adjustQty(-1)"><i class="fas fa-minus"></i></button>
                            <input type="number" name="quantity" id="quantity-input" value="1" min="1" max="{{ $product->stock }}" class="qty-input">
                            <button type="button" class="qty-btn" onclick="adjustQty(1)"><i class="fas fa-plus"></i></button>
                        </div>

                        <button type="submit" class="lx-btn lx-btn-accent" style="padding:13px 28px;font-size:15px;flex:1;min-width:190px;">
                            <i class="fas fa-shopping-cart"></i> Add to Cart
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </main>

    @include('partials.frontend_footer')

    <script>
        function adjustQty(amount) {
            const input = document.getElementById('quantity-input');
            let current = parseInt(input.value) || 1;
            let target = current + amount;
            let min = parseInt(input.min) || 1;
            let max = parseInt(input.max) || 999;
            if (target >= min && target <= max) {
                input.value = target;
            }
        }
    </script>
</body>
</html>
