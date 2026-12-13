<?php

namespace App\Http\Controllers;

use App\Mail\DomainClientOtpMail;
use App\Mail\DomainOrderDetailsMail;
use App\Models\DomainClient;
use App\Models\DomainOrder;
use App\Models\Subscriber;
use App\Models\VpsOrder;
use App\Services\CloudflareService;
use App\Services\IoTechService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class DomainPortalController extends Controller
{
    private const VPS_TIERS = [
        'starter' => [
            'name' => 'Starter Cloud VPS',
            'vcpus' => 2,
            'ram_gb' => 4,
            'storage_gb' => 40,
            'price_usd' => 17.00,
            'badge' => 'Great for Domains & Small Sites',
        ],
        'growth' => [
            'name' => 'Growth Business VPS',
            'vcpus' => 4,
            'ram_gb' => 8,
            'storage_gb' => 80,
            'price_usd' => 29.00,
            'badge' => 'Most Popular',
        ],
        'enterprise' => [
            'name' => 'Enterprise Dedicated Cloud',
            'vcpus' => 8,
            'ram_gb' => 16,
            'storage_gb' => 160,
            'price_usd' => 59.00,
            'badge' => 'High Traffic & Apps',
        ],
    ];

    public function portal()
    {
        $clientId = session('domain_client_id');
        if (!$clientId) {
            return view('domains.portal_login');
        }

        $client = DomainClient::with('orders')->find($clientId);
        if (!$client) {
            session()->forget('domain_client_id');
            return view('domains.portal_login');
        }

        $vpsOrders = $client->vpsOrders();
        $tiers = self::VPS_TIERS;

        $cloudflare = app(CloudflareService::class);
        $cloudflareConfigured = $cloudflare->isConfigured();
        $dnsRecordsByOrder = [];

        if ($cloudflareConfigured) {
            foreach ($client->orders as $order) {
                if (!empty($order->cloudflare_zone_id)) {
                    $list = $cloudflare->listDnsRecords($order->cloudflare_zone_id);
                    $dnsRecordsByOrder[$order->id] = $list['records'] ?? [];
                }
            }
        }

        return view('domains.portal', compact('client', 'vpsOrders', 'tiers', 'cloudflareConfigured', 'dnsRecordsByOrder'));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $client = DomainClient::where('email', strtolower(trim($data['email'])))->first();
        if (!$client || !Hash::check($data['password'], $client->password)) {
            return back()->withErrors(['email' => 'Invalid email or password for your domain account.'])->withInput();
        }

        session(['domain_client_id' => $client->id]);
        $request->session()->regenerate();

        return redirect()->route('domain.portal');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:domain_clients,email',
            'phone' => 'required|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        $email = strtolower(trim($data['email']));
        $client = DomainClient::create([
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => trim($data['phone']),
            'password' => Hash::make($data['password']),
        ]);

        Subscriber::firstOrCreate(
            ['email' => $email],
            ['name' => trim($data['name'])]
        );

        $this->sendOtpEmail($client);

        session(['domain_client_id' => $client->id]);
        $request->session()->regenerate();

        return redirect()->route('domain.portal')->with('success', 'Your semi-account is created! A 6-digit verification OTP has been sent to ' . $email . '.');
    }

    public function verifyOtp(Request $request)
    {
        $client = DomainClient::find(session('domain_client_id'));
        if (!$client) {
            return redirect()->route('domain.portal')->with('error', 'Please sign in first.');
        }

        $data = $request->validate([
            'otp_code' => 'required|string|size:6',
        ]);

        if (!$client->otp_code || $client->otp_code !== trim($data['otp_code'])) {
            return back()->with('error', 'Invalid OTP code. Please check your email or click Resend OTP.');
        }

        if ($client->otp_expires_at && $client->otp_expires_at->isPast()) {
            return back()->with('error', 'This OTP has expired. Click Resend OTP to receive a new one.');
        }

        $client->update([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        return back()->with('success', 'Email verified successfully!');
    }

    public function resendOtp()
    {
        $client = DomainClient::find(session('domain_client_id'));
        if (!$client) {
            return redirect()->route('domain.portal')->with('error', 'Please sign in first.');
        }

        $this->sendOtpEmail($client);

        return back()->with('success', 'A new 6-digit OTP has been sent to ' . $client->email . ' via Resend.');
    }

    public function orderVpsTier(Request $request)
    {
        $client = DomainClient::find(session('domain_client_id'));
        if (!$client) {
            return redirect()->route('domain.portal')->with('error', 'Please sign in first.');
        }

        $data = $request->validate([
            'tier' => 'required|in:starter,growth,enterprise',
            'hostname' => 'nullable|string|max:255',
            'os' => 'nullable|string|max:100',
            'location' => 'nullable|string|max:100',
            'gateway' => 'nullable|in:paystack,iotech',
        ]);

        $tier = self::VPS_TIERS[$data['tier']];
        $gateway = $data['gateway'] ?? 'paystack';
        $reference = 'VPS-' . strtoupper(Str::random(6));
        $hostname = !empty($data['hostname']) ? trim($data['hostname']) : 'vps-' . strtolower(Str::random(5)) . '.luxenet.cloud';

        $vps = VpsOrder::create([
            'email' => $client->email,
            'hostname' => $hostname,
            'os' => $data['os'] ?? 'Ubuntu 24.04 LTS',
            'location' => $data['location'] ?? 'EU (Germany)',
            'vcpus' => $tier['vcpus'],
            'ram_gb' => $tier['ram_gb'],
            'storage_gb' => $tier['storage_gb'],
            'plan_name' => $tier['name'],
            'total_price' => $tier['price_usd'],
            'currency' => $gateway === 'iotech' ? 'UGX' : 'USD',
            'status' => 'pending',
            'paystack_reference' => $reference,
            'payment_reference' => $reference,
            'notes' => "Tiered Hosting Order ({$tier['name']} via " . strtoupper($gateway) . ") | Client: {$client->name} | Phone: {$client->phone}",
        ]);

        $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number', '256763206676'));
        $this->sendWhatsAppMessage(
            $adminNumber,
            "NEW HOSTING / VPS TIER ORDER\n"
            . "Ref: {$reference}\n"
            . "Plan: {$tier['name']} ({$tier['vcpus']} vCPU / {$tier['ram_gb']}GB RAM / {$tier['storage_gb']}GB NVMe)\n"
            . "Hostname: {$hostname}\n"
            . "Gateway: " . strtoupper($gateway) . "\n"
            . "Price: $" . number_format($tier['price_usd'], 2) . " / mo\n"
            . "Client: {$client->name} ({$client->email} / {$client->phone})"
        );

        if ($gateway === 'iotech') {
            $amountUgx = (int) round((float) $tier['price_usd'] * 4000);
            $iotech = (new IoTechService())->initializePayment([
                'phone' => (string) $client->phone,
                'amount' => $amountUgx,
                'currency' => 'UGX',
                'reference' => $reference,
                'email' => $client->email,
                'name' => $client->name,
                'order_type' => 'vps',
                'order_id' => $vps->id,
                'callback_url' => route('vps.payment.iotech.callback', ['reference' => $reference]),
            ]);

            if (!empty($iotech['success']) && !empty($iotech['authorization_url'])) {
                return redirect()->away($iotech['authorization_url']);
            }

            return back()->with('error', $iotech['message'] ?? 'Could not initiate ioTec Mobile Money payment.');
        }

        $payUrl = $this->initializePaystackAmount(
            $client->email,
            (float) $tier['price_usd'],
            $reference,
            route('domain.portal'),
            [
                'vps_order_id' => $vps->id,
                'plan_name' => $tier['name'],
                'client_name' => $client->name,
            ]
        );

        if ($payUrl) {
            return redirect()->away($payUrl);
        }

        return back()->with('success', "Hosting order {$reference} ({$tier['name']}) created! Check My Hosting & VPS Servers below.");
    }

    public function logout(Request $request)
    {
        session()->forget('domain_client_id');
        return redirect()->route('domain.portal')->with('success', 'You have been logged out of your domain account.');
    }

    public function order(Request $request)
    {
        $client = null;
        if (session('domain_client_id')) {
            $client = DomainClient::find(session('domain_client_id'));
        }

        if (!$client) {
            $authMode = $request->input('auth_mode', 'register');

            if ($authMode === 'login') {
                $creds = $request->validate([
                    'email' => 'required|email',
                    'password' => 'required|string',
                    'domain_name' => 'required|string|max:255',
                ]);

                $client = DomainClient::where('email', strtolower(trim($creds['email'])))->first();
                if (!$client || !Hash::check($creds['password'], $client->password)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid email or password. Please check your credentials or create a new semi-account.',
                    ], 422);
                }
            } else {
                $reg = $request->validate([
                    'name' => 'required|string|max:255',
                    'email' => 'required|email|max:255',
                    'phone' => 'required|string|max:30',
                    'password' => 'required|string|min:6',
                    'domain_name' => 'required|string|max:255',
                ]);

                $email = strtolower(trim($reg['email']));
                $existing = DomainClient::where('email', $email)->first();
                if ($existing) {
                    if (!Hash::check($reg['password'], $existing->password)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'An account with this email already exists. Please use the Login tab.',
                        ], 422);
                    }
                    $client = $existing;
                } else {
                    $client = DomainClient::create([
                        'name' => trim($reg['name']),
                        'email' => $email,
                        'phone' => trim($reg['phone']),
                        'password' => Hash::make($reg['password']),
                    ]);
                    $this->sendOtpEmail($client);
                }

                Subscriber::firstOrCreate(
                    ['email' => $email],
                    ['name' => trim($reg['name'])]
                );
            }

            session(['domain_client_id' => $client->id]);
        } else {
            $request->validate([
                'domain_name' => 'required|string|max:255',
            ]);
        }

        $domainName = strtolower(trim((string) $request->input('domain_name')));
        $pricing = DomainSearchController::pricingForDomain($domainName);
        $reference = 'DOM-' . strtoupper(Str::random(6));

        $order = DomainOrder::create([
            'domain_client_id' => $client->id,
            'reference' => $reference,
            'domain_name' => $domainName,
            'base_price_usd' => $pricing['base_price_usd'],
            'markup_usd' => $pricing['markup_usd'],
            'total_price_usd' => $pricing['total_price_usd'],
            'status' => 'pending_approval',
            'payment_status' => 'unpaid',
        ]);

        $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number', '256763206676'));
        $adminMessage = "NEW DOMAIN REGISTRATION REQUEST\n"
            . "Ref: {$order->reference}\n"
            . "Domain: {$order->domain_name}\n"
            . "Total Price: $" . number_format((float) $order->total_price_usd, 2) . " / yr\n"
            . "Client: {$client->name}\n"
            . "Email: {$client->email}\n"
            . "Phone: {$client->phone}\n\n"
            . "Approve & manage in Admin Panel:\n"
            . route('admin.domains.index');

        $botSent = $this->sendWhatsAppMessage($adminNumber, $adminMessage);
        $gateway = strtolower((string) $request->input('gateway', 'paystack'));

        if ($gateway === 'iotech') {
            $iotech = $this->initializeIoTechDomain($order, $client);
            $checkoutUrl = $iotech['authorization_url'] ?? null;

            return response()->json([
                'success' => true,
                'gateway' => 'iotech',
                'reference' => $order->reference,
                'bot_notified' => $botSent,
                'authorization_url' => $checkoutUrl,
                'redirect' => $checkoutUrl ?: route('domain.portal'),
                'message' => $checkoutUrl
                    ? 'Redirecting to ioTec Mobile Money checkout...'
                    : ($iotech['message'] ?? 'Domain request submitted! Please check your Domain Portal to pay.'),
            ]);
        }

        $paystackUrl = $this->initializePaystack($order, $client);

        return response()->json([
            'success' => true,
            'gateway' => 'paystack',
            'reference' => $order->reference,
            'bot_notified' => $botSent,
            'authorization_url' => $paystackUrl,
            'redirect' => $paystackUrl ?: route('domain.portal'),
            'message' => $paystackUrl
                ? 'Redirecting to Paystack checkout...'
                : 'Domain request submitted! Please check your Domain Portal for status updates.',
        ]);
    }

    public function payNow(Request $request, DomainOrder $order)
    {
        $clientId = session('domain_client_id');
        if (!$clientId || (int) $order->domain_client_id !== (int) $clientId) {
            return redirect()->route('domain.portal')->with('error', 'Please log in to pay for your domain.');
        }

        if ($order->payment_status === 'paid') {
            return redirect()->route('domain.portal')->with('success', 'This domain order is already paid.');
        }

        $client = $order->client;
        $gateway = strtolower((string) $request->query('gateway', 'paystack'));

        if ($gateway === 'iotech') {
            $iotech = $this->initializeIoTechDomain($order, $client);
            if (empty($iotech['success']) || empty($iotech['authorization_url'])) {
                return redirect()->route('domain.portal')->with('error', $iotech['message'] ?? 'Could not start ioTec Mobile Money checkout.');
            }

            return redirect()->away($iotech['authorization_url']);
        }

        $paystackUrl = $this->initializePaystack($order, $client);
        if (!$paystackUrl) {
            return redirect()->route('domain.portal')->with('error', 'Could not start Paystack checkout right now. Please try again.');
        }

        return redirect()->away($paystackUrl);
    }

    public function iotechCallback(Request $request)
    {
        $reference = (string) ($request->input('reference') ?: $request->input('tx_ref') ?: $request->query('reference'));
        $status = strtolower((string) $request->input('status', ''));

        if ($reference !== '') {
            $order = DomainOrder::with('client')
                ->where('paystack_reference', $reference)
                ->orWhere('reference', $reference)
                ->first();

            if ($order && in_array($status, ['success', 'successful', 'completed'], true) && $order->payment_status !== 'paid') {
                $amountUgx = round((float) $order->total_price_usd * 4000, 2);

                $order->update([
                    'payment_status' => 'paid',
                    'paystack_reference' => $reference,
                    'paid_amount' => $amountUgx,
                    'paid_currency' => 'UGX',
                    'paid_at' => now(),
                    'status' => $order->status === 'pending_approval' ? 'approved' : $order->status,
                    'approved_at' => $order->approved_at ?: now(),
                    'expires_at' => $order->expires_at ?: now()->addYear()->toDateString(),
                ]);

                session(['domain_client_id' => $order->domain_client_id]);

                $this->provisionCloudflareForOrder($order);
                $order->refresh();

                $this->sendDomainDetailsEmail($order, 'Thank You! Domain Payment Confirmed (ioTec)');

                $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number', '256763206676'));
                $this->sendWhatsAppMessage(
                    $adminNumber,
                    "IOTEC PAYMENT RECEIVED FOR DOMAIN\n"
                    . "Ref: {$order->reference}\n"
                    . "Domain: {$order->domain_name}\n"
                    . "Paid: UGX " . number_format($amountUgx) . "\n"
                    . "Client: " . ($order->client->name ?? '') . " (" . ($order->client->email ?? '') . ")\n"
                    . "Manage DNS/Details:\n" . route('admin.domains.index')
                );
            }
        }

        if ($request->isMethod('get')) {
            if (in_array($status, ['success', 'successful', 'completed'], true)) {
                return redirect()->route('domain.portal')->with('success', 'ioTec payment confirmed! Your domain & Cloudflare details are ready.');
            }
            return redirect()->route('domain.portal')->with('error', 'ioTec payment could not be verified yet. Please check your phone prompt or try again.');
        }

        return response()->json(['status' => 'ok']);
    }

    public function paystackCallback(Request $request)
    {
        $reference = (string) ($request->query('reference') ?: $request->query('trxref'));
        if ($reference === '') {
            return redirect()->route('domain.portal')->with('error', 'Missing Paystack payment reference.');
        }

        $order = DomainOrder::with('client')
            ->where('paystack_reference', $reference)
            ->orWhere('reference', $reference)
            ->first();

        if (!$order) {
            return redirect()->route('domain.portal')->with('error', 'Domain order not found for this payment reference.');
        }

        $secretKey = config('services.paystack.secret_key', env('PAYSTACK_SECRET_KEY'));
        if (empty($secretKey)) {
            return redirect()->route('domain.portal')->with('error', 'Paystack secret key is not configured.');
        }

        try {
            $http = Http::withToken($secretKey)->timeout(12);
            if (app()->environment('local')) {
                $http = $http->withoutVerifying();
            }

            $res = $http->get("https://api.paystack.co/transaction/verify/{$reference}");
            $json = $res->json();

            if ($res->successful() && !empty($json['status']) && (($json['data']['status'] ?? '') === 'success')) {
                $paidAmount = isset($json['data']['amount']) ? ((float) $json['data']['amount']) / 100 : (float) $order->total_price_usd;
                $paidCurrency = $json['data']['currency'] ?? 'USD';

                $order->update([
                    'payment_status' => 'paid',
                    'paystack_reference' => $reference,
                    'paid_amount' => $paidAmount,
                    'paid_currency' => $paidCurrency,
                    'paid_at' => now(),
                    'status' => $order->status === 'pending_approval' ? 'approved' : $order->status,
                    'approved_at' => $order->approved_at ?: now(),
                    'expires_at' => $order->expires_at ?: now()->addYear()->toDateString(),
                ]);

                session(['domain_client_id' => $order->domain_client_id]);

                // Automatically provision Cloudflare zone & nameservers if configured
                $this->provisionCloudflareForOrder($order);
                $order->refresh();

                // Email Thank You + Domain & Server Details + Login Button via Resend
                $this->sendDomainDetailsEmail($order, 'Thank You! Domain Payment Confirmed');

                // Notify Admin WhatsApp (+256763206676)
                $adminNumber = preg_replace('/\D+/', '', (string) config('services.whatsapp.admin_number', '256763206676'));
                $this->sendWhatsAppMessage(
                    $adminNumber,
                    "PAYSTACK PAYMENT RECEIVED FOR DOMAIN\n"
                    . "Ref: {$order->reference}\n"
                    . "Domain: {$order->domain_name}\n"
                    . "Paid: {$paidCurrency} " . number_format($paidAmount, 2) . "\n"
                    . "Client: " . ($order->client->name ?? '') . " (" . ($order->client->email ?? '') . ")\n"
                    . "Add server/DNS details:\n" . route('admin.domains.index')
                );

                return redirect()->route('domain.portal')->with('success', "Payment confirmed for {$order->domain_name}! Your receipt and dashboard details have been emailed to {$order->client->email}.");
            }
        } catch (\Throwable $e) {
            Log::error('Paystack domain verification failed', ['reference' => $reference, 'error' => $e->getMessage()]);
        }

        return redirect()->route('domain.portal')->with('error', 'Paystack payment could not be verified yet. Please contact support if debited.');
    }

    public function adminIndex()
    {
        $orders = DomainOrder::with('client')->latest()->get();
        return view('admin.domains.index', compact('orders'));
    }

    public function adminUpdate(Request $request, DomainOrder $order)
    {
        $data = $request->validate([
            'status' => 'required|in:pending_approval,approved,active,rejected',
            'nameservers' => 'nullable|string|max:255',
            'server_details' => 'nullable|string|max:2000',
            'expires_at' => 'nullable|date',
            'registrar_notes' => 'nullable|string|max:1000',
        ]);

        $update = [
            'status' => $data['status'],
            'nameservers' => $data['nameservers'] ?? $order->nameservers,
            'server_details' => $data['server_details'] ?? $order->server_details,
            'expires_at' => $data['expires_at'] ?? $order->expires_at,
            'registrar_notes' => $data['registrar_notes'] ?? $order->registrar_notes,
        ];

        if (in_array($data['status'], ['approved', 'active'], true) && !$order->approved_at) {
            $update['approved_at'] = now();
            if (empty($update['expires_at'])) {
                $update['expires_at'] = now()->addYear()->toDateString();
            }
        }

        $order->update($update);
        $order->load('client');

        if (in_array($data['status'], ['approved', 'active'], true)) {
            if (empty($order->cloudflare_zone_id)) {
                $this->provisionCloudflareForOrder($order);
                $order->refresh();
            }

            $this->sendDomainDetailsEmail($order, 'Your Domain & Server Details Are Ready');

            if ($order->client && $order->client->phone) {
                $clientMsg = "LuxeNetworks Domain Update ({$order->reference})\n"
                    . "Domain: {$order->domain_name}\n"
                    . "Status: " . strtoupper($order->status) . "\n"
                    . ($order->nameservers ? "Nameservers: {$order->nameservers}\n" : '')
                    . ($order->expires_at ? "Expires: {$order->expires_at->format('M d, Y')}\n" : '')
                    . "\nView full details in your Domain Portal:\n"
                    . route('domain.portal');
                $this->sendWhatsAppMessage($order->client->phone, $clientMsg);
            }
        }

        return back()->with('success', "Domain order {$order->reference} ({$order->domain_name}) updated and client notified.");
    }

    public function adminProvisionCloudflare(DomainOrder $order)
    {
        $result = $this->provisionCloudflareForOrder($order);
        if (empty($result['success'])) {
            return back()->with('error', 'Cloudflare sync failed: ' . ($result['message'] ?? 'Check CLOUDFLARE_API_TOKEN in .env'));
        }

        return back()->with('success', "Cloudflare zone synced for {$order->domain_name}. Nameservers: {$order->fresh()->nameservers}");
    }

    public function addDnsRecord(Request $request, DomainOrder $order)
    {
        $clientId = session('domain_client_id');
        if (!$clientId || (int) $order->domain_client_id !== (int) $clientId) {
            return redirect()->route('domain.portal')->with('error', 'Unauthorized domain action.');
        }

        if (!in_array($order->status, ['approved', 'active'], true)) {
            return back()->with('error', 'DNS management is available once your domain is approved or active.');
        }

        $data = $request->validate([
            'type' => 'required|in:A,AAAA,CNAME,MX,TXT',
            'name' => 'required|string|max:255',
            'content' => 'required|string|max:1000',
            'priority' => 'nullable|integer|min:0|max:65535',
            'proxied' => 'nullable|boolean',
        ]);

        if (empty($order->cloudflare_zone_id)) {
            $prov = $this->provisionCloudflareForOrder($order);
            if (empty($prov['success'])) {
                return back()->with('error', $prov['message'] ?? 'Cloudflare zone is not provisioned yet.');
            }
            $order->refresh();
        }

        $cloudflare = app(CloudflareService::class);
        $res = $cloudflare->createDnsRecord($order->cloudflare_zone_id, [
            'type' => $data['type'],
            'name' => $data['name'],
            'content' => $data['content'],
            'priority' => $data['priority'] ?? 10,
            'proxied' => $request->boolean('proxied'),
        ]);

        if (empty($res['success'])) {
            return back()->with('error', $res['message'] ?? 'Could not add DNS record.');
        }

        return back()->with('success', "Added {$data['type']} record ({$data['name']}) on Cloudflare for {$order->domain_name}.");
    }

    public function deleteDnsRecord(Request $request, DomainOrder $order, string $recordId)
    {
        $clientId = session('domain_client_id');
        if (!$clientId || (int) $order->domain_client_id !== (int) $clientId || empty($order->cloudflare_zone_id)) {
            return redirect()->route('domain.portal')->with('error', 'Unauthorized domain action.');
        }

        $res = app(CloudflareService::class)->deleteDnsRecord($order->cloudflare_zone_id, $recordId);
        if (empty($res['success'])) {
            return back()->with('error', $res['message'] ?? 'Could not delete DNS record.');
        }

        return back()->with('success', "Deleted DNS record from {$order->domain_name}.");
    }

    private function provisionCloudflareForOrder(DomainOrder $order, ?string $serverIp = null): array
    {
        $cloudflare = app(CloudflareService::class);
        if (!$cloudflare->isConfigured()) {
            return ['success' => false, 'message' => 'Cloudflare API token is not configured.'];
        }

        $zone = $cloudflare->ensureZone($order->domain_name);
        if (empty($zone['success'])) {
            return $zone;
        }

        $customNs = trim((string) config('services.cloudflare.custom_nameservers'));
        $assignedNs = !empty($zone['nameservers']) ? implode(', ', $zone['nameservers']) : '';

        $order->update([
            'cloudflare_zone_id' => $zone['zone_id'],
            'cloudflare_status' => $zone['status'] ?? 'pending',
            'nameservers' => $order->nameservers ?: ($customNs !== '' ? $customNs : $assignedNs),
        ]);

        $cloudflare->ensureDefaultDnsRecords($zone['zone_id'], $order->domain_name, $serverIp);

        return $zone;
    }

    private function initializeIoTechDomain(DomainOrder $order, DomainClient $client): array
    {
        $payRef = $order->reference . '-IOT-' . strtoupper(Str::random(4));
        $amountUgx = (int) round((float) $order->total_price_usd * 4000);

        $order->update([
            'paystack_reference' => $payRef,
            'payment_status' => 'pending',
        ]);

        return (new IoTechService())->initializePayment([
            'phone' => (string) $client->phone,
            'amount' => $amountUgx,
            'currency' => 'UGX',
            'reference' => $payRef,
            'email' => $client->email,
            'name' => $client->name,
            'order_type' => 'domain',
            'order_id' => $order->id,
            'callback_url' => route('domain.iotech.callback', ['reference' => $payRef]),
        ]);
    }

    private function initializePaystack(DomainOrder $order, DomainClient $client): ?string
    {
        $payRef = $order->reference . '-' . strtoupper(Str::random(4));
        $url = $this->initializePaystackAmount(
            $client->email,
            (float) $order->total_price_usd,
            $payRef,
            route('domain.paystack.callback'),
            [
                'domain_order_id' => $order->id,
                'domain_name' => $order->domain_name,
                'client_name' => $client->name,
            ]
        );

        if ($url) {
            $order->update([
                'paystack_reference' => $payRef,
                'payment_status' => 'pending',
            ]);
        }

        return $url;
    }

    private function initializePaystackAmount(string $email, float $usdAmount, string $reference, string $callbackUrl, array $metadata = []): ?string
    {
        $secretKey = config('services.paystack.secret_key', env('PAYSTACK_SECRET_KEY'));
        if (empty($secretKey)) {
            return null;
        }

        $attempts = [
            ['currency' => 'USD', 'amount' => (int) round($usdAmount * 100)],
            ['currency' => 'KES', 'amount' => (int) round($usdAmount * 130 * 100)],
        ];

        foreach ($attempts as $attempt) {
            try {
                $http = Http::withToken($secretKey)->timeout(12);
                if (app()->environment('local')) {
                    $http = $http->withoutVerifying();
                }

                $res = $http->post('https://api.paystack.co/transaction/initialize', [
                    'email' => $email,
                    'amount' => $attempt['amount'],
                    'currency' => $attempt['currency'],
                    'reference' => $reference,
                    'callback_url' => $callbackUrl,
                    'metadata' => $metadata,
                ]);

                $json = $res->json();
                if ($res->successful() && !empty($json['status']) && !empty($json['data']['authorization_url'])) {
                    return $json['data']['authorization_url'];
                }
            } catch (\Throwable $e) {
                Log::warning('Paystack initialize failed', [
                    'reference' => $reference,
                    'currency' => $attempt['currency'],
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    private function sendOtpEmail(DomainClient $client): void
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $client->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(15),
        ]);

        $mailerName = !empty(config('services.resend.key')) ? 'resend' : config('mail.default');
        try {
            Mail::mailer($mailerName)
                ->to($client->email)
                ->send(new DomainClientOtpMail($client, $otp));
        } catch (\Throwable $e) {
            Log::warning('Failed to send OTP email via Resend', [
                'client_id' => $client->id,
                'email' => $client->email,
                'mailer' => $mailerName,
                'error' => $e->getMessage(),
            ]);
        }

        if (!empty($client->phone)) {
            $this->sendWhatsAppMessage(
                $client->phone,
                "LuxeNetworks Verification OTP: {$otp}\nExpires in 15 minutes. Enter this code in your My Domains Portal: " . route('domain.portal')
            );
        }
    }

    private function sendDomainDetailsEmail(DomainOrder $order, string $headline): void
    {
        $order->loadMissing('client');
        $email = $order->client->email ?? null;
        if (!$email) {
            return;
        }

        $mailerName = !empty(config('services.resend.key')) ? 'resend' : config('mail.default');
        try {
            Mail::mailer($mailerName)
                ->to($email)
                ->send(new DomainOrderDetailsMail($order, $headline));
        } catch (\Throwable $e) {
            Log::warning('Failed to send domain order details email', [
                'order_id' => $order->id,
                'email' => $email,
                'mailer' => $mailerName,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function sendWhatsAppMessage(string $phone, string $message): bool
    {
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        if (empty($cleanPhone)) {
            return false;
        }

        $botServiceUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));

        try {
            $res = Http::timeout(8)->post("{$botServiceUrl}/send", [
                'to' => $cleanPhone,
                'message' => $message,
            ]);
            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('WhatsApp bot unreachable for domain order notification', [
                'phone' => $cleanPhone,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
