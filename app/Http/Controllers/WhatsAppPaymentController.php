<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\VpsOrder;
use App\Models\WhatsAppPayment;
use App\Services\IoTechService;
use App\Services\WhatsAppBotBrainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

if (!class_exists(\App\Models\WhatsAppPayment::class) && file_exists(app_path('Models/WhatsAppPayment.php'))) {
    require_once app_path('Models/WhatsAppPayment.php');
}

class WhatsAppPaymentController extends Controller
{
    /**
     * Render the In-WhatsApp Semi-Webview Paywall for seamless 1-tap phone prompting & live status polling.
     */
    public function showPaywall(string $reference)
    {
        $payment = WhatsAppPayment::where('reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$payment) {
            return redirect('/')->with('error', 'Payment session not found for reference: ' . $reference);
        }

        if ($payment->status === 'paid') {
            return view('whatsapp.payment_success', compact('payment'));
        }

        $paystackPublicKey = env('PAYSTACK_PUBLIC_KEY') ?: 'pk_live_aebce0a05583ac220c0d9203848a9b558cf7eb65';

        return view('whatsapp.paywall', compact('payment', 'paystackPublicKey'));
    }

    /**
     * Trigger a direct Paystack M-Pesa STK Push or ioTec Mobile Money USSD Push from the Semi-Webview.
     */
    public function triggerPrompt(Request $request, string $reference)
    {
        $payment = WhatsAppPayment::where('reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$payment) {
            return response()->json(['success' => false, 'message' => 'Payment record not found.'], 404);
        }

        if ($payment->status === 'paid') {
            return response()->json([
                'success'      => true,
                'status'       => 'paid',
                'message'      => 'Payment is already confirmed!',
                'redirect_url' => route('whatsapp.payment.callback', ['reference' => $payment->reference]),
            ]);
        }

        $rawPhone = trim((string) $request->input('phone', $payment->phone));
        $gateway  = strtolower((string) $request->input('gateway', $payment->gateway));
        $digits   = preg_replace('/[^0-9]/', '', $rawPhone);

        if (strlen($digits) < 9) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid 10-digit Mobile Money or M-Pesa phone number.',
            ], 422);
        }

        // Normalize phone & gateway
        if ($gateway === 'iotech') {
            if (str_starts_with($digits, '0') && strlen($digits) === 10) {
                $normalizedPhone = '256' . substr($digits, 1);
            } elseif (strlen($digits) === 9 && str_starts_with($digits, '7')) {
                $normalizedPhone = '256' . $digits;
            } else {
                $normalizedPhone = $digits;
            }

            $amountUgx = ($payment->currency === 'UGX')
                ? (int) round((float) $payment->amount)
                : (int) round((float) $payment->amount * 30);

            if ($amountUgx < 500) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimum Uganda Mobile Money amount via ioTec is UGX 500.',
                ], 422);
            }

            $newRef = 'WA_' . strtoupper(Str::random(6)) . '_' . time();
            $meta = $payment->metadata ?? [];
            $meta['country'] = 'UG';
            $meta['last_prompted_phone'] = $normalizedPhone;

            $payment->update([
                'phone'             => $normalizedPhone,
                'gateway'           => 'iotech',
                'currency'          => 'UGX',
                'amount'            => $amountUgx,
                'payment_reference' => $newRef,
                'metadata'          => $meta,
            ]);

            $ioTec = new IoTechService();
            $res = $ioTec->initializePayment([
                'phone'        => $normalizedPhone,
                'amount'       => $amountUgx,
                'currency'     => 'UGX',
                'reference'    => $payment->reference,
                'email'        => $meta['email'] ?? "wa-{$normalizedPhone}@luxenetworks.co.ke",
                'name'         => $payment->customer_name ?: 'LUXE Customer',
                'order_type'   => 'vps',
                'callback_url' => route('whatsapp.payment.callback', ['reference' => $payment->reference]),
            ]);

            if (!empty($res['payer_name'])) {
                $meta['verified_payer_name'] = $res['payer_name'];
                $meta['vendor'] = $res['vendor'] ?? null;
                $payment->update(['metadata' => $meta]);
            }

            if (!$res['success']) {
                return response()->json([
                    'success'    => false,
                    'payer_name' => $res['payer_name'] ?? null,
                    'vendor'     => $res['vendor'] ?? null,
                    'message'    => $res['message'] ?? 'Mobile Money prompt could not be completed. Ensure the line has sufficient balance.',
                ], 400);
            }

            (new WhatsAppBotBrainService())->spawnPaymentWatcher($payment->reference);

            return response()->json([
                'success'    => true,
                'gateway'    => 'iotech',
                'phone'      => '+' . $normalizedPhone,
                'payer_name' => $res['payer_name'] ?? null,
                'vendor'     => $res['vendor'] ?? 'MTN / Airtel',
                'message'    => 'USSD PIN prompt sent to +' . $normalizedPhone . ($res['payer_name'] ? " ({$res['payer_name']})" : '') . '! Check your phone screen and enter your PIN.',
            ]);
        }

        // Kenya — Paystack M-Pesa STK Push
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $normalizedPhone = '254' . substr($digits, 1);
        } elseif (strlen($digits) === 9 && (str_starts_with($digits, '7') || str_starts_with($digits, '1'))) {
            $normalizedPhone = '254' . $digits;
        } else {
            $normalizedPhone = $digits;
        }

        $amountKes = ($payment->currency === 'KES')
            ? (int) round((float) $payment->amount)
            : (int) max(10, round((float) $payment->amount / 30));

        $chargeRef = 'PSK_' . strtoupper(Str::random(6)) . '_' . time();
        $meta = $payment->metadata ?? [];
        $meta['country'] = 'KE';
        $meta['last_prompted_phone'] = $normalizedPhone;

        $payment->update([
            'phone'              => $normalizedPhone,
            'gateway'            => 'paystack',
            'currency'           => 'KES',
            'amount'             => $amountKes,
            'paystack_reference' => $chargeRef,
            'metadata'           => $meta,
        ]);

        $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
        $email = $meta['email'] ?? "wa-{$normalizedPhone}@luxenetworks.co.ke";

        try {
            $chargeRes = Http::withHeaders([
                'Authorization' => 'Bearer ' . $secretKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])->withOptions(['verify' => false])->timeout(10)->post('https://api.paystack.co/charge', [
                'email'        => $email,
                'amount'       => $amountKes * 100,
                'currency'     => 'KES',
                'reference'    => $chargeRef,
                'mobile_money' => [
                    'phone'    => '+' . $normalizedPhone,
                    'provider' => 'mpesa',
                ],
                'metadata'     => [
                    'whatsapp_payment_id' => $payment->id,
                    'original_reference'  => $payment->reference,
                    'phone'               => $normalizedPhone,
                ],
            ]);

            $cJson = $chargeRes->json() ?? [];
            $cData = $cJson['data'] ?? [];
            if ($chargeRes->successful() && (($cJson['status'] ?? false) === true)) {
                (new WhatsAppBotBrainService())->spawnPaymentWatcher($payment->reference);

                return response()->json([
                    'success'            => true,
                    'gateway'            => 'paystack',
                    'phone'              => '+' . $normalizedPhone,
                    'paystack_reference' => $chargeRef,
                    'display_text'       => $cData['display_text'] ?? 'Check your phone screen for the Safaricom M-Pesa PIN popup.',
                    'message'            => 'Safaricom M-Pesa STK prompt sent to +' . $normalizedPhone . '! Enter your M-Pesa PIN on your phone.',
                ]);
            }

            $errMsg = $cJson['data']['gateway_response'] ?? $cJson['message'] ?? 'Could not send STK push to this number.';
            return response()->json([
                'success' => false,
                'message' => 'Paystack M-Pesa Notice: ' . $errMsg,
            ], 400);
        } catch (\Throwable $e) {
            Log::error('Paystack triggerPrompt exception: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Connection error reaching Paystack: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Live AJAX status polling endpoint for the WhatsApp Semi-Webview Paywall.
     */
    public function checkStatus(Request $request, string $reference)
    {
        $payment = WhatsAppPayment::where('reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$payment) {
            return response()->json(['success' => false, 'status' => 'not_found'], 404);
        }

        if ($payment->status === 'paid') {
            return response()->json([
                'success'      => true,
                'status'       => 'paid',
                'redirect_url' => route('whatsapp.payment.callback', ['reference' => $payment->reference]),
            ]);
        }

        $isPaid = false;
        $receiptNumber = $payment->metadata['mpesa_receipt'] ?? null;
        $statusMessage = 'Waiting for Mobile Money PIN authorization on +' . $payment->phone . '...';

        if ($payment->gateway === 'paystack') {
            $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
            $refsToCheck = array_unique(array_filter([
                $request->query('paystack_ref'),
                $payment->paystack_reference,
                $payment->reference,
            ]));

            if ($secretKey) {
                foreach ($refsToCheck as $refCheck) {
                    try {
                        $verifyRes = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $secretKey,
                            'Accept'        => 'application/json',
                        ])->withOptions(['verify' => false])->timeout(6)->get('https://api.paystack.co/transaction/verify/' . urlencode($refCheck));

                        if ($verifyRes->successful()) {
                            $vStatus = strtolower((string) $verifyRes->json('data.status', ''));
                            $fetchedReceipt = $verifyRes->json('data.receipt_number');
                            if (!empty($fetchedReceipt)) {
                                $receiptNumber = $fetchedReceipt;
                            }
                            if ($vStatus === 'success') {
                                $isPaid = true;
                                break;
                            } elseif ($vStatus === 'failed' || $vStatus === 'abandoned') {
                                $statusMessage = $verifyRes->json('data.gateway_response') ?: 'M-Pesa prompt was cancelled or timed out.';
                            }
                        }
                    } catch (\Throwable $e) {
                        // continue polling
                    }
                }
            }
        } elseif ($payment->gateway === 'iotech') {
            $ioTec = new IoTechService();
            $verify = $ioTec->verifyPayment($payment->reference);
            $vData = $verify['data'] ?? [];
            $vendorReceipt = $vData['vendorTransactionId'] ?? $vData['internalTransactionId'] ?? null;
            if (!empty($vendorReceipt)) {
                $receiptNumber = $vendorReceipt;
            }
            if ($verify['success'] ?? false) {
                $isPaid = true;
            } elseif (($verify['status'] ?? '') === 'failed') {
                $statusMessage = $verify['message'] ?? 'Mobile Money prompt failed or had insufficient balance.';
                return response()->json([
                    'success' => false,
                    'status'  => 'failed',
                    'message' => $statusMessage,
                ]);
            }
        }

        if ($isPaid) {
            $this->finalizePaidWhatsAppPayment($payment, $receiptNumber);
            return response()->json([
                'success'        => true,
                'status'         => 'paid',
                'receipt_number' => $receiptNumber,
                'redirect_url'   => route('whatsapp.payment.callback', ['reference' => $payment->reference]),
            ]);
        }

        return response()->json([
            'success' => true,
            'status'  => 'pending',
            'message' => $statusMessage,
        ]);
    }

    /**
     * Handle payment callbacks for WhatsApp-initiated payments (Paystack & ioTec Pay).
     */
    public function callback(Request $request)
    {
        $reference = $request->query('reference')
            ?? $request->query('trxref')
            ?? $request->query('tx_ref')
            ?? $request->input('reference')
            ?? $request->input('data.reference')
            ?? $request->input('externalId');

        if (!$reference) {
            return redirect('/')->with('error', 'No transaction reference supplied.');
        }

        $payment = WhatsAppPayment::where('reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$payment) {
            return redirect('/')->with('error', 'WhatsApp payment record not found for: ' . $reference);
        }

        $isPaid = ($payment->status === 'paid');
        $receiptNumber = $payment->metadata['mpesa_receipt'] ?? null;

        // 1. Verify Paystack Payment & Extract M-Pesa Receipt Number (even if already marked paid, ensure receipt is captured)
        if ($payment->gateway === 'paystack' || $request->has('trxref')) {
            $secretKey = env('PAYSTACK_SECRET_KEY') ?: config('services.paystack.secret_key');
            $refsToCheck = array_unique(array_filter([
                $request->query('trxref'),
                $request->query('paystack_ref'),
                $payment->paystack_reference,
                $payment->reference,
            ]));

            if ($secretKey) {
                foreach ($refsToCheck as $refCheck) {
                    try {
                        $verifyRes = Http::withHeaders([
                            'Authorization' => 'Bearer ' . $secretKey,
                            'Accept'        => 'application/json',
                        ])->withOptions(['verify' => false])->get('https://api.paystack.co/transaction/verify/' . urlencode($refCheck));

                        if ($verifyRes->successful() && $verifyRes->json('data.status') === 'success') {
                            $isPaid = true;
                            $fetchedReceipt = $verifyRes->json('data.receipt_number');
                            if (!empty($fetchedReceipt)) {
                                $receiptNumber = $fetchedReceipt;
                            }
                            break;
                        }
                    } catch (\Throwable $e) {
                        Log::error('Paystack verify error in WhatsApp callback: ' . $e->getMessage());
                    }
                }
            } else {
                $isPaid = true;
            }
        }

        // 2. Verify ioTec Pay Payment
        if (!$isPaid && $payment->gateway === 'iotech') {
            $status = strtolower($request->input('status', $request->query('status', '')));
            if (in_array($status, ['success', 'successful', 'completed']) || session('iotech_sandbox_paid_' . $reference)) {
                $isPaid = true;
            } else {
                $service = new IoTechService();
                $verifyResult = $service->verifyPayment($payment->reference);
                $vData = $verifyResult['data'] ?? [];
                $vendorReceipt = $vData['vendorTransactionId'] ?? $vData['internalTransactionId'] ?? null;
                if (!empty($vendorReceipt)) {
                    $receiptNumber = $vendorReceipt;
                }
                if ($verifyResult['success'] ?? false) {
                    $isPaid = true;
                }
            }
        }

        if ($isPaid && $payment->status !== 'paid') {
            $this->finalizePaidWhatsAppPayment($payment, $receiptNumber);
        } elseif ($isPaid && $receiptNumber && empty($payment->metadata['mpesa_receipt'])) {
            $meta = $payment->metadata ?? [];
            $meta['mpesa_receipt'] = $receiptNumber;
            $payment->update([
                'payment_reference' => $receiptNumber,
                'metadata'          => $meta,
            ]);
        }

        return view('whatsapp.payment_success', compact('payment'));
    }

    /**
     * Mark a WhatsAppPayment as paid, update linked orders/invoices, and send WhatsApp receipts (including M-Pesa Receipt Code) to Customer & Admin.
     */
    public function finalizePaidWhatsAppPayment(WhatsAppPayment $payment, ?string $receiptNumber = null): void
    {
        if ($payment->status === 'paid') {
            return;
        }

        // Prevent duplicate WhatsApp receipt messages if callback and watcher trigger concurrently
        if (!Cache::add('wa_paid_notified_' . $payment->reference, true, 3600)) {
            return;
        }

        $brain = new WhatsAppBotBrainService();
        if (empty($receiptNumber)) {
            $info = $brain->fetchGatewayReceiptAndStatus($payment);
            $receiptNumber = $info['receipt_number'] ?? null;
        }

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

        $receiptLabel = ($payment->gateway === 'iotech') ? 'Telecom Receipt No' : 'M-Pesa Receipt No';
        $receiptLine = $receiptNumber ? "🧾 *{$receiptLabel}:* *`{$receiptNumber}`*\n" : "";

        $customerMsg = "✅ *Payment Received — Official Receipt!* 🎉\n\n"
            . "🏷️ *Item / Purpose:* {$payment->purpose}\n"
            . "💰 *Amount Paid:* *{$payment->currency} " . number_format((float) $payment->amount) . "*\n"
            . "📍 *Gateway:* " . ($payment->gateway === 'iotech' ? '🇺🇬 ioTec Mobile Money' : '🇰🇪 Paystack (Safaricom M-Pesa)') . "\n"
            . $receiptLine
            . "🔖 *System Ref:* `{$payment->reference}`\n"
            . "📱 *Phone Paid:* +{$payment->phone}\n"
            . "⏰ *Date:* " . now()->format('M d, Y H:i') . "\n\n"
            . "Thank you for your payment! Your transaction has been verified and confirmed.\n\n"
            . "Need anything else? Reply *MENU* anytime!";

        // Send the receipt once to the customer's active WhatsApp chat (or payment phone)
        $primaryRecipient = !empty($payment->metadata['chat_phone'])
            ? $payment->metadata['chat_phone']
            : $payment->phone;

        if (!empty($primaryRecipient)) {
            $this->sendWhatsAppMessage($primaryRecipient, $customerMsg);
        }

        // Only send a separate admin alert if the customer is NOT the admin phone/LID (so it doesn't come twice)
        $adminTarget = preg_replace('/[^0-9]/', '', (string) config('services.whatsapp.admin_number', env('ADMIN_WHATSAPP_NUMBER', '256763206676')));
        $cleanPaidPhone = preg_replace('/[^0-9]/', '', (string) $payment->phone);
        $cleanChatPhone = preg_replace('/[^0-9]/', '', (string) ($payment->metadata['chat_phone'] ?? ''));

        if ($cleanPaidPhone !== $adminTarget && $cleanChatPhone !== $adminTarget && $cleanChatPhone !== '109226017951841') {
            $adminAlert = "💰 *PAYMENT RECEIVED VIA WHATSAPP*\n\n"
                . "👤 *Client:* " . ($payment->customer_name ?: 'Customer') . " (+{$payment->phone})\n"
                . "💰 *Amount:* {$payment->currency} " . number_format((float) $payment->amount) . "\n"
                . "🏷️ *Purpose:* {$payment->purpose}\n"
                . "📍 *Gateway:* " . ucfirst($payment->gateway) . "\n"
                . ($receiptNumber ? "🧾 *{$receiptLabel}:* {$receiptNumber}\n" : "")
                . "🔖 *Ref:* {$payment->reference}\n\n"
                . "👉 View on Dashboard: " . url('/admin#whatsapp-payments');

            $brain->notifyAdmin($adminAlert);
        }
    }

    /**
     * Allow Admin to confirm/mark a WhatsApp payment as Paid from the Dashboard and notify the client on WhatsApp.
     */
    public function adminConfirm(WhatsAppPayment $payment)
    {
        if ($payment->status !== 'paid') {
            $this->finalizePaidWhatsAppPayment($payment);
        }

        return redirect('/admin#whatsapp-payments')->with('success', 'WhatsApp payment ' . $payment->reference . ' marked as PAID.');
    }

    /**
     * Send direct message to client via Baileys WhatsApp bot.
     */
    protected function sendWhatsAppMessage(string $phone, string $message): void
    {
        $botServiceUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));
        try {
            Http::timeout(5)->post("{$botServiceUrl}/send", [
                'to'      => $phone,
                'message' => $message,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to send WhatsApp confirmation to client: ' . $e->getMessage());
        }
    }
}


