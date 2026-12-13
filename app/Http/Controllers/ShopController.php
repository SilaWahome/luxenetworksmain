<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\IoTechService;

class ShopController extends Controller
{
    protected function resolveCurrency(Request $request): string
    {
        $sessionCurrency = strtoupper((string) session()->get('currency', ''));
        if (in_array($sessionCurrency, ['USD', 'KES', 'UGX'], true)) {
            return $sessionCurrency;
        }

        $country = strtoupper((string) (
            $request->header('CF-IPCountry')
            ?: $request->header('X-Country-Code')
            ?: $request->header('X-AppEngine-Country')
        ));

        if ($country === '' || $country === 'XX') {
            $ip = $request->ip();
            if ($ip && !in_array($ip, ['127.0.0.1', '::1'], true)) {
                $country = (string) Cache::remember('geo_country_' . md5($ip), 86400, function () use ($ip) {
                    try {
                        $res = Http::timeout(2)->get("http://ip-api.com/json/{$ip}?fields=countryCode");
                        if ($res->successful()) {
                            return strtoupper((string) ($res->json('countryCode') ?? ''));
                        }
                    } catch (\Throwable $e) {
                        // Fallback to USD when geolocation is unavailable
                    }
                    return '';
                });
            }
        }

        $currency = match ($country) {
            'KE' => 'KES',
            'UG' => 'UGX',
            default => 'USD',
        };

        session()->put('currency', $currency);
        return $currency;
    }

    public function index(Request $request)
    {
        $currency = $this->resolveCurrency($request);
        $query = \App\Models\Product::where('stock', '>', 0);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $sort = $request->query('sort', 'latest');
        if ($sort === 'price_asc') {
            $query->orderBy('selling_price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('selling_price', 'desc');
        } else {
            $query->latest();
        }

        $products = $query->get();
        return view('shop.index', compact('products', 'search', 'sort', 'currency'));
    }

    public function show(Request $request, \App\Models\Product $product)
    {
        $this->resolveCurrency($request);
        return view('shop.show', compact('product'));
    }

    public function cart(Request $request)
    {
        // Base prices are stored in USD. 1 USD = 130 KES, 1 USD = 4000 UGX.
        $cart     = session()->get('cart', []);
        $currency = $this->resolveCurrency($request);

        $totalUSD = 0;
        foreach ($cart as $item) {
            $totalUSD += ((float) $item['price']) * ((int) $item['quantity']);
        }
        $totalKES = round($totalUSD * 130, 2);
        $totalUGX = round($totalUSD * 4000);
        $total = match ($currency) {
            'UGX' => $totalUGX,
            'KES' => $totalKES,
            default => round($totalUSD, 2),
        };

        return view('shop.cart', compact('cart', 'total', 'currency', 'totalUSD', 'totalKES', 'totalUGX'));
    }

    public function addToCart(Request $request, \App\Models\Product $product)
    {
        $cart = session()->get('cart', []);
        
        $quantity = $request->input('quantity', 1);

        if (isset($cart[$product->id])) {
            $cart[$product->id]['quantity'] += $quantity;
        } else {
            $cart[$product->id] = [
                'name' => $product->name,
                'quantity' => $quantity,
                'price' => $product->selling_price,
                'image' => $product->image_url
            ];
        }

        session()->put('cart', $cart);
        return redirect()->back()->with('success', 'Product added to cart successfully!');
    }

    public function removeFromCart($id)
    {
        $cart = session()->get('cart');
        if(isset($cart[$id])) {
            unset($cart[$id]);
            session()->put('cart', $cart);
        }
        return redirect()->route('shop.cart')->with('success', 'Product removed from cart');
    }

    public function checkout(Request $request)
    {
        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('shop.catalog')->with('error', 'Your cart is empty');
        }

        $selectedGateway = strtolower($request->input('gateway', ''));
        $sessionCurrency = $this->resolveCurrency($request);
        if ($selectedGateway === 'paystack') {
            $isUganda = false;
        } elseif ($selectedGateway === 'iotech') {
            $isUganda = true;
        } else {
            $isUganda = ($sessionCurrency === 'UGX');
        }

        // Calculate items total in USD (base currency)
        $itemsTotalUSD = 0;
        foreach ($cart as $item) {
            $itemsTotalUSD += ((float) $item['price']) * ((int) $item['quantity']);
        }

        if ($isUganda) {
            // ── Uganda → ioTec, charge in UGX (USD × 4000) ──
            $itemsTotal  = round($itemsTotalUSD * 4000);
            $discount    = 10000;                           // UGX discount
            $deliveryFee = $request->input('delivery_zone') === 'kampala' ? 10000 : 0;
            $deliveryNote = $deliveryFee > 0
                ? 'Kampala Delivery — UGX 10,000'
                : 'Outside Kampala — courier charges apply';
            $chargeCurrency  = 'UGX';
            $paymentProvider = 'iotech';
        } elseif ($sessionCurrency === 'KES') {
            // ── Kenya → Paystack, charge in KES (USD × 130) ──
            $itemsTotal  = round($itemsTotalUSD * 130, 2);
            $discount    = 400;                             // KES discount
            $deliveryFee = $request->input('delivery_zone') === 'kampala' ? 400 : 0;
            $deliveryNote = $deliveryFee > 0
                ? 'Within Nairobi — KES 400 delivery'
                : 'Outside Nairobi — courier charges apply';
            $chargeCurrency  = 'KES';
            $paymentProvider = 'paystack';
        } else {
            // ── Global → Paystack, charge in USD ──
            $itemsTotal  = round($itemsTotalUSD, 2);
            $discount    = 3;                               // USD discount
            $deliveryFee = $request->input('delivery_zone') === 'kampala' ? 3 : 0;
            $deliveryNote = $deliveryFee > 0
                ? 'Local Courier — $3.00'
                : 'International / Courier charges apply';
            $chargeCurrency  = 'USD';
            $paymentProvider = 'paystack';
        }

        $grandTotal = max(0, $itemsTotal - $discount + $deliveryFee);
        $reference  = 'LXT_' . uniqid() . '_' . time();

        $payerPhone = trim((string) $request->input('phone', auth()->user()->phone ?? ''));
        $payerEmail = auth()->check() ? auth()->user()->email : ($request->input('email') ?: 'info@luxenetworks.co.ke');
        $payerName  = auth()->check() ? auth()->user()->name  : ($request->input('name') ?: 'LUXE Customer');

        if ($paymentProvider === 'iotech' && empty($payerPhone)) {
            return redirect()->route('shop.cart')->with('error', 'Please enter your MTN or Airtel Uganda phone number for Mobile Money payment.');
        }

        $notes = ($paymentProvider === 'paystack')
            ? "Paystack Checkout | {$deliveryNote} | Discount: {$chargeCurrency} " . number_format($discount, 2)
            : "ioTec Checkout | {$deliveryNote} | Discount: {$chargeCurrency} " . number_format($discount, 2) . ($payerPhone ? " | Phone: {$payerPhone}" : "");

        // Create Order
        $order = Order::create([
            'user_id'            => auth()->id(),
            'total_amount'       => $grandTotal,
            'currency'           => $chargeCurrency,
            'status'             => 'pending',
            'paystack_reference' => $reference,
            'payment_reference'  => $reference,
            'payment_provider'   => $paymentProvider,
            'phone'              => $payerPhone,
            'email'              => $payerEmail,
            'customer_name'      => $payerName,
            'notes'              => $notes,
        ]);

        foreach ($cart as $id => $item) {
            // item['price'] is stored in KES
            if ($chargeCurrency === 'UGX') {
                $unitPrice = $item['price'] * 30; // KES × 30
            } else {
                $unitPrice = $item['price']; // KES as-is
            }
            OrderItem::create([
                'order_id'   => $order->id,
                'product_id' => $id,
                'quantity'   => $item['quantity'],
                'unit_price' => $unitPrice,
            ]);
        }

        // ─────────────────────────────────────────────────────────────
        // 1. KES PAYMENTS → PUSH TO PAYSTACK API
        // ─────────────────────────────────────────────────────────────
        if ($paymentProvider === 'paystack') {
            $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');

            if (empty($secretKey)) {
                Log::warning('Paystack secret key is missing in .env');
                return redirect()->route('shop.cart')->with('error', 'Paystack payment is not configured. Please set PAYSTACK_SECRET_KEY in .env.');
            }

            $userEmail = auth()->check() ? auth()->user()->email : $request->input('email', 'info@luxenetworks.co.ke');
            $amountInSubunits = (int) round($grandTotal * 100); // Paystack uses KES subunit (cents)

            $payload = [
                'email'        => $userEmail,
                'amount'       => $amountInSubunits,
                'currency'     => 'KES',
                'reference'    => $reference,
                'callback_url' => route('shop.callback'),
                'metadata'     => [
                    'order_id'      => $order->id,
                    'delivery_zone' => $request->input('delivery_zone'),
                    'delivery_fee'  => $deliveryFee,
                    'discount'      => $discount,
                    'cancel_action' => route('shop.cart'),
                ],
            ];

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $secretKey,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
                ])->withOptions(['verify' => false])->post('https://api.paystack.co/transaction/initialize', $payload);

                if ($response->successful()) {
                    $resData = $response->json();
                    if (!empty($resData['data']['authorization_url'])) {
                        return redirect($resData['data']['authorization_url']);
                    }
                }

                $msg = $response->json('message') ?? 'Unable to initialize Paystack checkout.';
                Log::error('Paystack initialization error: ' . $response->body());
                return redirect()->route('shop.cart')->with('error', 'Paystack error: ' . $msg);

            } catch (\Exception $e) {
                Log::error('Paystack initialize exception: ' . $e->getMessage());
                return redirect()->route('shop.cart')->with('error', 'Paystack connection error: ' . $e->getMessage());
            }
        }

        // ─────────────────────────────────────────────────────────────
        // 2. UGX PAYMENTS → IOTEC PAY (UGANDA)
        // ─────────────────────────────────────────────────────────────
        $service = new IoTechService();

        $result = $service->initializePayment([
            'phone'        => $payerPhone,
            'amount'       => $grandTotal,
            'currency'     => 'UGX',
            'reference'    => $reference,
            'email'        => $payerEmail,
            'name'         => $payerName,
            'order_type'   => 'shop',
            'order_id'     => $order->id,
            'callback_url' => route('shop.callback', ['reference' => $reference]),
        ]);

        if (!$result['success']) {
            return redirect()->route('shop.cart')->with('error', $result['message'] ?? 'Unable to initialize ioTec payment.');
        }

        // Sandbox / Demo mode screen
        if ($service->isDemoKey()) {
            return redirect($result['authorization_url']);
        }

        // Live Mode: Mobile Money STK prompt sent to phone.
        // Redirect to pending status screen for real-time polling while customer enters PIN.
        return redirect()->route('shop.checkout.pending', ['reference' => $reference]);
    }

    /**
     * Show the pending status / polling screen while customer authorizes Mobile Money prompt.
     */
    public function pendingStatus(string $reference)
    {
        $order = Order::where('payment_reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->first();

        if (!$order) {
            return redirect()->route('shop.catalog')->with('error', 'Order not found for reference: ' . $reference);
        }

        if ($order->status === 'paid') {
            session()->forget('cart');
            return redirect()->route('shop.order.success', $order)->with('success', 'Order confirmed!');
        }

        return view('shop.pending', compact('order', 'reference'));
    }

    /**
     * Polling endpoint to check live payment status (called via AJAX every 3-4s).
     */
    public function checkStatus(Request $request)
    {
        $reference = $request->query('reference', $request->input('reference'));

        if (!$reference) {
            return response()->json(['success' => false, 'message' => 'Reference required.'], 400);
        }

        $order = Order::where('payment_reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'status' => 'not_found', 'message' => 'Order not found.'], 404);
        }

        if ($order->status === 'paid') {
            session()->forget('cart');
            return response()->json([
                'success'      => true,
                'status'       => 'paid',
                'redirect_url' => route('shop.order.success', $order),
                'message'      => 'Payment confirmed! Redirecting...',
            ]);
        }

        if ($order->status === 'failed') {
            return response()->json([
                'success' => false,
                'status'  => 'failed',
                'message' => 'Payment failed or was cancelled.',
            ]);
        }

        // Check ioTec gateway status
        if ($order->payment_provider === 'iotech') {
            $service = new IoTechService();
            $verifyResult = $service->verifyPayment($reference);

            if ($verifyResult['success'] ?? false) {
                $order->update([
                    'status'  => 'paid',
                    'paid_at' => now(),
                ]);
                session()->forget('cart');

                return response()->json([
                    'success'      => true,
                    'status'       => 'paid',
                    'redirect_url' => route('shop.order.success', $order),
                    'message'      => 'Payment confirmed! Redirecting...',
                ]);
            }

            if (isset($verifyResult['status']) && $verifyResult['status'] === 'failed') {
                $order->update(['status' => 'failed']);
                return response()->json([
                    'success' => false,
                    'status'  => 'failed',
                    'message' => $verifyResult['message'] ?? 'Payment was cancelled or failed.',
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'status'  => 'pending',
            'message' => 'Waiting for Mobile Money PIN confirmation...',
        ]);
    }

    public function callback(Request $request)
    {
        $reference = $request->query('reference') 
            ?? $request->query('trxref') 
            ?? $request->query('tx_ref')
            ?? $request->input('reference')
            ?? $request->input('data.reference')
            ?? $request->input('externalId');

        if (!$reference) {
            if ($request->expectsJson() || $request->isMethod('post')) {
                return response()->json(['error' => 'No reference supplied'], 400);
            }
            return redirect()->route('shop.catalog')->with('error', 'No payment reference supplied');
        }

        $order = Order::where('payment_reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->first();

        if (!$order) {
            if ($request->expectsJson() || $request->isMethod('post')) {
                return response()->json(['error' => 'Order not found'], 404);
            }
            return redirect()->route('shop.catalog')->with('error', 'Order not found for reference: ' . $reference);
        }

        $isSuccessful = false;

        // Verify based on provider
        if ($order->payment_provider === 'paystack' || $request->has('trxref')) {
            $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
            if ($secretKey) {
                try {
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $secretKey,
                        'Accept'        => 'application/json',
                    ])->withOptions(['verify' => false])->get('https://api.paystack.co/transaction/verify/' . urlencode($reference));

                    if ($response->successful()) {
                        $data = $response->json();
                        if (isset($data['data']['status']) && $data['data']['status'] === 'success') {
                            $isSuccessful = true;
                        }
                    } else {
                        Log::warning('Paystack verification failed response: ' . $response->body());
                    }
                } catch (\Exception $e) {
                    Log::error('Paystack verification exception: ' . $e->getMessage());
                }
            }
        } else {
            // ioTec Verification (handles sandbox session or live API check)
            $service = new IoTechService();
            $verifyResult = $service->verifyPayment($reference);
            if ($verifyResult['success'] ?? false) {
                $isSuccessful = true;
            } elseif (in_array(strtolower($request->input('status', $request->query('status', ''))), ['success', 'successful', 'completed'])) {
                $isSuccessful = true;
            }
        }

        if ($isSuccessful) {
            if ($order->status !== 'paid') {
                $order->update([
                    'status'  => 'paid',
                    'paid_at' => now(),
                ]);
            }
            session()->forget('cart');

            if ($request->expectsJson() || $request->isMethod('post')) {
                return response()->json(['status' => 'ok', 'message' => 'Payment confirmed']);
            }

            return redirect()->route('shop.order.success', $order)->with('success', 'Payment successful! Order confirmed.');
        }

        // Webhook (POST) acknowledging non-success or pending
        if ($request->expectsJson() || $request->isMethod('post')) {
            return response()->json(['status' => 'pending']);
        }

        // If order was already marked paid (e.g. earlier webhook)
        if ($order->status === 'paid') {
            session()->forget('cart');
            return redirect()->route('shop.order.success', $order)->with('success', 'Order confirmed.');
        }

        // If browser redirected here for ioTec while still pending, redirect to pending polling screen!
        if ($order->payment_provider === 'iotech') {
            return redirect()->route('shop.checkout.pending', ['reference' => $reference]);
        }

        return redirect()->route('shop.cart')->with('error', 'Payment verification failed or was cancelled.');
    }

    public function changeCurrency(Request $request, $code)
    {
        $code = strtoupper((string) $code);
        if (in_array($code, ['USD', 'KES', 'UGX'], true)) {
            session()->put('currency', $code);
            if ($request->query('auto') !== '1') {
                session()->put('currency_manual', true);
            }
        }
        return redirect()->back();
    }

    public function orderSuccess(Order $order)
    {
        if (view()->exists('shop.success')) {
            return view('shop.success', compact('order'));
        }

        // Resilient fallback in case success.blade.php has not been uploaded to production
        return response(
            "<!DOCTYPE html><html lang='en'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Order Confirmed | Luxenet</title><style>body{background:#060d14;color:#fff;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}.card{max-width:550px;width:100%;background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.08);padding:40px;border-radius:20px;text-align:center}.title{font-size:1.8rem;color:#10b981;margin-bottom:10px}.row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid rgba(255,255,255,0.08);font-size:0.95rem}.btn{display:inline-block;margin-top:25px;padding:12px 24px;background:#d4af37;color:#060d14;font-weight:700;text-decoration:none;border-radius:10px}</style></head><body><div class='card'><div class='title'>✓ Payment Successful!</div><p style='color:#9ca3af;'>Thank you for your purchase. Your order has been placed.</p><div style='margin:25px 0;'><div class='row'><span>Order Ref</span><strong>#" . str_pad($order->id, 5, '0', STR_PAD_LEFT) . "</strong></div><div class='row'><span>Status</span><strong style='color:#10b981; text-transform:uppercase;'>" . e($order->status) . "</strong></div><div class='row'><span>Total Paid</span><strong style='color:#d4af37;'>" . e($order->currency) . " " . number_format($order->total_amount, 2) . "</strong></div><div class='row'><span>Date</span><span>" . $order->created_at->format('M d, Y H:i') . "</span></div></div><a href='/shop' class='btn'>Continue Shopping</a></div></body></html>",
            200,
            ['Content-Type' => 'text/html']
        );
    }
}
