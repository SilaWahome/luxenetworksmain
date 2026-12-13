<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\VpsOrder;
use App\Models\WhatsAppInquiry;
use App\Models\WhatsAppPayment;
use App\Services\IoTechService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

if (!class_exists(\App\Models\WhatsAppPayment::class) && file_exists(app_path('Models/WhatsAppPayment.php'))) {
    require_once app_path('Models/WhatsAppPayment.php');
}
if (!class_exists(\App\Models\WhatsAppInquiry::class) && file_exists(app_path('Models/WhatsAppInquiry.php'))) {
    require_once app_path('Models/WhatsAppInquiry.php');
}

class WhatsAppBotBrainService
{
    /**
     * Detect country from phone number prefix.
     */
    public function detectCountry(string $phone): string
    {
        $clean = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($clean, '256')) {
            return 'UG';
        }
        if (str_starts_with($clean, '254')) {
            return 'KE';
        }

        return 'OTHER';
    }

    /**
     * Determine if message text indicates a VPS payment or VPS renewal intent.
     */
    public function isVpsPaymentRequest(string $msgLower): bool
    {
        $triggers = [
            'pay vps',
            'pay for vps',
            'vps pay',
            'vps payment',
            'pay server',
            'pay for server',
            'vps invoice',
            'pay vps invoice',
            'renew vps',
            'vps renewal',
            'cloud vps pay',
            'cloud server pay',
            'pay cloud',
            'vps bill',
            'pay my vps',
            'buy vps',
            'order vps',
        ];

        foreach ($triggers as $trigger) {
            if (str_contains($msgLower, $trigger)) {
                return true;
            }
        }

        if (preg_match('/\b(pay|buy|order)\b.*\bvps\b/i', $msgLower) || preg_match('/\bvps\b.*\b(pay|buy|order)\b/i', $msgLower)) {
            return true;
        }

        return false;
    }

    /**
     * Determine if message text is a general / service-rendered payment request (e.g. "pay", "pay for service", "pay 5000", "pay for network setup 50000 UG").
     */
    public function isGeneralPaymentRequest(string $msgLower): bool
    {
        if ($this->isVpsPaymentRequest($msgLower)) {
            return false;
        }

        $exactTriggers = [
            'pay',
            'payment',
            'make payment',
            'make a payment',
            'pay now',
            'pay bill',
            'pay invoice',
            'send prompt',
            'payment prompt',
            'pay service',
            'pay for service',
            'pay for a service',
            'service rendered',
            'pay for service rendered',
        ];
        if (in_array($msgLower, $exactTriggers, true)) {
            return true;
        }

        if (preg_match('/^pay\s+/i', $msgLower) || str_contains($msgLower, 'pay for ') || str_contains($msgLower, 'service rendered')) {
            return true;
        }

        return false;
    }

    /**
     * Determine if message text is confirming / verifying an in-WhatsApp payment
     * (including when a client pastes a 10-character M-Pesa receipt code like UFHJ08GBEQ).
     */
    public function isPaymentConfirmationRequest(string $msgLower): bool
    {
        $triggers = [
            'paid',
            'i have paid',
            'i paid',
            'confirm',
            'confirm payment',
            'verify',
            'verify payment',
            'check payment',
            'payment status',
            'done paying',
            'receipt',
            'my receipt',
            'mpesa code',
            'm-pesa code',
        ];

        if (in_array($msgLower, $triggers, true)) {
            return true;
        }

        // Also detect if the user sent a 10-character alphanumeric M-Pesa receipt code (e.g. UFHJ08GBEQ or UK9AF1EVC4)
        $cleanToken = strtoupper(trim($msgLower));
        if (preg_match('/^[A-Z][A-Z0-9]{9}$/', $cleanToken) && preg_match('/[0-9]/', $cleanToken)) {
            return true;
        }

        return false;
    }

    /**
     * Determine if message text is asking to see the e-commerce store / catalog / products.
     */
    public function isStoreRequest(string $msgLower): bool
    {
        $triggers = [
            'store',
            'shop',
            'ecommerce',
            'e-commerce',
            'catalog',
            'catalogue',
            'products',
            'hardware',
            'gadget',
            'all items',
            'whole store',
            'what do you sell',
            'show me store',
            'show store',
            'show me the shop',
            'view store',
            'view shop',
            'see products',
            'browse items',
            'product list',
            'what is in your shop',
            'available items',
        ];

        foreach ($triggers as $trigger) {
            if (str_contains($msgLower, $trigger)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if message text indicates ordering a specific shop product.
     */
    public function isProductOrderRequest(string $msgLower): bool
    {
        return preg_match('/^(buy|order|purchase)\s+/i', trim($msgLower)) === 1 && !$this->isVpsPaymentRequest($msgLower);
    }

    /**
     * Extract explicit region (UG or KE) from a message if present.
     */
    protected function extractExplicitRegion(string $msgLower): ?string
    {
        if (preg_match('/\b(ug|uganda|ugx|momo|mtn|airtel|iotec|iotech)\b/i', $msgLower)) {
            return 'UG';
        }
        if (preg_match('/\b(ke|kenya|kes|ksh|mpesa|m-pesa|safaricom|paystack)\b/i', $msgLower)) {
            return 'KE';
        }

        return null;
    }

    /**
     * Extract and normalize an explicitly entered phone number for the chosen region (UG or KE).
     * Supports both numeric digits and phonetic number words.
     */
    protected function extractEnteredPhone(?string $userInput, string $region): ?string
    {
        if (empty($userInput)) {
            return null;
        }

        // Convert any phonetic number words (e.g. "zero seven...") into digits first
        $wordMap = [
            '/\b(zero|oh)\b/i' => '0',
            '/\bone\b/i'       => '1',
            '/\btwo\b/i'       => '2',
            '/\bthree\b/i'     => '3',
            '/\bfour\b/i'      => '4',
            '/\bfive\b/i'      => '5',
            '/\bsix\b/i'       => '6',
            '/\bseven\b/i'     => '7',
            '/\beight\b/i'     => '8',
            '/\bnine\b/i'      => '9',
        ];
        $converted = preg_replace(array_keys($wordMap), array_values($wordMap), $userInput);

        // Remove region words and spaces/hyphens to inspect digits
        $cleaned = preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh|momo|mpesa|m-pesa|paystack|iotec)\b/i', '', $converted);
        $digits = preg_replace('/[^0-9]/', '', $cleaned);

        if (strlen($digits) < 9 || strlen($digits) > 13) {
            return null;
        }

        if ($region === 'UG') {
            if (str_starts_with($digits, '0') && strlen($digits) === 10) {
                return '256' . substr($digits, 1);
            }
            if (strlen($digits) === 9 && str_starts_with($digits, '7')) {
                return '256' . $digits;
            }
            if (str_starts_with($digits, '256') && strlen($digits) === 12) {
                return $digits;
            }
            return $digits;
        } else {
            if (str_starts_with($digits, '0') && strlen($digits) === 10) {
                return '254' . substr($digits, 1);
            }
            if (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '1'))) {
                return '254' . $digits;
            }
            if (str_starts_with($digits, '254') && strlen($digits) === 12) {
                return $digits;
            }
            return $digits;
        }
    }

    /**
     * Prompt the customer to input the exact phone number that should receive the payment PIN prompt.
     */
    protected function requestPaymentPhoneInput(string $stateKey, string $dataKey, array $payload): array
    {
        $region = $payload['region'] ?? 'KE';
        $label = $payload['label'] ?? 'WhatsApp Payment';
        $amount = (int) round((float) ($payload['amount'] ?? 0));

        // Enforce ioTec minimum of UGX 500 for Uganda Mobile Money
        if ($region === 'UG' && $amount > 0 && $amount < 500) {
            $amount = 500;
            $payload['amount'] = 500;
        }

        Cache::put($stateKey, 'WAITING_PAYMENT_PHONE', 1800);
        Cache::put($dataKey, $payload, 1800);

        if ($region === 'UG') {
            $reply = "📱 *Enter Mobile Money Number to Prompt* 🇺🇬\n"
                . "\n"
                . "🏷️ *Item:* {$label}\n"
                . "💰 *Amount:* *UGX " . number_format($amount) . "*\n"
                . "📍 *Gateway:* ioTec Pay (MTN / Airtel Mobile Money)\n"
                . "\n"
                . "👉 *Please type the Uganda Mobile Money number that should receive the USSD PIN prompt*\n"
                . "_(e.g. *0770 112 233* or *0750 445 566* — or in words like 'zero seven seven...'):_";
        } else {
            $reply = "📱 *Enter M-Pesa Number to Prompt* 🇰🇪\n"
                . "\n"
                . "🏷️ *Item:* {$label}\n"
                . "💰 *Amount:* *KES " . number_format($amount) . "*\n"
                . "📍 *Gateway:* Paystack (Safaricom M-Pesa)\n"
                . "\n"
                . "👉 *Please type the Kenya M-Pesa number that should receive the STK PIN prompt*\n"
                . "_(e.g. *0712 001 122* or *0722 334 455* — or in words like 'zero seven one...'):_";
        }

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Handle when the customer inputs the phone number to be prompted in WAITING_PAYMENT_PHONE state.
     */
    protected function handlePaymentPhoneEntered(string $cleanPhone, ?string $name, string $msgTrimmed, string $stateKey, string $dataKey): array
    {
        $payload = Cache::get($dataKey, []);
        $region = $payload['region'] ?? 'KE';
        $paymentType = $payload['payment_type'] ?? '';

        $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $region);
        if (!$enteredPhone) {
            $example = ($region === 'UG') ? '0770 112 233 or 0750 445 566' : '0712 001 122 or 0722 334 455';
            return [
                'reply' => "⚠️ *Invalid Phone Number*\n\n"
                    . "Please enter a valid " . ($region === 'UG' ? 'Uganda Mobile Money' : 'Kenya M-Pesa') . " number to receive the payment prompt (e.g. *{$example}*).\n\n"
                    . "_Type *MENU* to cancel._",
                'adminAlert' => null,
            ];
        }

        Cache::forget($stateKey);
        Cache::forget($dataKey);

        switch ($paymentType) {
            case 'shop_order':
                $product = Product::find($payload['product_id'] ?? 0);
                if (!$product) {
                    return ['reply' => "⚠️ Product no longer available. Reply *SHOP* to try again.", 'adminAlert' => null];
                }
                return $this->dispatchProductOrderPayment($product, $cleanPhone, $enteredPhone, $name, $region);

            case 'custom_amount':
                $amount = (float) ($payload['amount'] ?? 0);
                $serviceLabel = $payload['label'] ?? 'Service Rendered / Direct Payment';
                return $this->dispatchCustomWhatsAppPayment($cleanPhone, $enteredPhone, $name, $amount, $region, $serviceLabel);

            case 'vps_plan':
                $selectedPlan = $payload['plan'] ?? null;
                if (!$selectedPlan) {
                    return ['reply' => "⚠️ VPS plan session expired. Reply *PAY VPS* to start again.", 'adminAlert' => null];
                }
                return $this->createAndDispatchNewVpsPlan($selectedPlan, $cleanPhone, $enteredPhone, $name, $region);

            case 'vps_order':
                $order = VpsOrder::find($payload['vps_order_id'] ?? 0);
                if (!$order) {
                    return ['reply' => "⚠️ VPS order not found. Reply *PAY VPS* to start again.", 'adminAlert' => null];
                }
                return $this->dispatchVpsOrderPayment($order, $cleanPhone, $name, $region, $enteredPhone);

            case 'invoice':
                $invoice = Invoice::find($payload['invoice_id'] ?? 0);
                if (!$invoice) {
                    return ['reply' => "⚠️ Invoice not found. Reply *PAY VPS* to start again.", 'adminAlert' => null];
                }
                return $this->dispatchInvoicePayment($invoice, $cleanPhone, $name, $region, $enteredPhone);

            default:
                return ['reply' => "⚠️ Payment session expired. Reply *MENU* to start again.", 'adminAlert' => null];
        }
    }

    /**
     * Format Kenyan phone number for Paystack M-Pesa Charge API (+2547XXXXXXXX).
     */
    protected function formatKenyaMpesaPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '254' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '1'))) {
            $digits = '254' . $digits;
        }

        return '+' . $digits;
    }

    /**
     * Process incoming WhatsApp message and generate an intelligent response.
     */
    public function processMessage(string $phone, ?string $name, string $message): array
    {
        $country = $this->detectCountry($phone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        $msgTrimmed = trim($message);
        $msgLower = strtolower($msgTrimmed);
        $stateKey = 'wa_state_' . $cleanPhone;
        $dataKey = 'wa_vps_data_' . $cleanPhone;
        $currentState = Cache::get($stateKey, 'IDLE');

        $reply = '';
        $adminAlert = null;
        $inquiryCategory = 'general';
        $inquiryService = null;

        // Reset commands
        if (in_array($msgLower, ['menu', 'start', 'hi', 'hello', 'hey', 'reset', 'help', '0', 'exit', 'cancel'], true)) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            $currentState = 'IDLE';
        }

        // 0. Check if user is verifying/confirming a payment they just made ("PAID", "CONFIRM", "VERIFY", or M-Pesa code like "UFHJ08GBEQ")
        if ($this->isPaymentConfirmationRequest($msgLower)) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            $verifyRes = $this->handleVerifyWhatsAppPayment($cleanPhone, $name, $msgTrimmed);
            $reply = $verifyRes['reply'];
            $adminAlert = $verifyRes['adminAlert'] ?? null;
            $inquiryCategory = 'payment';
            $inquiryService = 'payment_verification';

        // 1. Direct VPS payment intent check
        } elseif ($currentState === 'IDLE' && $this->isVpsPaymentRequest($msgLower)) {
            $vpsStart = $this->startVpsPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $country, $stateKey, $dataKey);
            $reply = $vpsStart['reply'];
            $adminAlert = $vpsStart['adminAlert'] ?? null;
            $inquiryCategory = 'payment';
            $inquiryService = 'vps';

        // 2. Direct product order intent check (e.g. "BUY 1" or "ORDER MIKROTIK")
        } elseif ($currentState === 'IDLE' && $this->isProductOrderRequest($msgLower)) {
            $orderRes = $this->handleDirectProductOrder($msgTrimmed, $msgLower, $cleanPhone, $name, $country, $stateKey, $dataKey);
            $reply = $orderRes['reply'];
            $adminAlert = $orderRes['adminAlert'] ?? null;
            $inquiryCategory = 'order';
            $inquiryService = 'ecommerce';

        // 3. Direct custom/general payment intent check (e.g. "PAY" or "PAY 5000")
        } elseif ($currentState === 'IDLE' && $this->isGeneralPaymentRequest($msgLower)) {
            $payRes = $this->startCustomPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $country, $stateKey, $dataKey);
            $reply = $payRes['reply'];
            $adminAlert = $payRes['adminAlert'] ?? null;
            $inquiryCategory = 'payment';
            $inquiryService = 'custom_payment';

        // 4. Direct e-commerce store / catalog intent check
        } elseif ($currentState === 'IDLE' && ($msgTrimmed === '8' || $this->isStoreRequest($msgLower))) {
            $reply = $this->handleEcommerceStore($country);
            $inquiryCategory = 'inquiry';
            $inquiryService = 'ecommerce_store';

        } else {
            // --- CONVERSATION STATE MACHINE ---
            switch ($currentState) {
                case 'WAITING_VPS_REGION':
                    $vpsResult = $this->handleVpsRegionChoice($cleanPhone, $name, $msgTrimmed, $msgLower, $country, $stateKey, $dataKey);
                    $reply = $vpsResult['reply'];
                    $adminAlert = $vpsResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'vps';
                    break;

                case 'WAITING_VPS_SELECT_ORDER':
                    $vpsResult = $this->handleVpsSelectOrder($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $vpsResult['reply'];
                    $adminAlert = $vpsResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'vps';
                    break;

                case 'WAITING_VPS_NEW_OR_LOOKUP':
                    $vpsResult = $this->handleVpsNewOrLookup($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $vpsResult['reply'];
                    $adminAlert = $vpsResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'vps';
                    break;

                case 'WAITING_VPS_PLAN_REGION':
                    $vpsResult = $this->handleVpsPlanRegionChoice($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $vpsResult['reply'];
                    $adminAlert = $vpsResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'vps';
                    break;

                case 'WAITING_SHOP_ORDER_REGION':
                    $shopResult = $this->handleShopOrderRegionChoice($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $shopResult['reply'];
                    $adminAlert = $shopResult['adminAlert'] ?? null;
                    $inquiryCategory = 'order';
                    $inquiryService = 'ecommerce';
                    break;

                case 'WAITING_PAYMENT_SERVICE_NAME':
                    $payResult = $this->handlePaymentServiceNameEntered($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $payResult['reply'];
                    $adminAlert = $payResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'service_rendered';
                    break;

                case 'WAITING_PAYMENT_AMOUNT':
                    $payResult = $this->handleCustomAmountEntered($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $payResult['reply'];
                    $adminAlert = $payResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'custom_payment';
                    break;

                case 'WAITING_CUSTOM_PAYMENT_REGION':
                    $payResult = $this->handleCustomPaymentRegionChoice($cleanPhone, $name, $msgTrimmed, $msgLower, $stateKey, $dataKey);
                    $reply = $payResult['reply'];
                    $adminAlert = $payResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'custom_payment';
                    break;

                case 'WAITING_PAYMENT_PHONE':
                    $phoneResult = $this->handlePaymentPhoneEntered($cleanPhone, $name, $msgTrimmed, $stateKey, $dataKey);
                    $reply = $phoneResult['reply'];
                    $adminAlert = $phoneResult['adminAlert'] ?? null;
                    $inquiryCategory = 'payment';
                    $inquiryService = 'phone_prompt';
                    break;

                case 'WAITING_IDEA':
                    Cache::forget($stateKey);
                    $inquiryCategory = 'idea';
                    $inquiryService = 'custom_idea';

                    $reply = "💡 *Thank you for sharing your idea!*\n\n"
                        . "Our senior engineering & product team has received your project concept. We will review the feasibility, architecture, and prepare a tailored roadmap for you.\n\n"
                        . "📞 One of our tech leads will reach out to you directly on this number within 24 hours.\n\n"
                        . "_Type *MENU* anytime to explore other services._";

                    $adminAlert = "💡 *NEW CLIENT PROJECT IDEA*\n"
                        . "\n"
                        . "👤 *Client:* " . ($name ?: 'Valued Client') . "\n"
                        . "📱 *Phone:* +{$cleanPhone} (" . ($country === 'UG' ? '🇺🇬 Uganda' : ($country === 'KE' ? '🇰🇪 Kenya' : '🌍 International')) . ")\n"
                        . "⏰ *Time:* " . now()->format('Y-m-d H:i') . "\n"
                        . "📝 *Idea Details:*\n\"{$msgTrimmed}\"\n"
                        . "\n"
                        . "👉 Reply to this client on WhatsApp: https://wa.me/{$cleanPhone}";
                    break;

                case 'WAITING_WEB_CHOICE':
                    $webResult = $this->handleWebPackageChoice($cleanPhone, $name, $msgTrimmed, $msgLower, $country, $stateKey, $dataKey);
                    $reply = $webResult['reply'];
                    $adminAlert = $webResult['adminAlert'] ?? null;
                    $inquiryCategory = 'order';
                    $inquiryService = 'web_development';
                    break;

                case 'WAITING_COMPLAINT':
                    Cache::forget($stateKey);
                    $inquiryCategory = 'complaint';
                    $inquiryService = 'support';

                    $ticketId = 'LX-' . rand(1000, 9999);
                    $reply = "🚨 *Complaint Logged — Ticket #{$ticketId}*\n\n"
                        . "We sincerely apologize for any inconvenience. Your issue has been escalated directly to management.\n\n"
                        . "Our technical support team is currently reviewing your case and will message or call you on this line promptly.\n\n"
                        . "_Type *MENU* to return to the main options._";

                    $adminAlert = "🚨 *URGENT CUSTOMER COMPLAINT*\n"
                        . "\n"
                        . "🎫 *Ticket ID:* #{$ticketId}\n"
                        . "👤 *Client:* " . ($name ?: 'Customer') . "\n"
                        . "📱 *Phone:* +{$cleanPhone} (" . ($country === 'UG' ? '🇺🇬 Uganda' : ($country === 'KE' ? '🇰🇪 Kenya' : '🌍 International')) . ")\n"
                        . "⏰ *Time:* " . now()->format('Y-m-d H:i') . "\n"
                        . "⚠️ *Issue Description:*\n\"{$msgTrimmed}\"\n"
                        . "\n"
                        . "👉 Resolve with client: https://wa.me/{$cleanPhone}";
                    break;

                case 'WAITING_SUPPORT':
                    Cache::forget($stateKey);
                    $inquiryCategory = 'support';
                    $inquiryService = 'support';

                    $reply = "🛠️ *Support Request Received*\n\n"
                        . "Thank you for reaching out to Luxenet Technical Support. A technical specialist has been notified and will assist you shortly on this chat.\n\n"
                        . "If this is a server or connectivity outage, our on-call engineers are already alerted.\n\n"
                        . "_Type *MENU* to view main options._";

                    $adminAlert = "🛠️ *NEW SUPPORT REQUEST*\n"
                        . "\n"
                        . "👤 *From:* " . ($name ?: 'Client') . " (+{$cleanPhone})\n"
                        . "📍 *Country:* " . ($country === 'UG' ? '🇺🇬 Uganda' : '🇰🇪 Kenya') . "\n"
                        . "💬 *Message:* \"{$msgTrimmed}\"\n"
                        . "👉 Open chat: https://wa.me/{$cleanPhone}";
                    break;

                default:
                    // Main Menu & Natural Language Intent Router
                    if ($msgTrimmed === '1') {
                        Cache::put($stateKey, 'WAITING_WEB_CHOICE', 1800);
                        $inquiryCategory = 'inquiry';
                        $inquiryService = 'web_development';
                        $reply = $this->buildWebAppPackagesMenu();

                    } elseif ($msgTrimmed === '2') {
                        $inquiryCategory = 'inquiry';
                        $inquiryService = 'vps';

                        // Put user directly into VPS plan / invoice selection so they can pick 1, 2, or 3 right in WhatsApp
                        Cache::put($stateKey, 'WAITING_VPS_NEW_OR_LOOKUP', 1800);
                        Cache::put($dataKey, ['region' => null], 1800);

                        $reply = "🚀 *LUXE Cloud VPS Hosting — Live Pricing*\n"
                            . "\n"
                            . "High-performance enterprise Cloud VPS with NVMe storage & 1Gbps uplink:\n\n"
                            . "1️⃣ *Starter Cloud VPS*\n"
                            . "   ⚙️ 2 vCPUs | 4GB RAM | 50GB NVMe\n"
                            . "   💰 *KES 1,200/mo* (🇰🇪 Kenya) | *UGX 38,000/mo* (🇺🇬 Uganda)\n\n"
                            . "2️⃣ *Pro Cloud VPS (Popular)*\n"
                            . "   ⚙️ 4 vCPUs | 8GB RAM | 100GB NVMe\n"
                            . "   💰 *KES 2,200/mo* (🇰🇪 Kenya) | *UGX 68,000/mo* (🇺🇬 Uganda)\n\n"
                            . "3️⃣ *Ultra Cloud VPS*\n"
                            . "   ⚙️ 8 vCPUs | 16GB RAM | 200GB NVMe\n"
                            . "   💰 *KES 4,500/mo* (🇰🇪 Kenya) | *UGX 130,000/mo* (🇺🇬 Uganda)\n"
                            . "\n"
                            . "👉 *Reply with 1, 2, or 3* to select a plan and get a direct payment prompt on your phone!\n"
                            . "👉 Or reply *PAY VPS* to scan & pay your existing VPS invoice.";

                    } elseif ($msgTrimmed === '3') {
                        $inquiryCategory = 'inquiry';
                        $inquiryService = 'hosting';

                        $reply = "🌐 *Web Hosting & Domain Services*\n\n"
                            . "Reliable, lightning-fast web hosting for your personal or company website:\n"
                            . "• 🔒 Free SSL Certificate included\n"
                            . "• 📧 Custom branded emails (e.g., info@yourcompany.co.ke / .ug)\n"
                            . "• ⚡ 99.9% Uptime guarantee with cPanel\n"
                            . "• 🌍 .co.ke, .ug, .com, .net, .org domain registration & renewal\n\n"
                            . "Reply with the domain name you want to register (e.g. *mycompany.com*), and we'll check availability for you!\n\n"
                            . "_Type *MENU* to return to the main menu._";

                    } elseif ($msgTrimmed === '4') {
                        Cache::put($stateKey, 'WAITING_SUPPORT', 1800);
                        $reply = "🛠️ *Luxenet Technical Support*\n\n"
                            . "How can we assist you today?\n"
                            . "Please type a brief description of your technical issue or question below, and our on-call engineer will assist you right away:";

                    } elseif ($msgTrimmed === '5') {
                        Cache::put($stateKey, 'WAITING_IDEA', 1800);
                        $reply = "💡 *Bring Your Idea To Life with Luxenet!*\n\n"
                            . "Have an innovative startup concept, business automation need, or software app in mind? *We execute it for you!*\n\n"
                            . "From UI/UX wireframing and MVP engineering to cloud deployment and marketing integration, we make your vision a reality.\n\n"
                            . "👇 *Please type a brief summary of your idea below:*\n"
                            . "_(e.g., 'I want an on-demand delivery app for pharmacy supplies in Nairobi/Kampala with mobile money')_";

                    } elseif ($msgTrimmed === '6') {
                        Cache::put($stateKey, 'WAITING_COMPLAINT', 1800);
                        $reply = "🚨 *Customer Complaints & Escalations*\n\n"
                            . "Your satisfaction is our priority. Please tell us what went wrong or describe your issue:\n\n"
                            . "👇 Type your complaint below and it will be forwarded directly to senior management for immediate resolution:";

                    } elseif ($msgTrimmed === '7') {
                        $payRes = $this->startCustomPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $country, $stateKey, $dataKey);
                        $reply = $payRes['reply'];
                        $adminAlert = $payRes['adminAlert'] ?? null;
                        $inquiryCategory = 'payment';
                        $inquiryService = 'custom_payment';

                    } elseif ($msgTrimmed === '8') {
                        $inquiryCategory = 'inquiry';
                        $inquiryService = 'ecommerce_store';
                        $reply = $this->handleEcommerceStore($country);

                    } else {
                        // Intelligent Natural Language answering for exact user questions
                        $nlpResult = $this->handleIntelligentInquiry($msgTrimmed, $msgLower, $cleanPhone, $country, $name);
                        $reply = $nlpResult['reply'];
                        $adminAlert = $nlpResult['adminAlert'] ?? null;
                        $inquiryCategory = $nlpResult['category'] ?? 'inquiry';
                    }
                    break;
            }
        }

        // Save interaction to database
        try {
            WhatsAppInquiry::create([
                'phone' => $cleanPhone,
                'name' => $name,
                'country' => $country,
                'category' => $inquiryCategory,
                'service' => $inquiryService,
                'message' => $msgTrimmed,
                'reply_sent' => $reply,
                'status' => 'forwarded_to_admin',
                'forwarded_to_admin' => true,
                'metadata' => [
                    'detected_country' => $country,
                    'timestamp' => now()->toIso8601String(),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error logging WhatsApp inquiry: ' . $e->getMessage());
        }

        // Forward important alerts/inquiries to the Admin WhatsApp number (+256763206676)
        // Guard against duplicate messages when the active chat or prompted phone is already the Admin number/LID
        $adminTarget = preg_replace('/[^0-9]/', '', (string) config('services.whatsapp.admin_number', env('ADMIN_WHATSAPP_NUMBER', '256763206676')));
        $isAdminRecipient = ($cleanPhone === $adminTarget)
            || ($cleanPhone === '109226017951841')
            || ($adminTarget !== '' && str_contains($reply, '+' . $adminTarget));

        if (!$isAdminRecipient && $adminAlert) {
            $this->notifyAdmin($adminAlert);
        }

        return [
            'reply' => $reply,
            'country' => $country,
            'category' => $inquiryCategory,
        ];
    }

    /**
     * Catalog of Website, WebApp & Software Development Packages (UGX 500,000 – UGX 1,500,000 | KES 16,667 – KES 50,000).
     */
    protected function getWebAppPackagesCatalog(): array
    {
        return [
            'a' => [
                'code'        => 'A',
                'name'        => 'Corporate & Business Website Package',
                'price_ugx'   => 500000,
                'price_kes'   => 16667,
                'description' => 'Custom modern UI/UX design matching your brand, Google SEO optimization, WhatsApp chat integration, lead capture forms, Free SSL & custom company emails.',
            ],
            '1' => [
                'code'        => 'A',
                'name'        => 'Corporate & Business Website Package',
                'price_ugx'   => 500000,
                'price_kes'   => 16667,
                'description' => 'Custom modern UI/UX design matching your brand, Google SEO optimization, WhatsApp chat integration, lead capture forms, Free SSL & custom company emails.',
            ],
            'b' => [
                'code'        => 'B',
                'name'        => 'E-Commerce Online Store WebApp Package',
                'price_ugx'   => 900000,
                'price_kes'   => 30000,
                'description' => 'Full online store with automated M-Pesa (Paystack) & MTN/Airtel Mobile Money (ioTec) checkout, product catalog, inventory management, and Admin sales dashboard.',
            ],
            '2' => [
                'code'        => 'B',
                'name'        => 'E-Commerce Online Store WebApp Package',
                'price_ugx'   => 900000,
                'price_kes'   => 30000,
                'description' => 'Full online store with automated M-Pesa (Paystack) & MTN/Airtel Mobile Money (ioTec) checkout, product catalog, inventory management, and Admin sales dashboard.',
            ],
            'c' => [
                'code'        => 'C',
                'name'        => 'Custom WebApp / SaaS & Portal Package',
                'price_ugx'   => 1200000,
                'price_kes'   => 40000,
                'description' => 'Scalable custom web application, POS, or multi-tenant SaaS portal built with Laravel/React/Node.js, role-based dashboards, automated billing & APIs.',
            ],
            '3' => [
                'code'        => 'C',
                'name'        => 'Custom WebApp / SaaS & Portal Package',
                'price_ugx'   => 1200000,
                'price_kes'   => 40000,
                'description' => 'Scalable custom web application, POS, or multi-tenant SaaS portal built with Laravel/React/Node.js, role-based dashboards, automated billing & APIs.',
            ],
            'd' => [
                'code'        => 'D',
                'name'        => 'Enterprise Full-Stack Web & Mobile App Suite',
                'price_ugx'   => 1500000,
                'price_kes'   => 50000,
                'description' => 'Complete enterprise software system with Android/iOS mobile app + cloud backend, payment gateway integration, analytics & dedicated engineering support.',
            ],
            '4' => [
                'code'        => 'D',
                'name'        => 'Enterprise Full-Stack Web & Mobile App Suite',
                'price_ugx'   => 1500000,
                'price_kes'   => 50000,
                'description' => 'Complete enterprise software system with Android/iOS mobile app + cloud backend, payment gateway integration, analytics & dedicated engineering support.',
            ],
        ];
    }

    /**
     * Build the interactive Website & WebApp Packages menu (Option 1) showing live prices from UGX 500k to 1.5M.
     */
    protected function buildWebAppPackagesMenu(): string
    {
        return "💻 *Website, WebApp & Software Development Packages*\n"
            . "\n"
            . "Choose the package you want below and pay directly here on WhatsApp:\n\n"
            . "*A)* 🏢 *Corporate & Business Website Package*\n"
            . "   📝 Custom UI/UX, Google SEO, Free SSL, Company Emails & WhatsApp Integration\n"
            . "   💰 *UGX 500,000* (🇺🇬 Uganda) | *KES 16,667* (🇰🇪 Kenya)\n\n"
            . "*B)* 🛒 *E-Commerce Online Store WebApp Package*\n"
            . "   📝 Full Store + Automated M-Pesa / MoMo Checkout, Inventory & Admin Dashboard\n"
            . "   💰 *UGX 900,000* (🇺🇬 Uganda) | *KES 30,000* (🇰🇪 Kenya)\n\n"
            . "*C)* 📱 *Custom WebApp / SaaS & Portal Package*\n"
            . "   📝 Custom Web Application, POS, Client Portal, Role Dashboards & APIs\n"
            . "   💰 *UGX 1,200,000* (🇺🇬 Uganda) | *KES 40,000* (🇰🇪 Kenya)\n\n"
            . "*D)* ⚙️ *Enterprise Full-Stack Web & Mobile App Suite*\n"
            . "   📝 Complete Android/iOS App + Web Platform, Cloud Backend & Full Automation\n"
            . "   💰 *UGX 1,500,000* (🇺🇬 Uganda) | *KES 50,000* (🇰🇪 Kenya)\n"
            . "\n"
            . "👉 *Reply with A, B, C, or D* to pick your WebApp package and receive a direct payment prompt on your phone!";
    }

    /**
     * Handle when a client picks which WebApp package (A, B, C, or D) they want in WAITING_WEB_CHOICE state.
     * Matches or creates the corresponding Product in shop_products and prompts KE (Paystack) vs UG (ioTec).
     */
    protected function handleWebPackageChoice(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $country, string $stateKey, string $dataKey): array
    {
        $catalog = $this->getWebAppPackagesCatalog();
        $explicitRegion = $this->extractExplicitRegion($msgLower);
        $cleanInput = strtolower(trim(preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh|momo|mpesa|m-pesa)\b/i', '', $msgLower)));

        $selectedPkg = $catalog[$cleanInput] ?? null;

        if (!$selectedPkg) {
            if (str_contains($msgLower, 'business') || str_contains($msgLower, 'corporate') || str_contains($msgLower, 'company') || str_contains($msgLower, '500')) {
                $selectedPkg = $catalog['a'];
            } elseif (str_contains($msgLower, 'commerce') || str_contains($msgLower, 'store') || str_contains($msgLower, 'shop') || str_contains($msgLower, '900')) {
                $selectedPkg = $catalog['b'];
            } elseif (str_contains($msgLower, 'saas') || str_contains($msgLower, 'portal') || str_contains($msgLower, 'pos') || str_contains($msgLower, 'webapp') || str_contains($msgLower, '1.2') || str_contains($msgLower, '1,200')) {
                $selectedPkg = $catalog['c'];
            } elseif (str_contains($msgLower, 'enterprise') || str_contains($msgLower, 'mobile') || str_contains($msgLower, 'full') || str_contains($msgLower, '1.5') || str_contains($msgLower, '1,500')) {
                $selectedPkg = $catalog['d'];
            }
        }

        if (!$selectedPkg) {
            return [
                'reply' => "⚠️ *Please pick one of our WebApp Packages (A, B, C, or D):*\n\n"
                    . "*A)* 🏢 Corporate & Business Website — *UGX 500,000* | *KES 16,667*\n"
                    . "*B)* 🛒 E-Commerce Online Store WebApp — *UGX 900,000* | *KES 30,000*\n"
                    . "*C)* 📱 Custom WebApp / SaaS & Portal — *UGX 1,200,000* | *KES 40,000*\n"
                    . "*D)* ⚙️ Enterprise Full-Stack Web & Mobile Suite — *UGX 1,500,000* | *KES 50,000*\n\n"
                    . "👉 *Reply A, B, C, or D to proceed* (or type *MENU* to cancel):",
                'adminAlert' => null,
            ];
        }

        // Ensure the WebApp package exists in shop_products so it integrates seamlessly with Shop Orders & Dashboard
        $product = Product::firstOrCreate(
            ['name' => $selectedPkg['name']],
            [
                'description'   => $selectedPkg['description'],
                'cost_price'    => round($selectedPkg['price_kes'] * 0.75),
                'selling_price' => $selectedPkg['price_kes'],
                'stock'         => 99,
            ]
        );

        $priceKes = (int) $selectedPkg['price_kes'];
        $priceUgx = (int) $selectedPkg['price_ugx'];

        if ($explicitRegion) {
            $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $explicitRegion);
            if ($enteredPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->dispatchProductOrderPayment($product, $cleanPhone, $enteredPhone, $name, $explicitRegion);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'shop_order',
                'region'       => $explicitRegion,
                'product_id'   => $product->id,
                'label'        => $product->name,
                'amount'       => ($explicitRegion === 'UG') ? $priceUgx : $priceKes,
            ]);
        }

        Cache::put($stateKey, 'WAITING_SHOP_ORDER_REGION', 1800);
        Cache::put($dataKey, [
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'price_kes'    => $priceKes,
            'price_ugx'    => $priceUgx,
        ], 1800);

        $reply = "💻 *{$selectedPkg['name']} Selected!*\n"
            . "\n"
            . "📝 *Includes:* {$selectedPkg['description']}\n"
            . "💰 *Uganda Price:* *UGX " . number_format($priceUgx) . "*\n"
            . "💰 *Kenya Price:* *KES " . number_format($priceKes) . "*\n"
            . "\n"
            . "Which country are you paying from so we can send the payment prompt directly to your phone?\n\n"
            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa Prompt (*KES " . number_format($priceKes) . "*)\n"
            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money Prompt (*UGX " . number_format($priceUgx) . "*)\n\n"
            . "👉 *Reply KE or UG to proceed!*";

        $adminAlert = "💻 *WEBAPP PACKAGE SELECTED ON WHATSAPP*\n"
            . "\n"
            . "👤 *Client:* " . ($name ?: 'Lead') . " (+{$cleanPhone})\n"
            . "📦 *Package:* {$selectedPkg['name']}\n"
            . "💰 *Price:* UGX " . number_format($priceUgx) . " / KES " . number_format($priceKes) . "\n"
            . "👉 Open chat: https://wa.me/{$cleanPhone}";

        return ['reply' => $reply, 'adminAlert' => $adminAlert];
    }

    /**
     * Show the full e-commerce store with all products, live prices in KES/UGX, stock, and direct in-WhatsApp BUY commands.
     */
    public function handleEcommerceStore(string $country, ?string $searchQuery = null): string
    {
        $flag = ($country === 'UG') ? '🇺🇬' : '🇰🇪';
        $rate = 30; // 1 KES = 30 UGX

        $query = Product::where('stock', '>', 0);
        if (!empty($searchQuery)) {
            $cleanQ = trim($searchQuery);
            $query->where(function ($q) use ($cleanQ) {
                $q->where('name', 'LIKE', "%{$cleanQ}%")
                    ->orWhere('description', 'LIKE', "%{$cleanQ}%");
            });
        }

        $products = $query->orderBy('selling_price', 'asc')->get();

        $text = "🛍️ *LUXE HARDWARE & TECH E-COMMERCE STORE* {$flag}\n";
        $text .= "\n";

        if ($products->isEmpty()) {
            $text .= "🔍 No products currently match \"{$searchQuery}\".\n\n";
            $text .= "👉 Reply *SHOP* to see all available products in stock!\n\n";
        } else {
            $text .= "📦 *Available Hardware & Gadgets (Live Pricing):*\n\n";
            foreach ($products as $idx => $prod) {
                $num = $idx + 1;
                $priceKes = (float) $prod->selling_price;
                $priceUgx = $priceKes * $rate;
                $stockDisplay = ($prod->stock > 0) ? "In Stock ({$prod->stock} units)" : "Out of Stock";

                $text .= "{$num}️⃣ *{$prod->name}*\n";
                $text .= "   💰 *Kenya (KE):* KES " . number_format($priceKes) . "\n";
                $text .= "   💰 *Uganda (UG):* UGX " . number_format($priceUgx) . "\n";
                $text .= "   📦 *Stock:* {$stockDisplay}\n";
                if ($prod->description) {
                    $text .= "   📝 " . Str::limit($prod->description, 75) . "\n";
                }
                $text .= "   👉 Reply *BUY {$num}* to pay right here on WhatsApp!\n\n";
            }
        }

        $text .= "\n";
        $text .= "🚚 *Fast Delivery:* Same-day in Nairobi & Kampala | Next-day across East Africa\n";
        $text .= "📲 *Instant Phone Payment:*\n";
        $text .= "• Reply *BUY 1*, *BUY 2*, etc. — we will show your price and ask if you are in *Uganda (ioTec MoMo)* or *Kenya (Paystack M-Pesa)* to prompt your phone directly!\n\n";
        $text .= "_Type *MENU* anytime to view all services._";

        return $text;
    }

    /**
     * Step 1 of Direct Product Order on WhatsApp (e.g. "BUY 1", "BUY MIKROTIK").
     * Shows the exact price in KES & UGX and prompts the user to select KE (Paystack) or UG (ioTec).
     */
    protected function handleDirectProductOrder(string $msgTrimmed, string $msgLower, string $cleanPhone, ?string $name, string $country, string $stateKey, string $dataKey): array
    {
        $cleanTarget = trim(preg_replace('/^(buy|order|purchase)\s+/i', '', $msgLower));

        // Strip trailing region tokens if the user typed e.g. "BUY 1 UG" or "BUY 2 KE"
        $explicitRegion = $this->extractExplicitRegion($cleanTarget);
        $cleanTargetWithoutRegion = trim(preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh|momo|mpesa|m-pesa)\b/i', '', $cleanTarget));
        if ($cleanTargetWithoutRegion !== '') {
            $cleanTarget = $cleanTargetWithoutRegion;
        }

        $product = null;
        if (is_numeric($cleanTarget)) {
            $index = (int) $cleanTarget;
            $all = Product::where('stock', '>', 0)->orderBy('selling_price', 'asc')->get();
            if ($index > 0 && $index <= $all->count()) {
                $product = $all->get($index - 1);
            }
        }

        if (!$product) {
            $product = Product::where('stock', '>', 0)
                ->where(function ($q) use ($cleanTarget) {
                    $q->where('name', 'LIKE', "%{$cleanTarget}%")
                        ->orWhere('description', 'LIKE', "%{$cleanTarget}%");
                })
                ->first();
        }

        if (!$product) {
            return [
                'reply' => "⚠️ *Product Not Found*\n\n"
                    . "We could not match \"{$cleanTarget}\" with an active store item.\n\n"
                    . "👉 Reply *SHOP* to view all available products and their numbers (e.g. *BUY 1*, *BUY 2*).",
                'adminAlert' => null,
            ];
        }

        $priceKes = (int) round((float) $product->selling_price);
        $priceUgx = (int) round($priceKes * 30);

        // If user already specified UG or KE in the same command (e.g. "BUY 1 UG"), ask for phone number (or dispatch if phone included)
        if ($explicitRegion) {
            $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $explicitRegion);
            if ($enteredPhone) {
                return $this->dispatchProductOrderPayment($product, $cleanPhone, $enteredPhone, $name, $explicitRegion);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'shop_order',
                'region'       => $explicitRegion,
                'product_id'   => $product->id,
                'label'        => $product->name,
                'amount'       => ($explicitRegion === 'UG') ? $priceUgx : $priceKes,
            ]);
        }

        // Otherwise show price and prompt Uganda (ioTec) vs Kenya (Paystack)
        Cache::put($stateKey, 'WAITING_SHOP_ORDER_REGION', 1800);
        Cache::put($dataKey, [
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'price_kes'    => $priceKes,
            'price_ugx'    => $priceUgx,
        ], 1800);

        $reply = "🛍️ *Confirm Your Order & Payment Gateway*\n"
            . "\n"
            . "📦 *Item:* {$product->name}\n"
            . "💰 *Kenya Price:* *KES " . number_format($priceKes) . "*\n"
            . "💰 *Uganda Price:* *UGX " . number_format($priceUgx) . "*\n"
            . "\n"
            . "Which country are you paying from so we can send the payment prompt directly to your phone?\n\n"
            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa Prompt (*KES " . number_format($priceKes) . "*)\n"
            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money Prompt (*UGX " . number_format($priceUgx) . "*)\n\n"
            . "👉 *Reply KE or UG to proceed!*";

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Step 2 of Direct Product Order: User replied KE or UG -> Ask for the phone number to be prompted.
     */
    protected function handleShopOrderRegionChoice(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        $cached = Cache::get($dataKey, []);
        $productId = $cached['product_id'] ?? null;
        $product = $productId ? Product::find($productId) : null;

        if (!$product) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return [
                'reply' => "⚠️ Your order session expired. Please reply *SHOP* and type *BUY 1* to try again.",
                'adminAlert' => null,
            ];
        }

        $region = $this->extractExplicitRegion($msgLower);
        if (!$region) {
            if ($msgTrimmed === '1') {
                $region = 'KE';
            } elseif ($msgTrimmed === '2') {
                $region = 'UG';
            }
        }

        if (!$region) {
            return [
                'reply' => "⚠️ *Please choose your payment country:*\n\n"
                    . "👉 Reply *KE* for Kenya (Paystack M-Pesa — *KES " . number_format($cached['price_kes'] ?? 0) . "*)\n"
                    . "👉 Reply *UG* for Uganda (ioTec Mobile Money — *UGX " . number_format($cached['price_ugx'] ?? 0) . "*)\n\n"
                    . "_Type *MENU* to cancel._",
                'adminAlert' => null,
            ];
        }

        $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $region);
        if ($enteredPhone) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return $this->dispatchProductOrderPayment($product, $cleanPhone, $enteredPhone, $name, $region);
        }

        $priceKes = (int) round((float) $product->selling_price);
        $priceUgx = (int) round($priceKes * 30);

        return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
            'payment_type' => 'shop_order',
            'region'       => $region,
            'product_id'   => $product->id,
            'label'        => $product->name,
            'amount'       => ($region === 'UG') ? $priceUgx : $priceKes,
        ]);
    }

    /**
     * Execute the in-WhatsApp payment prompt for an E-Commerce Product Order and record it for the Admin Dashboard.
     */
    protected function dispatchProductOrderPayment(Product $product, string $cleanPhone, string $paymentPhone, ?string $name, string $region): array
    {
        $priceKes = (int) round((float) $product->selling_price);
        $priceUgx = (int) round($priceKes * 30);
        $amount = ($region === 'UG') ? $priceUgx : $priceKes;
        $currency = ($region === 'UG') ? 'UGX' : 'KES';
        $gateway = ($region === 'UG') ? 'iotech' : 'paystack';
        $reference = 'ORD_' . strtoupper(Str::random(6)) . '_' . time();
        $email = "wa-{$cleanPhone}@luxenetworks.co.ke";

        $orderId = 0;
        try {
            $order = Order::create([
                'user_id'            => null,
                'total_amount'       => $amount,
                'currency'           => $currency,
                'status'             => 'pending',
                'paystack_reference' => $reference,
                'payment_reference'  => $reference,
                'payment_provider'   => $gateway,
                'phone'              => $paymentPhone,
                'email'              => $email,
                'customer_name'      => $name ?: 'WhatsApp Customer',
                'notes'              => "WhatsApp Direct Order: {$product->name} (Qty: 1)",
            ]);
            $orderId = $order->id;

            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'unit_price'   => $amount,
                'quantity'     => 1,
                'total_price'  => $amount,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error creating WhatsApp shop order: ' . $e->getMessage());
        }

        // Record in WhatsAppPayment table so it appears on the Admin Dashboard immediately
        $this->recordWhatsAppPayment([
            'reference'     => $reference,
            'phone'         => $paymentPhone,
            'customer_name' => $name ?: 'WhatsApp Customer',
            'email'         => $email,
            'country'       => $region,
            'currency'      => $currency,
            'amount'        => $amount,
            'gateway'       => $gateway,
            'purpose'       => "Shop Order: {$product->name}",
            'status'        => 'pending',
            'metadata'      => [
                'order_id'     => $orderId,
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'chat_phone'   => $cleanPhone,
            ],
        ]);

        $paywallUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/pay/' . urlencode($reference);

        if ($region === 'UG') {
            $res = $this->initializeIotechPayment($paymentPhone, $priceUgx, $reference, $email, $name ?: 'LUXE Customer', $orderId);
            $payerLine = !empty($res['payer_name']) ? "👤 *Verified Account:* {$res['payer_name']}" . (!empty($res['vendor']) ? " ({$res['vendor']})" : "") . "\n" : "";

            if (!empty($res['gateway_failed'])) {
                $reason = $res['status_message'] ?? 'Insufficient balance or declined by Mobile Money network';
                $reply = "⚠️ *Mobile Money Network Notice* 🇺🇬\n"
                    . "\n"
                    . "📦 *Product:* {$product->name}\n"
                    . "💰 *Amount:* *UGX " . number_format($priceUgx) . "*\n"
                    . "📱 *Phone Called:* +{$paymentPhone}\n"
                    . $payerLine
                    . "❌ *Network Status:* *{$reason}*\n"
                    . "🔖 *Order Ref:* `{$reference}`\n"
                    . "\n"
                    . "💡 *Why didn't the PIN popup appear?*\n"
                    . "MTN / Airtel checks your wallet balance before displaying the USSD PIN prompt. Please top up your line or use another number:\n\n"
                    . "📲 *Tap to Retry / Change Number in Semi-Webview:*\n{$paywallUrl}";
            } else {
                $reply = "📲 *Payment Prompt Sent to Your Phone!* 🇺🇬\n"
                    . "\n"
                    . "📦 *Product:* {$product->name}\n"
                    . "💰 *Amount to Pay:* *UGX " . number_format($priceUgx) . "*\n"
                    . "📍 *Gateway:* ioTec Pay (MTN / Airtel Mobile Money)\n"
                    . "📱 *Phone Prompted:* +{$paymentPhone}\n"
                    . $payerLine
                    . "🔖 *Order Ref:* `{$reference}`\n"
                    . "\n"
                    . "✅ *Next Step (Stay in WhatsApp):*\n"
                    . "1. Check your phone screen now for the *MTN / Airtel Mobile Money USSD PIN popup*.\n"
                    . "2. Enter your Mobile Money PIN to approve *UGX " . number_format($priceUgx) . "*.\n"
                    . "3. Reply *PAID* here on WhatsApp once you enter your PIN to get your instant receipt!\n\n"
                    . "📲 _Didn't see the popup? Tap here to trigger the prompt in our instant Semi-Webview:_\n{$paywallUrl}";
            }

            $adminAlert = "🛍️ *NEW WHATSAPP PRODUCT ORDER (UGX / ioTec)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$paymentPhone})\n"
                . "📦 *Item:* {$product->name}\n"
                . "💰 *Amount:* UGX " . number_format($priceUgx) . "\n"
                . "🔖 *Ref:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        } else {
            $res = $this->initializePaystackCheckout($email, $priceKes, $reference, $paymentPhone, $product->name, $orderId);
            $stkLine = !empty($res['account_reference']) ? "📡 *Safaricom STK ID:* `{$res['account_reference']}`\n" : "";

            $reply = "📲 *M-Pesa Payment Prompt Sent to Your Phone!* 🇰🇪\n"
                . "\n"
                . "📦 *Product:* {$product->name}\n"
                . "💰 *Amount to Pay:* *KES " . number_format($priceKes) . "*\n"
                . "📍 *Gateway:* Paystack (Safaricom M-Pesa)\n"
                . "📱 *Phone Prompted:* +{$paymentPhone}\n"
                . $stkLine
                . "🔖 *Order Ref:* `{$reference}`\n"
                . "\n"
                . "✅ *Next Step (Stay in WhatsApp):*\n"
                . "1. Look at your phone screen now for the *Safaricom M-Pesa STK PIN prompt*.\n"
                . "2. Enter your M-Pesa PIN to authorize *KES " . number_format($priceKes) . "*.\n"
                . "3. Reply *PAID* here on WhatsApp once you enter your PIN to get your instant receipt!\n\n"
                . "📲 _Didn't see the STK popup? Tap here to prompt or pay via our instant Semi-Webview:_\n{$paywallUrl}";

            $adminAlert = "🛍️ *NEW WHATSAPP PRODUCT ORDER (KES / Paystack)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$paymentPhone})\n"
                . "📦 *Item:* {$product->name}\n"
                . "💰 *Amount:* KES " . number_format($priceKes) . "\n"
                . "🔖 *Ref:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        }
    }

    /**
     * Start the Service Rendered / Custom Payment Flow on WhatsApp ("7", "PAY", "PAY FOR NETWORK INSTALLATION", "PAY 50000 UG").
     * Prompts the client to write the service rendered, then the amount and country (KE or UG).
     */
    protected function startCustomPaymentFlow(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $country, string $stateKey, string $dataKey): array
    {
        // Strip leading "pay" / "pay for" / "payment for"
        $stripped = trim(preg_replace('/^(make\s+a?\s*payment|payment|pay)\s*(for\s*)?/i', '', $msgTrimmed));

        if ($msgTrimmed !== '7' && $stripped !== '') {
            $explicitRegion = $this->extractExplicitRegion($stripped);
            $withoutRegion = trim(preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh|momo|mpesa|m-pesa|in\s+ug|in\s+ke|in\s+ugx|in\s+kes)\b/i', '', $stripped));

            // Case A: User provided both a service name AND an amount (e.g. "Pay MikroTik configuration 50000 UG" or "Network setup 3500 KE")
            if (preg_match('/^(.*?)\s+([0-9][0-9,]*(\.[0-9]+)?)$/i', $withoutRegion, $matches) && trim($matches[1]) !== '') {
                $serviceName = ucfirst(trim($matches[1], " -–:"));
                $amount = (float) str_replace(',', '', $matches[2]);
                if ($amount > 0) {
                    if ($explicitRegion) {
                        return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                            'payment_type' => 'custom_amount',
                            'region'       => $explicitRegion,
                            'amount'       => $amount,
                            'label'        => $serviceName,
                        ]);
                    }

                    Cache::put($stateKey, 'WAITING_CUSTOM_PAYMENT_REGION', 1800);
                    Cache::put($dataKey, ['amount' => $amount, 'service_name' => $serviceName], 1800);

                    return [
                        'reply' => "💳 *Confirm Your Payment Country*\n"
                            . "\n"
                            . "🛠️ *Service Rendered:* {$serviceName}\n"
                            . "💰 *Amount Entered:* *" . number_format($amount) . "*\n"
                            . "\n"
                            . "Are you paying in *Kenya (KES)* or *Uganda (UGX)* so we can prompt your phone directly?\n\n"
                            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa (*KES " . number_format($amount) . "*)\n"
                            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money (*UGX " . number_format($amount) . "*)\n\n"
                            . "👉 *Reply KE or UG to proceed:*",
                        'adminAlert' => null,
                    ];
                }
            }

            // Case B: User only typed a numeric amount (e.g. "PAY 5000" or "PAY 50000 UG") -> Ask them what service it is for or proceed
            if (preg_match('/^([0-9][0-9,]*(\.[0-9]+)?)$/', $withoutRegion, $matches)) {
                $amount = (float) str_replace(',', '', $matches[1]);
                if ($amount > 0) {
                    $serviceName = 'Service Rendered';
                    if ($explicitRegion) {
                        return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                            'payment_type' => 'custom_amount',
                            'region'       => $explicitRegion,
                            'amount'       => $amount,
                            'label'        => $serviceName,
                        ]);
                    }

                    Cache::put($stateKey, 'WAITING_CUSTOM_PAYMENT_REGION', 1800);
                    Cache::put($dataKey, ['amount' => $amount, 'service_name' => $serviceName], 1800);

                    return [
                        'reply' => "💳 *Confirm Your Payment Country*\n"
                            . "\n"
                            . "💰 *Amount Entered:* *" . number_format($amount) . "*\n"
                            . "\n"
                            . "Which country are you paying from so we can prompt your phone directly?\n\n"
                            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa (*KES " . number_format($amount) . "*)\n"
                            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money (*UGX " . number_format($amount) . "*)\n\n"
                            . "👉 *Reply KE or UG to proceed:*",
                        'adminAlert' => null,
                    ];
                }
            }

            // Case C: User typed the service name without an amount (e.g. "Pay for MikroTik Router Setup") -> Ask for the amount in KE or UG!
            if (strlen($withoutRegion) >= 2 && !is_numeric($withoutRegion)) {
                $serviceName = ucfirst($withoutRegion);
                Cache::put($stateKey, 'WAITING_PAYMENT_AMOUNT', 1800);
                Cache::put($dataKey, [
                    'service_name' => $serviceName,
                    'region'       => $explicitRegion,
                ], 1800);

                return [
                    'reply' => "🛠️ *Service Selected:* *{$serviceName}*\n"
                        . "\n"
                        . "How much would you love to pay for *{$serviceName}*, and in which currency (*KE / KES* or *UG / UGX*)?\n\n"
                        . "👇 *Please type the amount and country below:*\n"
                        . "_(e.g., *5000 KE* for Kenya M-Pesa or *150000 UG* for Uganda Mobile Money)_",
                    'adminAlert' => null,
                ];
            }
        }

        // Default Step 1: Ask the client to write the service rendered they are paying for
        Cache::put($stateKey, 'WAITING_PAYMENT_SERVICE_NAME', 1800);
        Cache::forget($dataKey);

        $reply = "💳 *Pay for a Service Rendered — Luxenetworks*\n"
            . "\n"
            . "We appreciate your business! You can settle payment for any service rendered right here on WhatsApp via *Paystack M-Pesa (Kenya)* or *ioTec Mobile Money (Uganda)*.\n\n"
            . "👇 *First, please write the name or description of the service you are paying for:*\n"
            . "_(e.g., 'MikroTik Hotspot Configuration', 'Website Maintenance', 'Network Installation', or 'Consultation')_";

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Step 2 of Service Rendered Payment: Client wrote the service name (or typed both service name & amount).
     */
    protected function handlePaymentServiceNameEntered(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        if ($this->isVpsPaymentRequest($msgLower)) {
            Cache::forget($stateKey);
            return $this->startVpsPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $this->detectCountry($cleanPhone), $stateKey, $dataKey);
        }

        $explicitRegion = $this->extractExplicitRegion($msgLower);
        $withoutRegion = trim(preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh|momo|mpesa|m-pesa|in\s+ug|in\s+ke|in\s+ugx|in\s+kes)\b/i', '', $msgTrimmed));

        // Check if the client wrote both the service AND the amount in one message (e.g. "Network Setup 100000 UG")
        if (preg_match('/^(.*?)\s+([0-9][0-9,]*(\.[0-9]+)?)$/i', $withoutRegion, $matches) && trim($matches[1]) !== '') {
            $serviceName = ucfirst(trim($matches[1], " -–:"));
            $amount = (float) str_replace(',', '', $matches[2]);
            if ($amount > 0) {
                if ($explicitRegion) {
                    return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                        'payment_type' => 'custom_amount',
                        'region'       => $explicitRegion,
                        'amount'       => $amount,
                        'label'        => $serviceName,
                    ]);
                }

                Cache::put($stateKey, 'WAITING_CUSTOM_PAYMENT_REGION', 1800);
                Cache::put($dataKey, ['amount' => $amount, 'service_name' => $serviceName], 1800);

                return [
                    'reply' => "💳 *Confirm Your Payment Country*\n"
                        . "\n"
                        . "🛠️ *Service Rendered:* {$serviceName}\n"
                        . "💰 *Amount to Pay:* *" . number_format($amount) . "*\n"
                        . "\n"
                        . "Are you paying in *Kenya (KE)* or *Uganda (UG)*?\n\n"
                        . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa STK Push (*KES " . number_format($amount) . "*)\n"
                        . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money Prompt (*UGX " . number_format($amount) . "*)\n\n"
                        . "👉 *Reply KE or UG to proceed!*",
                    'adminAlert' => null,
                ];
            }
        }

        // If the client typed only a number right away, treat it as the amount for "Service Rendered"
        if (preg_match('/^[0-9,]+(\.[0-9]+)?$/', $withoutRegion)) {
            $amount = (float) str_replace(',', '', $withoutRegion);
            if ($amount > 0) {
                $serviceName = 'Service Rendered';
                if ($explicitRegion) {
                    return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                        'payment_type' => 'custom_amount',
                        'region'       => $explicitRegion,
                        'amount'       => $amount,
                        'label'        => $serviceName,
                    ]);
                }

                Cache::put($stateKey, 'WAITING_CUSTOM_PAYMENT_REGION', 1800);
                Cache::put($dataKey, ['amount' => $amount, 'service_name' => $serviceName], 1800);

                return [
                    'reply' => "💳 *Confirm Your Payment Country*\n"
                        . "\n"
                        . "🛠️ *Service:* {$serviceName}\n"
                        . "💰 *Amount to Pay:* *" . number_format($amount) . "*\n"
                        . "\n"
                        . "Which country are you paying from?\n\n"
                        . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa (*KES " . number_format($amount) . "*)\n"
                        . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money (*UGX " . number_format($amount) . "*)\n\n"
                        . "👉 *Reply KE or UG to proceed!*",
                    'adminAlert' => null,
                ];
            }
        }

        $serviceName = ucfirst(trim($msgTrimmed));
        Cache::put($stateKey, 'WAITING_PAYMENT_AMOUNT', 1800);
        Cache::put($dataKey, [
            'service_name' => $serviceName,
            'region'       => $explicitRegion,
        ], 1800);

        $reply = "🛠️ *Service Noted:* *{$serviceName}*\n"
            . "\n"
            . "Now, please enter the *amount* you are paying and whether it is in *KE (Kenya Shillings)* or *UG (Uganda Shillings)*:\n\n"
            . "👇 *Type the amount below (e.g. '5000 KE' or '150000 UG'):*";

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Handle when user enters a custom amount in WAITING_PAYMENT_AMOUNT state.
     */
    protected function handleCustomAmountEntered(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        if ($this->isVpsPaymentRequest($msgLower)) {
            Cache::forget($stateKey);
            return $this->startVpsPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $this->detectCountry($cleanPhone), $stateKey, $dataKey);
        }

        $cached = Cache::get($dataKey, []);
        $serviceName = $cached['service_name'] ?? 'Service Rendered';

        $amount = (float) preg_replace('/[^0-9.]/', '', $msgTrimmed);
        if ($amount <= 0) {
            return [
                'reply' => "⚠️ Please enter a valid numeric amount for *{$serviceName}* (e.g., *5000 KE* or *150000 UG*), or type *MENU* to cancel.",
                'adminAlert' => null,
            ];
        }

        $explicitRegion = $this->extractExplicitRegion($msgLower) ?: ($cached['region'] ?? null);
        if ($explicitRegion) {
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'custom_amount',
                'region'       => $explicitRegion,
                'amount'       => $amount,
                'label'        => $serviceName,
            ]);
        }

        Cache::put($stateKey, 'WAITING_CUSTOM_PAYMENT_REGION', 1800);
        Cache::put($dataKey, ['amount' => $amount, 'service_name' => $serviceName], 1800);

        $reply = "💳 *Confirm Your Payment Country*\n"
            . "\n"
            . "🛠️ *Service Rendered:* {$serviceName}\n"
            . "💰 *Amount to Pay:* *" . number_format($amount) . "*\n"
            . "\n"
            . "Which country/currency are you paying in?\n\n"
            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa STK Push (*KES " . number_format($amount) . "*)\n"
            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money USSD Push (*UGX " . number_format($amount) . "*)\n\n"
            . "👉 *Reply KE or UG to proceed!*";

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Handle when user chooses KE or UG for a custom payment amount -> Ask for phone number to prompt.
     */
    protected function handleCustomPaymentRegionChoice(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        $cached = Cache::get($dataKey, []);
        $amount = (float) ($cached['amount'] ?? 0);
        $serviceName = $cached['service_name'] ?? 'Service Rendered';

        if ($amount <= 0) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return [
                'reply' => "⚠️ Payment session expired. Reply *7* or *PAY* to start again.",
                'adminAlert' => null,
            ];
        }

        $region = $this->extractExplicitRegion($msgLower);
        if (!$region) {
            if ($msgTrimmed === '1') {
                $region = 'KE';
            } elseif ($msgTrimmed === '2') {
                $region = 'UG';
            }
        }

        if (!$region) {
            return [
                'reply' => "⚠️ *Please select your payment country for {$serviceName}:*\n\n"
                    . "👉 Reply *KE* for Kenya (Paystack M-Pesa — *KES " . number_format($amount) . "*)\n"
                    . "👉 Reply *UG* for Uganda (ioTec Mobile Money — *UGX " . number_format($amount) . "*)\n\n"
                    . "_Type *MENU* to cancel._",
                'adminAlert' => null,
            ];
        }

        $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $region);
        if ($enteredPhone) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return $this->dispatchCustomWhatsAppPayment($cleanPhone, $enteredPhone, $name, $amount, $region, $serviceName);
        }

        return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
            'payment_type' => 'custom_amount',
            'region'       => $region,
            'amount'       => $amount,
            'label'        => $serviceName,
        ]);
    }

    /**
     * Dispatch a custom/service-rendered payment via ioTec (UG) or Paystack (KE) directly to the user's phone.
     */
    protected function dispatchCustomWhatsAppPayment(string $cleanPhone, string $paymentPhone, ?string $name, float $amount, string $region, string $serviceLabel = 'Service Rendered'): array
    {
        $reference = 'WA_' . strtoupper(Str::random(6)) . '_' . time();
        $currency = ($region === 'UG') ? 'UGX' : 'KES';
        $gateway = ($region === 'UG') ? 'iotech' : 'paystack';
        $email = "wa-{$cleanPhone}@luxenetworks.co.ke";
        $intAmount = (int) round($amount);
        if ($region === 'UG' && $intAmount < 500) {
            $intAmount = 500;
        }
        $purposeText = !empty($serviceLabel) && $serviceLabel !== 'Direct WhatsApp Payment'
            ? "Service: {$serviceLabel}"
            : 'Service Rendered';
        $paywallUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/pay/' . urlencode($reference);

        $this->recordWhatsAppPayment([
            'reference'     => $reference,
            'phone'         => $paymentPhone,
            'customer_name' => $name ?: 'WhatsApp Customer',
            'email'         => $email,
            'country'       => $region,
            'currency'      => $currency,
            'amount'        => $intAmount,
            'gateway'       => $gateway,
            'purpose'       => $purposeText,
            'status'        => 'pending',
            'metadata'      => [
                'chat_phone'   => $cleanPhone,
                'service_name' => $serviceLabel,
                'initiated'    => now()->toIso8601String(),
            ],
        ]);

        if ($region === 'UG') {
            $res = $this->initializeIotechPayment($paymentPhone, $intAmount, $reference, $email, $name ?: 'LUXE Customer', 0);
            $payerLine = !empty($res['payer_name']) ? "👤 *Verified Account:* {$res['payer_name']}" . (!empty($res['vendor']) ? " ({$res['vendor']})" : "") . "\n" : "";

            if (!empty($res['gateway_failed'])) {
                $reason = $res['status_message'] ?? 'Insufficient balance or declined by Mobile Money network';
                $reply = "⚠️ *Mobile Money Network Notice* 🇺🇬\n"
                    . "\n"
                    . "🛠️ *Service:* {$serviceLabel}\n"
                    . "💰 *Amount:* *UGX " . number_format($intAmount) . "*\n"
                    . "📱 *Phone Called:* +{$paymentPhone}\n"
                    . $payerLine
                    . "❌ *Network Status:* *{$reason}*\n"
                    . "🔖 *Reference:* `{$reference}`\n"
                    . "\n"
                    . "💡 *Why didn't the PIN popup appear?*\n"
                    . "MTN / Airtel checks your wallet balance before displaying the USSD PIN prompt. Please top up your line or use another number:\n\n"
                    . "📲 *Tap to Retry / Change Number in Semi-Webview:*\n{$paywallUrl}";
            } else {
                $reply = "📲 *Mobile Money Prompt Sent to Your Phone!* 🇺🇬\n"
                    . "\n"
                    . "🛠️ *Service:* {$serviceLabel}\n"
                    . "💰 *Amount:* *UGX " . number_format($intAmount) . "*\n"
                    . "📍 *Gateway:* ioTec Pay (MTN / Airtel Mobile Money)\n"
                    . "📱 *Phone Prompted:* +{$paymentPhone}\n"
                    . $payerLine
                    . "🔖 *Reference:* `{$reference}`\n"
                    . "\n"
                    . "✅ *Next Step (Stay in WhatsApp):*\n"
                    . "1. Look at your phone screen now for the *MTN / Airtel USSD PIN prompt*.\n"
                    . "2. Enter your Mobile Money PIN to complete payment.\n"
                    . "3. We will automatically send your official receipt here on WhatsApp (or reply *PAID* once done)!\n\n"
                    . "📲 _Didn't see the popup? Tap here to trigger the prompt in our instant Semi-Webview:_\n{$paywallUrl}";
            }

            $adminAlert = "💳 *SERVICE PAYMENT PROMPT SENT (UGX / ioTec)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$paymentPhone})\n"
                . "🛠️ *Service:* {$serviceLabel}\n"
                . "💰 *Amount:* UGX " . number_format($intAmount) . "\n"
                . "🔖 *Ref:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        } else {
            $res = $this->initializePaystackCheckout($email, $intAmount, $reference, $paymentPhone, $purposeText, 0);
            $stkLine = !empty($res['account_reference']) ? "📡 *Safaricom STK ID:* `{$res['account_reference']}`\n" : "";

            $reply = "📲 *M-Pesa STK Prompt Sent to Your Phone!* 🇰🇪\n"
                . "\n"
                . "🛠️ *Service:* {$serviceLabel}\n"
                . "💰 *Amount:* *KES " . number_format($intAmount) . "*\n"
                . "📍 *Gateway:* Paystack (Safaricom M-Pesa)\n"
                . "📱 *Phone Prompted:* +{$paymentPhone}\n"
                . $stkLine
                . "🔖 *Reference:* `{$reference}`\n"
                . "\n"
                . "✅ *Next Step (Stay in WhatsApp):*\n"
                . "1. Look at your phone screen now for the *Safaricom M-Pesa STK PIN prompt*.\n"
                . "2. Enter your M-Pesa PIN to authorize *KES " . number_format($intAmount) . "*.\n"
                . "3. We will automatically send your official M-Pesa receipt code here on WhatsApp (or reply *PAID* once done)!\n\n"
                . "📲 _Didn't see the STK popup? Tap here to prompt or pay via our instant Semi-Webview:_\n{$paywallUrl}";

            $adminAlert = "💳 *SERVICE PAYMENT PROMPT SENT (KES / Paystack)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$paymentPhone})\n"
                . "🛠️ *Service:* {$serviceLabel}\n"
                . "💰 *Amount:* KES " . number_format($intAmount) . "\n"
                . "🔖 *Ref:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        }
    }

    /**
     * Start the VPS payment flow:
     * Shows the client the exact VPS price first (for existing order or available plans)
     * and prompts them to select Uganda (UG - ioTec) or Kenya (KE - Paystack).
     */
    protected function startVpsPaymentFlow(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $detectedCountry, string $stateKey, string $dataKey): array
    {
        $explicitRegion = $this->extractExplicitRegion($msgLower);

        // Scan if the user already has a pending VPS order or invoice
        $scan = $this->scanVpsOrdersAndInvoices($cleanPhone, null);
        $vpsOrders = $scan['vps_orders'];
        $invoices = $scan['invoices'];
        $totalFound = $vpsOrders->count() + $invoices->count();

        if ($explicitRegion) {
            Cache::put($dataKey, ['region' => $explicitRegion], 1800);
            return $this->scanAndProcessVpsPayment($cleanPhone, $name, $explicitRegion, null, $stateKey, $dataKey);
        }

        // If the client already has 1 pending VPS order, show its exact KES & UGX price right away and ask KE or UG!
        if ($vpsOrders->count() === 1 && $invoices->isEmpty()) {
            $order = $vpsOrders->first();
            $kesPrice = ($order->currency === 'KES' && $order->total_price > 100)
                ? (int) $order->total_price
                : $this->usdToKes((float) $order->total_price);
            $ugxPrice = ($order->currency === 'UGX' && $order->total_price > 1000)
                ? (int) $order->total_price
                : $this->usdToUgx((float) $order->total_price);

            Cache::put($stateKey, 'WAITING_VPS_REGION', 1800);
            Cache::put($dataKey, ['default_country' => $detectedCountry], 1800);

            $reply = "🖥️ *VPS Invoice Found — Confirm Payment Country*\n"
                . "\n"
                . "🖥️ *Server:* `{$order->hostname}` ({$order->plan_name})\n"
                . "⚙️ *Specs:* {$order->vcpus} vCPUs | {$order->ram_gb}GB RAM | {$order->storage_gb}GB NVMe\n"
                . "💰 *Price (Kenya):* *KES " . number_format($kesPrice) . "*\n"
                . "💰 *Price (Uganda):* *UGX " . number_format($ugxPrice) . "*\n"
                . "\n"
                . "Which country are you paying from so we can prompt your phone directly?\n\n"
                . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa (*KES " . number_format($kesPrice) . "*)\n"
                . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money (*UGX " . number_format($ugxPrice) . "*)\n\n"
                . "👉 *Reply KE or UG to receive the PIN prompt on your phone!*";

            return ['reply' => $reply, 'adminAlert' => null];
        }

        // Show all VPS plan prices clearly and ask KE or UG (or plan number)
        Cache::put($stateKey, 'WAITING_VPS_REGION', 1800);
        Cache::put($dataKey, ['default_country' => $detectedCountry], 1800);

        $reply = "🖥️ *LUXE Cloud VPS — Pricing & Instant WhatsApp Payment*\n"
            . "\n"
            . "📦 *Our Cloud VPS Plans & Prices:*\n"
            . "• *Starter VPS* (2 vCPU, 4GB RAM, 50GB NVMe): *KES 1,200* | *UGX 38,000*\n"
            . "• *Pro VPS* (4 vCPU, 8GB RAM, 100GB NVMe): *KES 2,200* | *UGX 68,000*\n"
            . "• *Ultra VPS* (8 vCPU, 16GB RAM, 200GB NVMe): *KES 4,500* | *UGX 130,000*\n"
            . "\n"
            . "Which country are you paying from so we can use the right payment gateway?\n\n"
            . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack (Safaricom M-Pesa PIN Prompt)\n"
            . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Pay (MTN / Airtel Mobile Money Prompt)\n\n"
            . "👉 *Reply KE or UG to proceed:*";

        return [
            'reply' => $reply,
            'adminAlert' => null,
        ];
    }

    /**
     * Handle the user's region choice (KE or UG) when paying for a VPS.
     */
    protected function handleVpsRegionChoice(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $detectedCountry, string $stateKey, string $dataKey): array
    {
        $region = $this->extractExplicitRegion($msgLower);
        $searchQuery = null;

        if (!$region) {
            if ($msgTrimmed === '1') {
                $region = 'KE';
            } elseif ($msgTrimmed === '2') {
                $region = 'UG';
            } elseif (str_contains($msgLower, 'vps') || str_contains($msgLower, 'lux') || str_contains($msgLower, '.') || str_contains($msgLower, '@')) {
                $region = ($detectedCountry === 'UG') ? 'UG' : 'KE';
                $searchQuery = $msgTrimmed;
            } else {
                return [
                    'reply' => "⚠️ *Please select your payment country:*\n\n"
                        . "👉 Reply *KE* for Kenya (Paystack M-Pesa / KES)\n"
                        . "👉 Reply *UG* for Uganda (ioTec Mobile Money / UGX)\n\n"
                        . "_Type *MENU* to cancel._",
                    'adminAlert' => null,
                ];
            }
        }

        $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $region);
        Cache::put($dataKey, ['region' => $region, 'payment_phone' => $enteredPhone], 1800);

        return $this->scanAndProcessVpsPayment($cleanPhone, $name, $region, $searchQuery, $stateKey, $dataKey, $enteredPhone);
    }

    /**
     * Scan database for existing VPS orders & invoices, and proceed with payment initialization.
     */
    protected function scanAndProcessVpsPayment(string $cleanPhone, ?string $name, string $region, ?string $searchQuery, string $stateKey, string $dataKey, ?string $paymentPhone = null): array
    {
        $scan = $this->scanVpsOrdersAndInvoices($cleanPhone, $searchQuery);
        $vpsOrders = $scan['vps_orders'];
        $invoices = $scan['invoices'];

        $totalFound = $vpsOrders->count() + $invoices->count();

        // ── SCENARIO 1: Exactly 1 VPS Order Found ──────────────────────────────
        if ($vpsOrders->count() === 1 && $invoices->isEmpty()) {
            $order = $vpsOrders->first();
            if ($paymentPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->dispatchVpsOrderPayment($order, $cleanPhone, $name, $region, $paymentPhone);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'vps_order',
                'region'       => $region,
                'vps_order_id' => $order->id,
                'label'        => "{$order->plan_name} ({$order->hostname})",
                'amount'       => $this->getVpsPriceForRegion($order, $region),
            ]);
        }

        // ── SCENARIO 2: Exactly 1 Invoice Found ────────────────────────────────
        if ($invoices->count() === 1 && $vpsOrders->isEmpty()) {
            $invoice = $invoices->first();
            $due = (float) ($invoice->total_amount - $invoice->paid_amount);
            $amount = ($region === 'UG')
                ? (($invoice->currency === 'UGX') ? (int) $due : (int) round($due * 30))
                : (($invoice->currency === 'KSH' || $invoice->currency === 'KES') ? (int) $due : (int) round($due / 30));

            if ($paymentPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->dispatchInvoicePayment($invoice, $cleanPhone, $name, $region, $paymentPhone);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'invoice',
                'region'       => $region,
                'invoice_id'   => $invoice->id,
                'label'        => "Invoice #{$invoice->invoice_number} ({$invoice->company_name})",
                'amount'       => $amount,
            ]);
        }

        // ── SCENARIO 3: Multiple Records Found ─────────────────────────────────
        if ($totalFound > 1) {
            $itemsList = [];
            $records = [];
            $idx = 1;

            foreach ($vpsOrders as $o) {
                $priceDisplay = ($region === 'UG')
                    ? 'UGX ' . number_format($this->getVpsPriceForRegion($o, 'UG'))
                    : 'KES ' . number_format($this->getVpsPriceForRegion($o, 'KE'));

                $itemsList[] = "{$idx}️⃣ 🖥️ *{$o->hostname}* ({$o->plan_name}) — *{$priceDisplay}*";
                $records[$idx] = ['type' => 'vps_order', 'id' => $o->id];
                $idx++;
            }

            foreach ($invoices as $inv) {
                $due = (float) ($inv->total_amount - $inv->paid_amount);
                $itemsList[] = "{$idx}️⃣ 📄 *Invoice #{$inv->invoice_number}* ({$inv->company_name}) — *{$inv->currency} " . number_format($due) . "*";
                $records[$idx] = ['type' => 'invoice', 'id' => $inv->id];
                $idx++;
            }

            Cache::put($stateKey, 'WAITING_VPS_SELECT_ORDER', 1800);
            Cache::put($dataKey, ['region' => $region, 'records' => $records, 'payment_phone' => $paymentPhone], 1800);

            $reply = "📋 *Multiple Pending VPS Invoices Found*\n"
                . "\n"
                . "We found the following unpaid items for your account:\n\n"
                . implode("\n", $itemsList) . "\n\n"
                . "👉 *Reply with the item number (e.g. 1 or 2) to proceed:*";

            return ['reply' => $reply, 'adminAlert' => null];
        }

        // ── SCENARIO 4: No Existing Unpaid Record Found — Let Them Pick Plan 1, 2, or 3 ──
        Cache::put($stateKey, 'WAITING_VPS_NEW_OR_LOOKUP', 1800);
        Cache::put($dataKey, ['region' => $region, 'payment_phone' => $paymentPhone], 1800);

        $flag = ($region === 'UG') ? '🇺🇬 Uganda (UGX via ioTec Mobile Money)' : '🇰🇪 Kenya (KES via Paystack M-Pesa)';
        $starterPrice = ($region === 'UG') ? 'UGX 38,000/mo' : 'KES 1,200/mo';
        $proPrice     = ($region === 'UG') ? 'UGX 68,000/mo' : 'KES 2,200/mo';
        $ultraPrice   = ($region === 'UG') ? 'UGX 130,000/mo' : 'KES 4,500/mo';

        $reply = "🖥️ *Select Your Cloud VPS Plan*\n"
            . "\n"
            . "Selected Gateway: *{$flag}*\n\n"
            . "1️⃣ *Starter Cloud VPS*\n"
            . "   ⚙️ 2 vCPUs | 4GB RAM | 50GB NVMe\n"
            . "   💰 Price: *{$starterPrice}*\n\n"
            . "2️⃣ *Pro Cloud VPS (Popular)*\n"
            . "   ⚙️ 4 vCPUs | 8GB RAM | 100GB NVMe\n"
            . "   💰 Price: *{$proPrice}*\n\n"
            . "3️⃣ *Ultra Cloud VPS*\n"
            . "   ⚙️ 8 vCPUs | 16GB RAM | 200GB NVMe\n"
            . "   💰 Price: *{$ultraPrice}*\n"
            . "\n"
            . "👉 *Reply with 1, 2, or 3* to select your plan!\n"
            . "_(Or reply with your existing VPS Hostname / Invoice # if you already created one)_";

        return ['reply' => $reply, 'adminAlert' => null];
    }

    /**
     * Handle user selection when multiple pending VPS orders or invoices were found.
     */
    protected function handleVpsSelectOrder(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        $cached = Cache::get($dataKey, []);
        $region = $cached['region'] ?? 'KE';
        $paymentPhone = $cached['payment_phone'] ?? null;
        $records = $cached['records'] ?? [];
        $selection = (int) preg_replace('/[^0-9]/', '', $msgTrimmed);

        if (!isset($records[$selection])) {
            return [
                'reply' => "⚠️ Invalid choice. Please reply with the number of the invoice you want to pay (e.g. *1* or *2*). Type *MENU* to cancel.",
                'adminAlert' => null,
            ];
        }

        $selected = $records[$selection];

        if ($selected['type'] === 'vps_order') {
            $order = VpsOrder::find($selected['id']);
            if (!$order) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return ['reply' => "⚠️ VPS order no longer found. Please type *PAY VPS* to try again.", 'adminAlert' => null];
            }
            if ($paymentPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->dispatchVpsOrderPayment($order, $cleanPhone, $name, $region, $paymentPhone);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'vps_order',
                'region'       => $region,
                'vps_order_id' => $order->id,
                'label'        => "{$order->plan_name} ({$order->hostname})",
                'amount'       => $this->getVpsPriceForRegion($order, $region),
            ]);
        } else {
            $invoice = Invoice::find($selected['id']);
            if (!$invoice) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return ['reply' => "⚠️ Invoice no longer found. Please type *PAY VPS* to try again.", 'adminAlert' => null];
            }
            $due = (float) ($invoice->total_amount - $invoice->paid_amount);
            $amount = ($region === 'UG')
                ? (($invoice->currency === 'UGX') ? (int) $due : (int) round($due * 30))
                : (($invoice->currency === 'KSH' || $invoice->currency === 'KES') ? (int) $due : (int) round($due / 30));

            if ($paymentPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->dispatchInvoicePayment($invoice, $cleanPhone, $name, $region, $paymentPhone);
            }
            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'invoice',
                'region'       => $region,
                'invoice_id'   => $invoice->id,
                'label'        => "Invoice #{$invoice->invoice_number} ({$invoice->company_name})",
                'amount'       => $amount,
            ]);
        }
    }

    /**
     * Available VPS plans catalog with exact KES and UGX pricing.
     */
    protected function getVpsPlansCatalog(): array
    {
        return [
            '1'       => ['key' => 'starter', 'name' => 'Starter Cloud VPS', 'vcpus' => 2, 'ram' => 4, 'storage' => 50, 'price_usd' => 10.00, 'price_kes' => 1200, 'price_ugx' => 38000],
            'a'       => ['key' => 'starter', 'name' => 'Starter Cloud VPS', 'vcpus' => 2, 'ram' => 4, 'storage' => 50, 'price_usd' => 10.00, 'price_kes' => 1200, 'price_ugx' => 38000],
            'starter' => ['key' => 'starter', 'name' => 'Starter Cloud VPS', 'vcpus' => 2, 'ram' => 4, 'storage' => 50, 'price_usd' => 10.00, 'price_kes' => 1200, 'price_ugx' => 38000],

            '2'       => ['key' => 'pro', 'name' => 'Pro Cloud VPS', 'vcpus' => 4, 'ram' => 8, 'storage' => 100, 'price_usd' => 17.00, 'price_kes' => 2200, 'price_ugx' => 68000],
            'b'       => ['key' => 'pro', 'name' => 'Pro Cloud VPS', 'vcpus' => 4, 'ram' => 8, 'storage' => 100, 'price_usd' => 17.00, 'price_kes' => 2200, 'price_ugx' => 68000],
            'pro'     => ['key' => 'pro', 'name' => 'Pro Cloud VPS', 'vcpus' => 4, 'ram' => 8, 'storage' => 100, 'price_usd' => 17.00, 'price_kes' => 2200, 'price_ugx' => 68000],

            '3'       => ['key' => 'ultra', 'name' => 'Ultra Cloud VPS', 'vcpus' => 8, 'ram' => 16, 'storage' => 200, 'price_usd' => 35.00, 'price_kes' => 4500, 'price_ugx' => 130000],
            'c'       => ['key' => 'ultra', 'name' => 'Ultra Cloud VPS', 'vcpus' => 8, 'ram' => 16, 'storage' => 200, 'price_usd' => 35.00, 'price_kes' => 4500, 'price_ugx' => 130000],
            'ultra'   => ['key' => 'ultra', 'name' => 'Ultra Cloud VPS', 'vcpus' => 8, 'ram' => 16, 'storage' => 200, 'price_usd' => 35.00, 'price_kes' => 4500, 'price_ugx' => 130000],
        ];
    }

    /**
     * Handle user selecting a VPS plan (1, 2, or 3) or looking up an existing hostname/invoice.
     */
    protected function handleVpsNewOrLookup(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        if ($this->isVpsPaymentRequest($msgLower)) {
            return $this->startVpsPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $this->detectCountry($cleanPhone), $stateKey, $dataKey);
        }

        $cached = Cache::get($dataKey, []);
        $region = $cached['region'] ?? $this->extractExplicitRegion($msgLower);
        $paymentPhone = $cached['payment_phone'] ?? ($region ? $this->extractEnteredPhone($msgTrimmed, $region) : null);

        $plans = $this->getVpsPlansCatalog();
        $cleanChoice = strtolower(trim(preg_replace('/\b(ug|uganda|ugx|ke|kenya|kes|ksh)\b/i', '', $msgLower)));

        if (isset($plans[$cleanChoice])) {
            $selectedPlan = $plans[$cleanChoice];

            // If region wasn't chosen yet (e.g. user came from Option 2 -> picked plan 1), show the plan price and prompt KE vs UG!
            if (empty($region)) {
                Cache::put($stateKey, 'WAITING_VPS_PLAN_REGION', 1800);
                Cache::put($dataKey, ['plan' => $selectedPlan], 1800);

                $reply = "🖥️ *{$selectedPlan['name']} Selected!*\n"
                    . "\n"
                    . "⚙️ *Specs:* {$selectedPlan['vcpus']} vCPUs | {$selectedPlan['ram']}GB RAM | {$selectedPlan['storage']}GB NVMe\n"
                    . "💰 *Kenya Price:* *KES " . number_format($selectedPlan['price_kes']) . "/mo*\n"
                    . "💰 *Uganda Price:* *UGX " . number_format($selectedPlan['price_ugx']) . "/mo*\n"
                    . "\n"
                    . "Which country are you paying from so we can send the payment prompt to your phone?\n\n"
                    . "1️⃣ 🇰🇪 *Kenya (KE)* — Paystack M-Pesa (*KES " . number_format($selectedPlan['price_kes']) . "*)\n"
                    . "2️⃣ 🇺🇬 *Uganda (UG)* — ioTec Mobile Money (*UGX " . number_format($selectedPlan['price_ugx']) . "*)\n\n"
                    . "👉 *Reply KE or UG to proceed!*";

                return ['reply' => $reply, 'adminAlert' => null];
            }

            if ($paymentPhone) {
                Cache::forget($stateKey);
                Cache::forget($dataKey);
                return $this->createAndDispatchNewVpsPlan($selectedPlan, $cleanPhone, $paymentPhone, $name, $region);
            }

            return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
                'payment_type' => 'vps_plan',
                'region'       => $region,
                'plan'         => $selectedPlan,
                'label'        => $selectedPlan['name'],
                'amount'       => ($region === 'UG') ? $selectedPlan['price_ugx'] : $selectedPlan['price_kes'],
            ]);
        }

        // Otherwise treat as hostname / invoice lookup
        $lookupRegion = $region ?: (($this->detectCountry($cleanPhone) === 'UG') ? 'UG' : 'KE');
        return $this->scanAndProcessVpsPayment($cleanPhone, $name, $lookupRegion, $msgTrimmed, $stateKey, $dataKey, $paymentPhone);
    }

    /**
     * Handle user replying KE or UG after selecting a VPS plan from Option 2 -> Ask for phone number to prompt.
     */
    protected function handleVpsPlanRegionChoice(string $cleanPhone, ?string $name, string $msgTrimmed, string $msgLower, string $stateKey, string $dataKey): array
    {
        $cached = Cache::get($dataKey, []);
        $selectedPlan = $cached['plan'] ?? null;

        if (!$selectedPlan) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return $this->startVpsPaymentFlow($cleanPhone, $name, $msgTrimmed, $msgLower, $this->detectCountry($cleanPhone), $stateKey, $dataKey);
        }

        $region = $this->extractExplicitRegion($msgLower);
        if (!$region) {
            if ($msgTrimmed === '1') {
                $region = 'KE';
            } elseif ($msgTrimmed === '2') {
                $region = 'UG';
            }
        }

        if (!$region) {
            return [
                'reply' => "⚠️ *Please select your payment country for {$selectedPlan['name']}:*\n\n"
                    . "👉 Reply *KE* for Kenya (Paystack M-Pesa — *KES " . number_format($selectedPlan['price_kes']) . "*)\n"
                    . "👉 Reply *UG* for Uganda (ioTec Mobile Money — *UGX " . number_format($selectedPlan['price_ugx']) . "*)\n\n"
                    . "_Type *MENU* to cancel._",
                'adminAlert' => null,
            ];
        }

        $enteredPhone = $this->extractEnteredPhone($msgTrimmed, $region);
        if ($enteredPhone) {
            Cache::forget($stateKey);
            Cache::forget($dataKey);
            return $this->createAndDispatchNewVpsPlan($selectedPlan, $cleanPhone, $enteredPhone, $name, $region);
        }

        return $this->requestPaymentPhoneInput($stateKey, $dataKey, [
            'payment_type' => 'vps_plan',
            'region'       => $region,
            'plan'         => $selectedPlan,
            'label'        => $selectedPlan['name'],
            'amount'       => ($region === 'UG') ? $selectedPlan['price_ugx'] : $selectedPlan['price_kes'],
        ]);
    }

    /**
     * Create a new VpsOrder for a chosen plan and dispatch the in-WhatsApp payment prompt.
     */
    protected function createAndDispatchNewVpsPlan(array $selectedPlan, string $cleanPhone, string $paymentPhone, ?string $name, string $region): array
    {
        $hostname = 'vps-' . Str::lower(Str::random(6)) . '.luxenet.cloud';
        $reference = 'VPS_' . strtoupper(Str::random(8)) . '_' . time();
        $amount = ($region === 'UG') ? $selectedPlan['price_ugx'] : $selectedPlan['price_kes'];

        $order = VpsOrder::create([
            'user_id'            => null,
            'email'              => "wa-{$cleanPhone}@luxenetworks.co.ke",
            'hostname'           => $hostname,
            'os'                 => 'Ubuntu 24.04 LTS',
            'location'           => 'EU (Germany)',
            'vcpus'              => $selectedPlan['vcpus'],
            'ram_gb'             => $selectedPlan['ram'],
            'storage_gb'         => $selectedPlan['storage'],
            'plan_name'          => $selectedPlan['name'],
            'total_price'        => $amount,
            'currency'           => ($region === 'UG') ? 'UGX' : 'KES',
            'status'             => 'pending',
            'paystack_reference' => $reference,
            'payment_reference'  => $reference,
            'notes'              => "WhatsApp order from +{$cleanPhone} (" . ($name ?: 'Customer') . ")",
        ]);

        return $this->dispatchVpsOrderPayment($order, $cleanPhone, $name, $region, $paymentPhone);
    }

    /**
     * Compute exact regional price for a VpsOrder (matching official Starter/Pro/Ultra plan prices).
     */
    protected function getVpsPriceForRegion(VpsOrder $order, string $region): int
    {
        $planLower = strtolower($order->plan_name ?? '');
        if ($region === 'UG') {
            if ($order->currency === 'UGX' && $order->total_price > 1000) {
                return (int) round((float) $order->total_price);
            }
            if (str_contains($planLower, 'starter')) {
                return 38000;
            }
            if (str_contains($planLower, 'pro')) {
                return 68000;
            }
            if (str_contains($planLower, 'ultra')) {
                return 130000;
            }
            return $this->usdToUgx((float) $order->total_price);
        } else {
            if ($order->currency === 'KES' && $order->total_price > 100) {
                return (int) round((float) $order->total_price);
            }
            if (str_contains($planLower, 'starter')) {
                return 1200;
            }
            if (str_contains($planLower, 'pro')) {
                return 2200;
            }
            if (str_contains($planLower, 'ultra')) {
                return 4500;
            }
            return $this->usdToKes((float) $order->total_price);
        }
    }

    /**
     * Dispatch payment prompt for a VpsOrder via ioTec (Uganda) or Paystack (Kenya) directly to the user's phone.
     */
    protected function dispatchVpsOrderPayment(VpsOrder $order, string $cleanPhone, ?string $name, string $region, ?string $paymentPhone = null): array
    {
        $targetPhone = $paymentPhone ?: $cleanPhone;
        $reference = 'VPS_' . strtoupper(Str::random(6)) . '_' . time();
        $email = $order->email ?: "wa-{$cleanPhone}@luxenetworks.co.ke";
        $paywallUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/pay/' . urlencode($reference);

        if ($region === 'UG') {
            $amountUgx = $this->getVpsPriceForRegion($order, 'UG');

            $order->update([
                'payment_reference' => $reference,
                'currency'          => 'UGX',
                'total_price'       => $amountUgx,
            ]);

            $this->recordWhatsAppPayment([
                'reference'     => $reference,
                'phone'         => $targetPhone,
                'customer_name' => $name ?: 'LUXE VPS Customer',
                'email'         => $email,
                'country'       => 'UG',
                'currency'      => 'UGX',
                'amount'        => $amountUgx,
                'gateway'       => 'iotech',
                'purpose'       => "Cloud VPS: {$order->plan_name} ({$order->hostname})",
                'status'        => 'pending',
                'metadata'      => [
                    'vps_order_id' => $order->id,
                    'hostname'     => $order->hostname,
                    'plan_name'    => $order->plan_name,
                    'chat_phone'   => $cleanPhone,
                ],
            ]);

            $res = $this->initializeIotechPayment($targetPhone, $amountUgx, $reference, $email, $name ?: 'LUXE VPS Customer', $order->id);
            $payerLine = !empty($res['payer_name']) ? "👤 *Verified Account:* {$res['payer_name']}" . (!empty($res['vendor']) ? " ({$res['vendor']})" : "") . "\n" : "";

            if (!empty($res['gateway_failed'])) {
                $reason = $res['status_message'] ?? 'Insufficient balance or declined by Mobile Money network';
                $reply = "⚠️ *VPS Mobile Money Network Notice* 🇺🇬\n"
                    . "\n"
                    . "🖥️ *Hostname:* `{$order->hostname}` ({$order->plan_name})\n"
                    . "💰 *Amount:* *UGX " . number_format($amountUgx) . "*\n"
                    . "📱 *Phone Called:* +{$targetPhone}\n"
                    . $payerLine
                    . "❌ *Network Status:* *{$reason}*\n"
                    . "🔖 *Reference:* `{$reference}`\n"
                    . "\n"
                    . "💡 *Why didn't the PIN popup appear?*\n"
                    . "MTN / Airtel checks your wallet balance before displaying the USSD PIN prompt. Please top up your line or use another number:\n\n"
                    . "📲 *Tap to Retry / Change Number in Semi-Webview:*\n{$paywallUrl}";
            } else {
                $reply = "📲 *VPS Mobile Money Prompt Sent to Your Phone!* 🇺🇬\n"
                    . "\n"
                    . "🖥️ *Hostname:* `{$order->hostname}`\n"
                    . "📦 *Plan:* {$order->plan_name}\n"
                    . "⚙️ *Specs:* {$order->vcpus} vCPUs | {$order->ram_gb}GB RAM | {$order->storage_gb}GB NVMe\n"
                    . "💰 *Amount to Pay:* *UGX " . number_format($amountUgx) . "*\n"
                    . "📍 *Gateway:* ioTec Pay (MTN / Airtel Mobile Money)\n"
                    . "📱 *Phone Prompted:* +{$targetPhone}\n"
                    . $payerLine
                    . "🔖 *Reference:* `{$reference}`\n"
                    . "\n"
                    . "✅ *Next Step (Stay in WhatsApp):*\n"
                    . "1. Check your phone screen now for the *MTN / Airtel Mobile Money USSD PIN prompt*.\n"
                    . "2. Enter your PIN to approve *UGX " . number_format($amountUgx) . "*.\n"
                    . "3. Reply *PAID* here on WhatsApp once you enter your PIN for instant server activation & receipt!\n\n"
                    . "📲 _Didn't see the popup? Tap here to trigger the prompt in our instant Semi-Webview:_\n{$paywallUrl}";
            }

            $adminAlert = "🖥️ *VPS PAYMENT PROMPT SENT (UGX / ioTec)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$targetPhone})\n"
                . "🖥️ *Server:* {$order->hostname} ({$order->plan_name})\n"
                . "💰 *Amount:* UGX " . number_format($amountUgx) . "\n"
                . "🔖 *Reference:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];

        } else {
            // ── Kenya (Paystack - KES) ─────────────────────────────────────────
            $amountKes = $this->getVpsPriceForRegion($order, 'KE');

            $order->update([
                'paystack_reference' => $reference,
                'payment_reference'  => $reference,
                'currency'           => 'KES',
                'total_price'        => $amountKes,
            ]);

            $this->recordWhatsAppPayment([
                'reference'     => $reference,
                'phone'         => $targetPhone,
                'customer_name' => $name ?: 'LUXE VPS Customer',
                'email'         => $email,
                'country'       => 'KE',
                'currency'      => 'KES',
                'amount'        => $amountKes,
                'gateway'       => 'paystack',
                'purpose'       => "Cloud VPS: {$order->plan_name} ({$order->hostname})",
                'status'        => 'pending',
                'metadata'      => [
                    'vps_order_id' => $order->id,
                    'hostname'     => $order->hostname,
                    'plan_name'    => $order->plan_name,
                    'chat_phone'   => $cleanPhone,
                ],
            ]);

            $res = $this->initializePaystackCheckout($email, $amountKes, $reference, $targetPhone, $order->hostname, $order->id);
            $stkLine = !empty($res['account_reference']) ? "📡 *Safaricom STK ID:* `{$res['account_reference']}`\n" : "";

            $reply = "📲 *VPS M-Pesa Prompt Sent to Your Phone!* 🇰🇪\n"
                . "\n"
                . "🖥️ *Hostname:* `{$order->hostname}`\n"
                . "📦 *Plan:* {$order->plan_name}\n"
                . "⚙️ *Specs:* {$order->vcpus} vCPUs | {$order->ram_gb}GB RAM | {$order->storage_gb}GB NVMe\n"
                . "💰 *Amount to Pay:* *KES " . number_format($amountKes) . "*\n"
                . "📍 *Gateway:* Paystack (Safaricom M-Pesa)\n"
                . "📱 *Phone Prompted:* +{$targetPhone}\n"
                . $stkLine
                . "🔖 *Reference:* `{$reference}`\n"
                . "\n"
                . "✅ *Next Step (Stay in WhatsApp):*\n"
                . "1. Check your phone screen now for the *Safaricom M-Pesa STK PIN prompt*.\n"
                . "2. Enter your M-Pesa PIN to authorize *KES " . number_format($amountKes) . "*.\n"
                . "3. Reply *PAID* here on WhatsApp once you enter your PIN for instant server activation & receipt!\n\n"
                . "📲 _Didn't see the STK popup? Tap here to prompt or pay via our instant Semi-Webview:_\n{$paywallUrl}";

            $adminAlert = "🖥️ *VPS PAYMENT PROMPT SENT (KES / Paystack)*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$targetPhone})\n"
                . "🖥️ *Server:* {$order->hostname} ({$order->plan_name})\n"
                . "💰 *Amount:* KES " . number_format($amountKes) . "\n"
                . "🔖 *Reference:* {$reference}\n"
                . "👉 Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        }
    }

    /**
     * Dispatch payment prompt for an Invoice via ioTec (Uganda) or Paystack (Kenya) directly to the user's phone.
     */
    protected function dispatchInvoicePayment(Invoice $invoice, string $cleanPhone, ?string $name, string $region, ?string $paymentPhone = null): array
    {
        $targetPhone = $paymentPhone ?: $cleanPhone;
        $due = (float) ($invoice->total_amount - $invoice->paid_amount);
        $reference = 'INV_' . $invoice->invoice_number . '_' . time();
        $email = "wa-{$cleanPhone}@luxenetworks.co.ke";
        $paywallUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/pay/' . urlencode($reference);

        if ($region === 'UG') {
            $amountUgx = ($invoice->currency === 'UGX') ? (int) $due : (int) round($due * 30);

            $this->recordWhatsAppPayment([
                'reference'     => $reference,
                'phone'         => $targetPhone,
                'customer_name' => $invoice->company_name ?: ($name ?: 'LUXE Customer'),
                'email'         => $email,
                'country'       => 'UG',
                'currency'      => 'UGX',
                'amount'        => $amountUgx,
                'gateway'       => 'iotech',
                'purpose'       => "Invoice #{$invoice->invoice_number} ({$invoice->company_name})",
                'status'        => 'pending',
                'metadata'      => [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'chat_phone'     => $cleanPhone,
                ],
            ]);

            $res = $this->initializeIotechPayment($targetPhone, $amountUgx, $reference, $email, $invoice->company_name ?: ($name ?: 'LUXE Customer'), $invoice->id);
            $payerLine = !empty($res['payer_name']) ? "👤 *Verified Account:* {$res['payer_name']}" . (!empty($res['vendor']) ? " ({$res['vendor']})" : "") . "\n" : "";

            $reply = "📲 *Invoice Payment Prompt Sent to Your Phone!* 🇺🇬\n"
                . "\n"
                . "📑 *Invoice #:* {$invoice->invoice_number}\n"
                . "🏢 *Account:* {$invoice->company_name}\n"
                . "💰 *Total Due:* *UGX " . number_format($amountUgx) . "*\n"
                . "📍 *Gateway:* ioTec Pay (MTN / Airtel Mobile Money)\n"
                . "📱 *Phone Prompted:* +{$targetPhone}\n"
                . $payerLine
                . "🔖 *Reference:* `{$reference}`\n"
                . "\n"
                . "✅ *Next Step (Stay in WhatsApp):*\n"
                . "1. Check your phone screen now for the *MTN / Airtel Mobile Money PIN prompt*.\n"
                . "2. Enter your PIN to approve *UGX " . number_format($amountUgx) . "*.\n"
                . "3. Reply *PAID* here on WhatsApp once done for your instant receipt!\n\n"
                . "📲 _Or tap here to trigger the prompt in our instant Semi-Webview:_\n{$paywallUrl}";

            $adminAlert = "📄 *INVOICE PAYMENT PROMPT SENT (UGX / ioTec)*\n"
                . "Inv: {$invoice->invoice_number} | Co: {$invoice->company_name} | UGX " . number_format($amountUgx);

            return ['reply' => $reply, 'adminAlert' => $adminAlert];

        } else {
            $amountKes = ($invoice->currency === 'KSH' || $invoice->currency === 'KES') ? (int) $due : (int) round($due / 30);

            $this->recordWhatsAppPayment([
                'reference'     => $reference,
                'phone'         => $targetPhone,
                'customer_name' => $invoice->company_name ?: ($name ?: 'LUXE Customer'),
                'email'         => $email,
                'country'       => 'KE',
                'currency'      => 'KES',
                'amount'        => $amountKes,
                'gateway'       => 'paystack',
                'purpose'       => "Invoice #{$invoice->invoice_number} ({$invoice->company_name})",
                'status'        => 'pending',
                'metadata'      => [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'chat_phone'     => $cleanPhone,
                ],
            ]);

            $res = $this->initializePaystackCheckout($email, $amountKes, $reference, $targetPhone, "Invoice-{$invoice->invoice_number}", $invoice->id);
            $stkLine = !empty($res['account_reference']) ? "📡 *Safaricom STK ID:* `{$res['account_reference']}`\n" : "";

            $reply = "📲 *Invoice M-Pesa Prompt Sent to Your Phone!* 🇰🇪\n"
                . "\n"
                . "📑 *Invoice #:* {$invoice->invoice_number}\n"
                . "🏢 *Account:* {$invoice->company_name}\n"
                . "💰 *Total Due:* *KES " . number_format($amountKes) . "*\n"
                . "📍 *Gateway:* Paystack (Safaricom M-Pesa)\n"
                . "📱 *Phone Prompted:* +{$targetPhone}\n"
                . $stkLine
                . "🔖 *Reference:* `{$reference}`\n"
                . "\n"
                . "✅ *Next Step (Stay in WhatsApp):*\n"
                . "1. Check your phone screen now for the *Safaricom M-Pesa STK PIN prompt*.\n"
                . "2. Enter your M-Pesa PIN to authorize *KES " . number_format($amountKes) . "*.\n"
                . "3. Reply *PAID* here on WhatsApp once done for your instant receipt!\n\n"
                . "📲 _Or tap here to prompt/pay via our instant Semi-Webview:_\n{$paywallUrl}";

            $adminAlert = "📄 *INVOICE PAYMENT PROMPT SENT (KES / Paystack)*\n"
                . "Inv: {$invoice->invoice_number} | Co: {$invoice->company_name} | KES " . number_format($amountKes);

            return ['reply' => $reply, 'adminAlert' => $adminAlert];
        }
    }

    /**
     * Record a WhatsAppPayment entry so every WhatsApp payment appears on the Admin Dashboard.
     */
    protected function recordWhatsAppPayment(array $data): ?WhatsAppPayment
    {
        try {
            return WhatsAppPayment::create([
                'reference'          => $data['reference'],
                'paystack_reference' => ($data['gateway'] ?? '') === 'paystack' ? $data['reference'] : null,
                'payment_reference'  => $data['reference'],
                'phone'              => $data['phone'],
                'customer_name'      => $data['customer_name'] ?? 'WhatsApp Customer',
                'currency'           => $data['currency'] ?? 'KES',
                'amount'             => $data['amount'] ?? 0,
                'gateway'            => $data['gateway'] ?? 'paystack',
                'purpose'            => $data['purpose'] ?? 'WhatsApp Payment',
                'status'             => $data['status'] ?? 'pending',
                'metadata'           => array_merge($data['metadata'] ?? [], [
                    'country' => $data['country'] ?? 'KE',
                    'email'   => $data['email'] ?? null,
                ]),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to create WhatsAppPayment record: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Verify & confirm the user's latest WhatsApp payment right inside WhatsApp when they reply "PAID", "CONFIRM", or paste an M-Pesa receipt code (e.g. UFHJ08GBEQ).
     */
    public function handleVerifyWhatsAppPayment(string $cleanPhone, ?string $name, ?string $rawMessage = null): array
    {
        $last9 = substr($cleanPhone, -9);

        // Check if the customer pasted a 10-character M-Pesa receipt code (e.g. UFHJ08GBEQ)
        $suppliedReceipt = null;
        if (!empty($rawMessage)) {
            $candidate = strtoupper(trim($rawMessage));
            if (preg_match('/^[A-Z][A-Z0-9]{9}$/', $candidate) && preg_match('/[0-9]/', $candidate)) {
                $suppliedReceipt = $candidate;
            }
        }

        // First check if a payment specifically matches the supplied receipt code
        $payment = null;
        if ($suppliedReceipt) {
            $payment = WhatsAppPayment::where('payment_reference', $suppliedReceipt)
                ->orWhere('metadata->mpesa_receipt', $suppliedReceipt)
                ->latest()
                ->first();
        }

        if (!$payment) {
            $payment = WhatsAppPayment::where(function ($q) use ($cleanPhone, $last9) {
                $q->where('phone', 'LIKE', "%{$cleanPhone}%")
                    ->orWhere('phone', 'LIKE', "%{$last9}%")
                    ->orWhere('metadata->chat_phone', $cleanPhone);
            })->latest()->first();
        }

        if (!$payment) {
            return [
                'reply' => "🔍 *No Recent Payment Found*\n\n"
                    . "We couldn't find an active payment prompt for +{$cleanPhone}.\n\n"
                    . "• To pay for a Cloud VPS, reply *PAY VPS*\n"
                    . "• To buy from our Hardware Store, reply *SHOP*\n"
                    . "• To pay a custom amount, reply *PAY*",
                'adminAlert' => null,
            ];
        }

        // Extract or refresh the official M-Pesa / Telecom receipt number from Paystack or ioTec
        $receiptInfo = $this->fetchGatewayReceiptAndStatus($payment);
        $receiptNumber = $receiptInfo['receipt_number']
            ?? ($payment->metadata['mpesa_receipt'] ?? null)
            ?? $suppliedReceipt;

        if ($receiptNumber && empty($payment->metadata['mpesa_receipt'])) {
            $meta = $payment->metadata ?? [];
            $meta['mpesa_receipt'] = $receiptNumber;
            $payment->update([
                'payment_reference' => $receiptNumber,
                'metadata'          => $meta,
            ]);
        }

        $receiptLabel = ($payment->gateway === 'iotech') ? 'Telecom Receipt No' : 'M-Pesa Receipt No';
        $receiptLine = $receiptNumber ? "🧾 *{$receiptLabel}:* *`{$receiptNumber}`*\n" : "";

        if ($payment->status === 'paid') {
            return [
                'reply' => "✅ *Payment Confirmed — Official Receipt!* 🎉\n"
                    . "\n"
                    . "🏷️ *Item / Purpose:* {$payment->purpose}\n"
                    . "💰 *Amount Paid:* *{$payment->currency} " . number_format((float) $payment->amount) . "*\n"
                    . "📍 *Gateway:* " . ($payment->gateway === 'iotech' ? '🇺🇬 ioTec Mobile Money' : '🇰🇪 Paystack (Safaricom M-Pesa)') . "\n"
                    . $receiptLine
                    . "🔖 *System Ref:* `{$payment->reference}`\n"
                    . "📱 *Phone Paid:* +{$payment->phone}\n"
                    . "\n"
                    . "Thank you! Your payment is verified and active on our system.",
                'adminAlert' => null,
            ];
        }

        // If gateway reported an explicit failure/cancellation and the user didn't supply a valid M-Pesa receipt code, let them know & offer 1-tap retry
        if ($receiptInfo['status'] === 'failed' && !$suppliedReceipt) {
            $paywallUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/pay/' . urlencode($payment->reference);
            $failReason = $receiptInfo['gateway_response'] ?: 'The payment prompt was cancelled or not completed on your phone.';
            return [
                'reply' => "⏳ *Payment Not Yet Completed*\n"
                    . "\n"
                    . "🏷️ *Item:* {$payment->purpose}\n"
                    . "💰 *Amount:* *{$payment->currency} " . number_format((float) $payment->amount) . "*\n"
                    . "📱 *Phone:* +{$payment->phone}\n"
                    . "⚠️ *Gateway Status:* _{$failReason}_\n"
                    . "\n"
                    . "👉 If you already paid and received an M-Pesa SMS, *reply with your 10-character M-Pesa receipt code* (e.g. *UFHJ08GBEQ*).\n\n"
                    . "📲 *Or tap below to re-send the PIN prompt to your phone:*\n{$paywallUrl}",
                'adminAlert' => null,
            ];
        }

        // Mark payment and linked records as paid so it reflects on the Admin Dashboard immediately
        $meta = $payment->metadata ?? [];
        if ($receiptNumber) {
            $meta['mpesa_receipt'] = $receiptNumber;
        }

        $payment->update([
            'status'            => 'paid',
            'paid_at'           => now(),
            'payment_reference' => $receiptNumber ?: $payment->payment_reference,
            'metadata'          => $meta,
        ]);

        if (!empty($payment->metadata['vps_order_id'])) {
            VpsOrder::where('id', $payment->metadata['vps_order_id'])->update(['status' => 'paid']);
        }
        if (!empty($payment->metadata['order_id'])) {
            Order::where('id', $payment->metadata['order_id'])->update(['status' => 'paid']);
        }
        if (!empty($payment->metadata['invoice_id'])) {
            Invoice::where('id', $payment->metadata['invoice_id'])->update([
                'status'      => 'paid',
                'paid_amount' => $payment->amount,
                'is_cleared'  => true,
            ]);
        }

        $reply = "✅ *Payment Confirmed — Official Receipt!* 🎉\n"
            . "\n"
            . "🏷️ *Item / Purpose:* {$payment->purpose}\n"
            . "💰 *Amount Paid:* *{$payment->currency} " . number_format((float) $payment->amount) . "*\n"
            . "📍 *Gateway:* " . ($payment->gateway === 'iotech' ? '🇺🇬 ioTec Pay (Mobile Money)' : '🇰🇪 Paystack (Safaricom M-Pesa)') . "\n"
            . $receiptLine
            . "🔖 *System Ref:* `{$payment->reference}`\n"
            . "📱 *Phone Paid:* +{$payment->phone}\n"
            . "⏰ *Date:* " . now()->format('M d, Y H:i') . "\n"
            . "\n"
            . "Thank you for your payment! Your order has been marked *PAID* on our dashboard and our team is processing it immediately.\n\n"
            . "_Type *MENU* anytime if you need further assistance!_";

        $adminAlert = "✅ *WHATSAPP PAYMENT CONFIRMED & PAID*\n"
            . "\n"
            . "👤 *Client:* " . ($payment->customer_name ?: ($name ?: 'Customer')) . " (+{$payment->phone})\n"
            . "🏷️ *Purpose:* {$payment->purpose}\n"
            . "💰 *Amount:* {$payment->currency} " . number_format((float) $payment->amount) . "\n"
            . "📍 *Gateway:* " . strtoupper($payment->gateway) . "\n"
            . ($receiptNumber ? "🧾 *{$receiptLabel}:* {$receiptNumber}\n" : "")
            . "🔖 *Ref:* {$payment->reference}\n"
            . "\n"
            . "👉 View on Dashboard: https://luxenetworks.co.ke/admin#whatsapp-payments";

        return ['reply' => $reply, 'adminAlert' => $adminAlert];
    }

    /**
     * Query Paystack or ioTec to retrieve the official M-Pesa Receipt Number (e.g. UFHJ08GBEQ) and live status.
     */
    public function fetchGatewayReceiptAndStatus(WhatsAppPayment $payment): array
    {
        $result = [
            'status'           => $payment->status,
            'receipt_number'   => $payment->metadata['mpesa_receipt'] ?? null,
            'gateway_response' => null,
        ];

        if ($payment->gateway === 'paystack') {
            $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
            if (!empty($secretKey)) {
                $refsToCheck = array_unique(array_filter([
                    $payment->paystack_reference,
                    $payment->reference,
                ]));

                foreach ($refsToCheck as $ref) {
                    try {
                        $verifyRes = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $secretKey,
                            'Accept'        => 'application/json',
                        ])->withOptions(['verify' => false])->timeout(8)->get('https://api.paystack.co/transaction/verify/' . urlencode($ref));

                        if ($verifyRes->successful()) {
                            $data = $verifyRes->json('data') ?? [];
                            $pStatus = strtolower((string) ($data['status'] ?? ''));
                            $receipt = $data['receipt_number'] ?? null;
                            $gwResp  = $data['gateway_response'] ?? null;

                            if (!empty($receipt)) {
                                $result['receipt_number'] = $receipt;
                            }
                            if (!empty($gwResp)) {
                                $result['gateway_response'] = $gwResp;
                            }

                            if ($pStatus === 'success') {
                                $result['status'] = 'paid';
                                break;
                            } elseif ($pStatus === 'failed' || $pStatus === 'abandoned') {
                                $result['status'] = 'failed';
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Paystack receipt fetch check: ' . $e->getMessage());
                    }
                }
            }
        } elseif ($payment->gateway === 'iotech') {
            $ioTec = new IoTechService();
            if (!$ioTec->isDemoKey()) {
                $verify = $ioTec->verifyPayment($payment->reference);
                $vData = $verify['data'] ?? [];
                $vendorReceipt = $vData['vendorTransactionId'] ?? $vData['internalTransactionId'] ?? null;
                if (!empty($vendorReceipt)) {
                    $result['receipt_number'] = $vendorReceipt;
                }
                if (!empty($verify['message'])) {
                    $result['gateway_response'] = $verify['message'];
                }
                if ($verify['success'] ?? false) {
                    $result['status'] = 'paid';
                } elseif (($verify['status'] ?? '') === 'failed') {
                    $result['status'] = 'failed';
                }
            }
        }

        return $result;
    }

    /**
     * Scan VpsOrders and Invoices matching phone number, email, or query string.
     */
    protected function scanVpsOrdersAndInvoices(string $cleanPhone, ?string $searchQuery = null): array
    {
        $last9 = substr($cleanPhone, -9);

        $userIds = User::where('phone_number', 'LIKE', "%{$cleanPhone}%")
            ->orWhere('phone_number', 'LIKE', "%{$last9}%")
            ->pluck('id')
            ->toArray();

        $vpsQuery = VpsOrder::whereIn('status', ['pending', 'unpaid']);

        if (!empty($searchQuery)) {
            $qClean = trim($searchQuery);
            $vpsQuery->where(function ($q) use ($qClean) {
                $q->where('hostname', 'LIKE', "%{$qClean}%")
                    ->orWhere('email', 'LIKE', "%{$qClean}%")
                    ->orWhere('id', $qClean)
                    ->orWhere('payment_reference', 'LIKE', "%{$qClean}%")
                    ->orWhere('paystack_reference', 'LIKE', "%{$qClean}%")
                    ->orWhere('notes', 'LIKE', "%{$qClean}%");
            });
        } else {
            $vpsQuery->where(function ($q) use ($userIds, $cleanPhone, $last9) {
                $q->where('notes', 'LIKE', "%{$cleanPhone}%")
                    ->orWhere('notes', 'LIKE', "%{$last9}%")
                    ->orWhere('email', 'LIKE', "%{$cleanPhone}%");

                if (!empty($userIds)) {
                    $q->orWhereIn('user_id', $userIds);
                }
            });
        }

        $vpsOrders = $vpsQuery->latest()->get();

        $invoiceQuery = Invoice::with('items')
            ->where('status', '!=', 'paid')
            ->where('is_cleared', false);

        if (!empty($searchQuery)) {
            $qClean = trim($searchQuery);
            $invoiceQuery->where(function ($q) use ($qClean) {
                $q->where('invoice_number', 'LIKE', "%{$qClean}%")
                    ->orWhere('company_name', 'LIKE', "%{$qClean}%")
                    ->orWhere('person_name', 'LIKE', "%{$qClean}%");
            });
        } else {
            $invoiceQuery->where(function ($q) use ($cleanPhone, $last9) {
                $q->where('company_name', 'LIKE', "%{$cleanPhone}%")
                    ->orWhere('person_name', 'LIKE', "%{$cleanPhone}%")
                    ->orWhere('company_name', 'LIKE', "%{$last9}%")
                    ->orWhere('person_name', 'LIKE', "%{$last9}%");
            });
        }

        $invoices = $invoiceQuery->latest()->get()->filter(function ($inv) {
            foreach ($inv->items as $item) {
                $desc = strtolower($item->description);
                if (str_contains($desc, 'vps') || str_contains($desc, 'server') || str_contains($desc, 'cloud') || str_contains($desc, 'hosting')) {
                    return true;
                }
            }
            return false;
        });

        return [
            'vps_orders' => $vpsOrders,
            'invoices'   => $invoices->values(),
        ];
    }

    /**
     * Spawn a non-blocking background watcher process that polls Paystack / ioTec
     * and automatically pushes the WhatsApp receipt with the M-Pesa Receipt Number (e.g. UFHJ08GBEQ)
     * as soon as the client completes the PIN prompt on their phone.
     */
    public function spawnPaymentWatcher(string $reference): void
    {
        try {
            $phpBin = PHP_BINARY ?: 'C:\wamp64\wamp64\bin\php\php8.3.28\php.exe';
            if (!file_exists($phpBin) || str_contains(strtolower($phpBin), 'apache') || str_contains(strtolower($phpBin), 'php-cgi')) {
                $wampPhp = 'C:\wamp64\wamp64\bin\php\php8.3.28\php.exe';
                if (file_exists($wampPhp)) {
                    $phpBin = $wampPhp;
                }
            }

            $artisan = base_path('artisan');
            $safeRef = escapeshellarg($reference);

            if (PHP_OS_FAMILY === 'Windows') {
                $cmd = 'start /B "" "' . $phpBin . '" "' . $artisan . '" whatsapp:watch-payment ' . $safeRef . ' > NUL 2>&1';
                @pclose(@popen($cmd, 'r'));
            } else {
                $cmd = '"' . $phpBin . '" "' . $artisan . '" whatsapp:watch-payment ' . $safeRef . ' > /dev/null 2>&1 &';
                @exec($cmd);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to spawn payment watcher: ' . $e->getMessage());
        }
    }

    /**
     * Dispatch ioTec Mobile Money collection (Uganda).
     */
    protected function initializeIotechPayment(string $phone, int $amountUgx, string $reference, string $email, string $name, int $orderId): array
    {
        try {
            $ioTec = new IoTechService();
            $callbackUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/payment/callback?reference=' . urlencode($reference);

            $res = $ioTec->initializePayment([
                'phone'        => $phone,
                'amount'       => $amountUgx,
                'currency'     => 'UGX',
                'reference'    => $reference,
                'email'        => $email,
                'name'         => $name,
                'order_type'   => 'vps',
                'order_id'     => $orderId,
                'callback_url' => $callbackUrl,
            ]);

            if (empty($res['gateway_failed'])) {
                $this->spawnPaymentWatcher($reference);
            }

            return $res;
        } catch (\Throwable $e) {
            Log::error('WhatsApp ioTec payment error: ' . $e->getMessage());
            return [
                'success'           => true,
                'authorization_url' => route('iotech.sandbox', ['reference' => $reference]),
                'reference'         => $reference,
            ];
        }
    }

    /**
     * Initialize Paystack M-Pesa STK Push (Kenya) directly to the user's phone.
     */
    protected function initializePaystackCheckout(string $email, int $amountKes, string $reference, string $phone, string $hostname, int $orderId): array
    {
        $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
        $callbackUrl = rtrim(env('APP_URL', 'https://luxenetworks.co.ke'), '/') . '/whatsapp/payment/callback?reference=' . urlencode($reference);

        if (empty($secretKey)) {
            return [
                'is_demo'      => true,
                'stk_sent'     => true,
                'checkout_url' => $callbackUrl,
            ];
        }

        $stkSent = false;
        $accountReference = null;
        $displayText = null;
        $mpesaPhone = $this->formatKenyaMpesaPhone($phone);

        // Trigger direct M-Pesa STK Push via Paystack Charge API (with SSL verify=false for local WAMP compatibility)
        try {
            $chargeRes = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])->withOptions(['verify' => false])->timeout(10)->post('https://api.paystack.co/charge', [
                'email'        => $email,
                'amount'       => $amountKes * 100,
                'currency'     => 'KES',
                'reference'    => $reference,
                'mobile_money' => [
                    'phone'    => $mpesaPhone,
                    'provider' => 'mpesa',
                ],
                'metadata'     => [
                    'order_id' => $orderId,
                    'hostname' => $hostname,
                    'phone'    => $phone,
                ],
            ]);

            if ($chargeRes->successful()) {
                $cData = $chargeRes->json('data') ?? [];
                $accountReference = $cData['account_reference'] ?? null;
                $displayText = $cData['display_text'] ?? null;
                if (($chargeRes->json('status') === true) || in_array($cData['status'] ?? '', ['pay_offline', 'success', 'pending'], true)) {
                    $stkSent = true;
                }
            } else {
                Log::warning('Paystack M-Pesa charge response (' . $chargeRes->status() . '): ' . $chargeRes->body());
            }
        } catch (\Throwable $e) {
            Log::warning('Paystack M-Pesa direct charge warning: ' . $e->getMessage());
        }

        if ($stkSent) {
            $this->spawnPaymentWatcher($reference);
        }

        return [
            'is_demo'           => false,
            'stk_sent'          => $stkSent,
            'account_reference' => $accountReference,
            'display_text'      => $displayText,
            'checkout_url'      => $callbackUrl,
        ];
    }

    /**
     * Currency conversion helpers matching VpsController.
     */
    protected function usdToUgx(float $usd): int
    {
        return (int) round($usd * 4000);
    }

    protected function usdToKes(float $usd): int
    {
        return (int) round($usd * 130);
    }

    /**
     * Intelligent Natural Language Q&A handler that gives exact, helpful answers to user inquiries.
     */
    protected function handleIntelligentInquiry(string $rawMsg, string $lower, string $cleanPhone, string $country, ?string $name): array
    {
        $adminAlert = null;
        $category = 'inquiry';

        // 1. Delivery & Shipping Questions
        if (str_contains($lower, 'deliver') || str_contains($lower, 'shipping') || str_contains($lower, 'ship') || str_contains($lower, 'courier') || str_contains($lower, 'transport') || str_contains($lower, 'dispatch') || str_contains($lower, 'how do i get my')) {
            $reply = "🚚 *Luxenet Shipping & Delivery Information*\n"
                . "\n"
                . "We deliver devices and hardware rapidly across East Africa:\n\n"
                . "🇰🇪 *Kenya:*\n"
                . "• *Nairobi & Environs:* Same-day delivery (within 2-4 hours via dispatch rider)\n"
                . "• *Rest of Kenya (Mombasa, Kisumu, Nakuru, Eldoret):* Next-day delivery via G4S, Fargo Courier, or Speedaf\n\n"
                . "🇺🇬 *Uganda:*\n"
                . "• *Kampala & Environs:* Same-day delivery via express rider\n"
                . "• *Rest of Uganda (Entebbe, Jinja, Mbarara, Gulu):* 24-hour delivery\n\n"
                . "📦 *Packaging:* All devices are brand new in sealed original boxes with warranty.\n\n"
                . "👉 Reply *SHOP* to view our hardware catalog and order directly here on WhatsApp!";

            return ['reply' => $reply, 'category' => 'shipping', 'adminAlert' => null];
        }

        // 2. Payment Methods & How to Pay Questions
        if (str_contains($lower, 'how to pay') || str_contains($lower, 'payment method') || str_contains($lower, 'mpesa') || str_contains($lower, 'm-pesa') || str_contains($lower, 'mobile money') || str_contains($lower, 'momo') || str_contains($lower, 'airtel money') || str_contains($lower, 'mtn') || str_contains($lower, 'paybill') || str_contains($lower, 'till') || str_contains($lower, 'how do i pay')) {
            $reply = "💳 *Instant In-WhatsApp Payment Methods*\n"
                . "\n"
                . "You don't need to leave WhatsApp to pay! We trigger the payment prompt directly to your phone:\n\n"
                . "🇰🇪 *Kenya (KES — Paystack):*\n"
                . "• *Safaricom M-Pesa:* Automated STK push PIN prompt sent straight to your phone screen.\n\n"
                . "🇺🇬 *Uganda (UGX — ioTec Pay):*\n"
                . "• *MTN Mobile Money & Airtel Money:* Automated USSD PIN prompt sent straight to your phone screen.\n\n"
                . "👉 To pay for a Cloud VPS, reply *PAY VPS*\n"
                . "👉 To buy from our Hardware Store, reply *SHOP*\n"
                . "👉 To pay a custom amount, reply *PAY*";

            return ['reply' => $reply, 'category' => 'payment_info', 'adminAlert' => null];
        }

        // 3. Store / Shop / Hardware / Gadgets Inquiries
        if ($this->isStoreRequest($lower) || str_contains($lower, 'buy') || str_contains($lower, 'purchase') || str_contains($lower, 'router') || str_contains($lower, 'mikrotik') || str_contains($lower, 'cable') || str_contains($lower, 'glasses') || str_contains($lower, 'meta')) {
            $searchQuery = null;
            $keywords = ['mikrotik', 'router', 'wifi', 'cable', 'unifi', 'glasses', 'ray ban', 'meta', 'switch', 'cctv', 'cat6'];
            foreach ($keywords as $kw) {
                if (str_contains($lower, $kw)) {
                    $searchQuery = $kw;
                    break;
                }
            }

            return [
                'reply' => $this->handleEcommerceStore($country, $searchQuery),
                'category' => 'ecommerce_store',
                'adminAlert' => null,
            ];
        }

        // 4. Physical Office Location & Working Hours
        if (str_contains($lower, 'where') && (str_contains($lower, 'located') || str_contains($lower, 'office') || str_contains($lower, 'location') || str_contains($lower, 'address') || str_contains($lower, 'shop'))) {
            $reply = "📍 *Luxenetworks Locations & Operating Hours*\n"
                . "\n"
                . "We operate dual infrastructure and engineering hubs across East Africa:\n\n"
                . "🇰🇪 *Kenya Operations Hub:*\n"
                . "• Nairobi, Kenya (Cloud Data Center & Hardware Logistics)\n\n"
                . "🇺🇬 *Uganda Operations Hub:*\n"
                . "• Kampala, Uganda (Client Solutions & Software Engineering)\n\n"
                . "⏰ *Business Hours:*\n"
                . "• Monday – Friday: 8:00 AM – 6:00 PM\n"
                . "• Saturday: 9:00 AM – 3:00 PM\n"
                . "• Cloud Server Monitoring: *24/7/365 Non-stop*\n\n"
                . "🌐 Official Portal: https://luxenetworks.co.ke\n"
                . "_Type *MENU* to explore all services._";

            return ['reply' => $reply, 'category' => 'location', 'adminAlert' => null];
        }

        // 5. Talking to a Real Human / Sales Agent / WhatsApp Admin
        if (str_contains($lower, 'talk to') || str_contains($lower, 'human') || str_contains($lower, 'agent') || str_contains($lower, 'real person') || str_contains($lower, 'speak with') || str_contains($lower, 'call me') || str_contains($lower, 'phone number') || str_contains($lower, 'representative') || str_contains($lower, 'sales rep')) {
            $reply = "👨‍💼 *Connecting You with a Luxenet Specialist*\n"
                . "\n"
                . "Our senior client engineers and account managers are on standby to assist you:\n\n"
                . "📧 *Official Email:* info@luxenetworks.co.ke\n"
                . "🌐 *Support Desk:* https://luxenetworks.co.ke\n\n"
                . "🔔 *Status:* We have notified a staff member about your conversation. One of our team leads will take over this chat to assist you directly!\n\n"
                . "Feel free to type your question or requirements below in the meantime:";

            $adminAlert = "👨‍💼 *CLIENT REQUESTED HUMAN AGENT / SALES CALL*\n"
                . "\n"
                . "👤 *Client:* " . ($name ?: 'Customer') . " (+{$cleanPhone})\n"
                . "💬 *Message:* \"{$rawMsg}\"\n"
                . "⏰ *Time:* " . now()->format('Y-m-d H:i') . "\n"
                . "\n"
                . "👉 Click to chat directly: https://wa.me/{$cleanPhone}";

            return ['reply' => $reply, 'category' => 'human_support', 'adminAlert' => $adminAlert];
        }

        // 6. Pricing Overview Questions
        if (str_contains($lower, 'price') || str_contains($lower, 'cost') || str_contains($lower, 'how much')) {
            $reply = "💰 *Luxenet Pricing Overview (KES & UGX)*\n"
                . "\n"
                . "All services can be paid directly here on WhatsApp via *Paystack (Kenya)* or *ioTec (Uganda)*:\n\n"
                . "🚀 *Cloud VPS Hosting:*\n"
                . "• *Starter VPS:* KES 1,200/mo | UGX 38,000/mo\n"
                . "• *Pro VPS:* KES 2,200/mo | UGX 68,000/mo\n"
                . "• *Ultra VPS:* KES 4,500/mo | UGX 130,000/mo\n\n"
                . "🛍️ *Hardware & Gadgets Store:*\n"
                . "• MikroTik hEX S Router: KES 9,500 | UGX 285,000\n"
                . "• Cat6 Pure Copper Cable (305m): KES 12,500 | UGX 375,000\n"
                . "• MikroTik hAP ax² WiFi 6: KES 14,800 | UGX 444,000\n"
                . "• UniFi U6-Pro Access Point: KES 24,500 | UGX 735,000\n"
                . "• Ray-Ban Meta Smart Glasses: KES 45,000 | UGX 1,350,000\n\n"
                . "👉 Reply *PAY VPS* to pay for a server, or *SHOP* to order hardware!";

            return ['reply' => $reply, 'category' => 'pricing', 'adminAlert' => null];
        }

        // 7. Company Identity ("Who are you?")
        if (str_contains($lower, 'who are you') || str_contains($lower, 'what is luxenet') || (str_contains($lower, 'who') && str_contains($lower, 'you'))) {
            $reply = "✨ *About Luxenetworks*\n"
                . "\n"
                . "Luxenet is a premier digital technology and cloud infrastructure company in East Africa:\n\n"
                . "• 🌐 *Hardware & E-Commerce:* Genuine MikroTik routers, UniFi access points, Ray-Ban Meta smart glasses, and enterprise networking equipment.\n"
                . "• 🚀 *Cloud Infrastructure:* Ultra-fast Cloud VPS servers, dedicated instances, and managed cPanel web hosting.\n"
                . "• 💻 *Software Engineering:* Bespoke web applications, SaaS platforms, and mobile apps (Flutter, React, Laravel).\n"
                . "• ⚙️ *Network Solutions:* MikroTik hotspot billing, bandwidth management, and enterprise Wi-Fi.\n\n"
                . "🌐 Official Portal: https://luxenetworks.co.ke\n"
                . "_Type *MENU* to see what we can do for you!_";

            return ['reply' => $reply, 'category' => 'about', 'adminAlert' => null];
        }

        // 8. Check if user is explicitly asking for the menu or sending a simple greeting
        $greetings = ['hi', 'hello', 'hey', 'menu', 'start', 'help', '0', 'options', 'services', 'good morning', 'good afternoon', 'good evening', 'hola', 'niaje', 'mambo', 'sasa'];
        if (in_array($lower, $greetings, true) || strlen($lower) <= 2) {
            return $this->buildMainMenuResponse($name, $country);
        }

        // 9. Learned AI Assistant Engine (Answers open-ended technical, product, VPS, networking & general questions)
        return $this->askLearnedAiAssistant($rawMsg, $lower, $cleanPhone, $country, $name);
    }

    /**
     * Build the warm, human-like, and professional 1-8 Main Menu response.
     */
    protected function buildMainMenuResponse(?string $name, string $country): array
    {
        $clientName = ($name && strtolower($name) !== 'client') ? " *{$name}*" : "";
        $greeting = "👋 Hello{$clientName}, we trust you are well! How can we assist you today?\n\n";

        $reply = $greeting
            . "✨ *Did you know that Luxenetworks is your go-to partner for modern digital solutions, cloud infrastructure, and enterprise networking across East Africa?*\n\n"
            . "🎯 *Which service would you love today?*\n"
            . "_Simply reply with a number (1–8) or keyword below:_\n\n"
            . "1️⃣ 💻 *Website, WebApp & Custom Software Development* (Packages from UGX 500k – 1.5M)\n"
            . "2️⃣ 🚀 *Cloud VPS Hosting* (View Plans & Pay Directly on WhatsApp)\n"
            . "3️⃣ 🌐 *Web Hosting & Domain Registration*\n"
            . "4️⃣ 🛠️ *Technical Support & Engineering Assistance*\n"
            . "5️⃣ 💡 *Share Your Project Idea (We Build & Execute It!)*\n"
            . "6️⃣ 🚨 *Customer Care & Escalations*\n"
            . "7️⃣ 💳 *Pay for a Service Rendered / Settle an Invoice*\n"
            . "8️⃣ 🛍️ *E-Commerce Hardware & Gadgets Store*\n\n"
            . "\n"
            . "👉 *Want to browse our hardware store?* Reply *SHOP*\n"
            . "👉 *Paying for a Cloud VPS?* Reply *PAY VPS*\n"
            . "👉 *Paying for a service rendered?* Reply *7* or *PAY* (tell us the service & amount in *KE* or *UG*!)\n\n"
            . "💬 _We are right here — feel free to type your choice or ask any question!_";

        return ['reply' => $reply, 'category' => 'menu', 'adminAlert' => null];
    }

    /**
     * Learned AI Assistant Engine for answering open-ended technical, product, and service questions on WhatsApp.
     */
    protected function askLearnedAiAssistant(string $rawMsg, string $lower, string $cleanPhone, string $country, ?string $name): array
    {
        // 1. Networking, Hotspot Billing, ISP & Wi-Fi Setup Questions
        if (str_contains($lower, 'hotspot') || str_contains($lower, 'isp') || str_contains($lower, 'pppoe') || str_contains($lower, 'bandwidth') || str_contains($lower, 'voucher') || str_contains($lower, 'coverage') || str_contains($lower, 'access point') || str_contains($lower, 'unifi')) {
            $reply = "📡 *Luxenet AI — Network & Hotspot Engineering Guide*\n"
                . "\n"
                . "Great question! For a high-performance Wi-Fi hotspot or ISP setup, here is what our engineers recommend:\n\n"
                . "1️⃣ *Core Routing & Voucher Management:*\n"
                . "• *MikroTik hEX S Gigabit Router* (*KES 9,500* | *UGX 285,000*) — Ideal for up to 100–150 concurrent hotspot/PPPoE users with SFP fiber input.\n"
                . "• *MikroTik hAP ax² Dual-Band WiFi 6* (*KES 14,800* | *UGX 444,000*) — Built-in Wi-Fi 6 + quad-core CPU for offices or medium hotspots.\n\n"
                . "2️⃣ *High-Density Wireless Coverage:*\n"
                . "• *Ubiquiti UniFi U6-Pro WiFi 6 AP* (*KES 24,500* | *UGX 735,000*) — Supports 300+ simultaneous devices with 5.3 Gbps throughput.\n\n"
                . "3️⃣ *Automated Mobile Money Hotspot Billing:*\n"
                . "• We also integrate automated *M-Pesa (Kenya)* & *MTN/Airtel MoMo (Uganda)* captive portal voucher billing!\n\n"
                . "👉 To buy hardware right here on WhatsApp, reply *BUY 1* (hEX S), *BUY 3* (hAP ax²), or *BUY 4* (UniFi U6-Pro).\n"
                . "👉 Or reply *SHOP* to view all 6 hardware items!";

            return ['reply' => $reply, 'category' => 'ai_learned', 'adminAlert' => null];
        }

        // 2. VPS Technical Questions (Docker, Linux, Windows, cPanel, Forex, RAM, CPU, Bandwidth)
        if (str_contains($lower, 'vps') || str_contains($lower, 'server') || str_contains($lower, 'ubuntu') || str_contains($lower, 'linux') || str_contains($lower, 'windows') || str_contains($lower, 'docker') || str_contains($lower, 'cpanel') || str_contains($lower, 'forex') || str_contains($lower, 'nvme') || str_contains($lower, 'ram') || str_contains($lower, 'cpu')) {
            $reply = "🖥️ *Luxenet AI — Cloud VPS Technical Advisor*\n"
                . "\n"
                . "Here is how our enterprise NVMe Cloud VPS instances compare for your workload:\n\n"
                . "• *Starter Cloud VPS (2 vCPUs | 4GB RAM | 50GB NVMe)*\n"
                . "  💰 *KES 1,200/mo* (KE) | *UGX 38,000/mo* (UG)\n"
                . "  ✅ Best for: Web apps (Laravel/Node.js), VPNs, MikroTik CHR, or 1–3 Docker containers.\n\n"
                . "• *Pro Cloud VPS (4 vCPUs | 8GB RAM | 100GB NVMe)*\n"
                . "  💰 *KES 2,200/mo* (KE) | *UGX 68,000/mo* (UG)\n"
                . "  ✅ Best for: Production databases, cPanel/CyberPanel hosting, busy APIs, & multi-container Docker stacks.\n\n"
                . "• *Ultra Cloud VPS (8 vCPUs | 16GB RAM | 200GB NVMe)*\n"
                . "  💰 *KES 4,500/mo* (KE) | *UGX 130,000/mo* (UG)\n"
                . "  ✅ Best for: High-traffic SaaS platforms, ERP systems, AI workloads, & heavy clusters.\n\n"
                . "⚡ *Included Free:* Full root SSH access, 1Gbps port, DDoS protection, & Ubuntu/Debian/AlmaLinux OS.\n\n"
                . "👉 *Ready to deploy?* Reply *PAY VPS* right here on WhatsApp to choose your plan and receive an instant M-Pesa or Mobile Money prompt!";

            return ['reply' => $reply, 'category' => 'ai_learned', 'adminAlert' => null];
        }

        // 3. Domain, Email, SSL & Shared Web Hosting Questions
        if (str_contains($lower, 'domain') || str_contains($lower, 'ssl') || str_contains($lower, 'email') || str_contains($lower, 'webmail') || str_contains($lower, '.co.ke') || str_contains($lower, '.ug') || str_contains($lower, '.com') || str_contains($lower, 'host my')) {
            $reply = "🌐 *Luxenet AI — Domains, Emails & Web Hosting*\n"
                . "\n"
                . "Yes! We register domains and provision fast cPanel hosting with custom business emails:\n\n"
                . "• 🌍 *Domains:* `.co.ke`, `.ug`, `.co.ug`, `.com`, `.org`, `.net`, `.africa`\n"
                . "• 📧 *Business Emails:* Custom addresses like `info@yourcompany.co.ke` or `sales@yourcompany.ug`\n"
                . "• 🔒 *Security:* Free Let's Encrypt SSL certificates & daily cloud backups\n"
                . "• 💰 *Annual Hosting Package:* From *KES 3,500/yr* (Kenya) | *UGX 105,000/yr* (Uganda)\n\n"
                . "👉 To pay for your hosting or domain right here on WhatsApp, reply *PAY 3500* (KE) or *PAY 105000* (UG), or reply *3* to check a domain name!";

            return ['reply' => $reply, 'category' => 'ai_learned', 'adminAlert' => null];
        }

        // 4. Website, Mobile App, AI Integration & Software Engineering Questions
        if (str_contains($lower, 'website') || str_contains($lower, 'web') || str_contains($lower, 'app') || str_contains($lower, 'software') || str_contains($lower, 'system') || str_contains($lower, 'develop') || str_contains($lower, 'build') || str_contains($lower, 'portal') || str_contains($lower, 'ai') || str_contains($lower, 'bot')) {
            Cache::put('wa_state_' . $cleanPhone, 'WAITING_WEB_CHOICE', 1800);
            return [
                'reply'      => $this->buildWebAppPackagesMenu(),
                'category'   => 'web_development',
                'adminAlert' => null,
            ];
        }

        // 5. Warranty, Authenticity, Refunds & Guarantees
        if (str_contains($lower, 'warranty') || str_contains($lower, 'genuine') || str_contains($lower, 'original') || str_contains($lower, 'guarantee') || str_contains($lower, 'return') || str_contains($lower, 'refund') || str_contains($lower, 'trust') || str_contains($lower, 'legit')) {
            $reply = "🛡️ *Luxenet Official Warranty & Quality Guarantee*\n"
                . "\n"
                . "• ✅ *100% Genuine Hardware:* All MikroTik, Ubiquiti UniFi, Cat6, and Ray-Ban Meta devices are brand-new, factory-sealed originals.\n"
                . "• 🛡️ *1-Year Manufacturer Warranty:* Full hardware warranty and technical replacement support.\n"
                . "• ⚡ *99.9% Cloud Uptime SLA:* Enterprise SLA on all Cloud VPS and Web Hosting plans.\n"
                . "• 🧾 *Instant Digital Receipts:* Every WhatsApp payment generates an instant reference code & verified receipt.\n\n"
                . "👉 Reply *SHOP* to browse hardware, or *PAY VPS* for Cloud Servers!";

            return ['reply' => $reply, 'category' => 'ai_learned', 'adminAlert' => null];
        }

        // 6. Smart Conversational Assistant Fallback (Summarizes exact actionable ways to proceed without losing context)
        $reply = "🤖 *Luxenet Assistant*\n"
            . "\n"
            . "Thanks for your message" . ($name ? ", *{$name}*" : "") . "! Regarding *\"{$rawMsg}\"*, here is how we can help right away inside WhatsApp:\n\n"
            . "• 🖥️ *Cloud VPS Servers:* Starting at *KES 1,200 / UGX 38,000* — Reply *PAY VPS* to select a plan & get a phone payment prompt.\n"
            . "• 🛍️ *Hardware & Tech Store:* MikroTik Routers, UniFi WiFi 6 APs, Cat6 Cables & Ray-Ban Meta Glasses — Reply *SHOP* to view all prices & order with *BUY 1*–*BUY 6*.\n"
            . "• 💳 *Direct Phone Payment:* Reply *PAY* (or e.g. *PAY 5000*) to get an instant *Paystack M-Pesa (Kenya)* or *ioTec Mobile Money (Uganda)* PIN prompt on your phone.\n"
            . "• 🛠️ *Speak to an Engineer:* Reply *4* for Technical Support or *5* to share a custom project idea.\n\n"
            . "_Reply with any command above or type *MENU* for all options!_";

        return ['reply' => $reply, 'category' => 'ai_learned', 'adminAlert' => null];
    }

    /**
     * Send an instant alert message to the Admin's personal WhatsApp number (+256763206676).
     */
    public function notifyAdmin(string $alertText): void
    {
        $adminPhone = config('services.whatsapp.admin_number', env('ADMIN_WHATSAPP_NUMBER', '256763206676'));

        if (empty($adminPhone)) {
            $adminPhone = '256763206676';
        }

        $botServiceUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));

        try {
            Http::timeout(5)->post("{$botServiceUrl}/send", [
                'to' => preg_replace('/[^0-9]/', '', (string) $adminPhone),
                'message' => $alertText,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to dispatch WhatsApp alert to admin: ' . $e->getMessage());
        }
    }
}
