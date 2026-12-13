<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * ioTec Pay Service – OAuth2-based Mobile Money & Card gateway for Uganda (UGX).
 *
 * Credentials needed in .env:
 *   IOTECH_CLIENT_ID
 *   IOTECH_CLIENT_SECRET
 *   IOTECH_WALLET_ID
 *   IOTECH_AUTH_URL   (default: https://id.iotec.io/connect/token)
 *   IOTECH_BASE_URL   (default: https://pay.iotec.io)
 */
class IoTechService
{
    protected string $clientId     = '';
    protected string $clientSecret = '';
    protected string $walletId     = '';
    protected string $authUrl      = 'https://id.iotec.io/connect/token';
    protected string $baseUrl      = 'https://pay.iotec.io';

    public function __construct()
    {
        $this->clientId     = (string) env('IOTECH_CLIENT_ID', '');
        $this->clientSecret = (string) env('IOTECH_CLIENT_SECRET', '');
        $this->walletId     = (string) env('IOTECH_WALLET_ID', '');
        $this->authUrl      = (string) env('IOTECH_AUTH_URL', 'https://id.iotec.io/connect/token');
        $this->baseUrl      = rtrim((string) env('IOTECH_BASE_URL', 'https://pay.iotec.io'), '/');
    }

    /**
     * True when credentials are missing / placeholder (sandbox mode).
     */
    public function isDemoKey(): bool
    {
        return empty($this->clientId) ||
               empty($this->clientSecret) ||
               str_contains($this->clientId, 'sample') ||
               str_contains($this->clientId, 'iotech_key') ||
               str_contains($this->clientSecret, 'sample') ||
               str_contains($this->clientSecret, 'iotech_secret');
    }

    /**
     * Obtain OAuth2 Bearer Access Token (cached for 4 minutes).
     */
    public function getAccessToken(): ?string
    {
        if ($this->isDemoKey()) {
            return null;
        }

        $cacheKey = 'iotech_access_token_' . md5($this->clientId);

        return Cache::remember($cacheKey, 240, function () {
            try {
                $response = Http::asForm()
                    ->withOptions(['verify' => false])
                    ->post($this->authUrl, [
                        'client_id'     => $this->clientId,
                        'client_secret' => $this->clientSecret,
                        'grant_type'    => 'client_credentials',
                    ]);

                if ($response->successful()) {
                    return $response->json()['access_token'] ?? null;
                }

                Log::error('ioTec Auth Error: ' . $response->body());
                return null;
            } catch (\Exception $e) {
                Log::error('ioTec Auth Exception: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Initialize Mobile Money collection (or sandbox screen).
     *
     * @param  array  $data  Keys: email, phone, amount (UGX), currency, reference,
     *                       name, order_type ('vps'|'shop'|'ticket'), order_id,
     *                       callback_url
     * @return array  { success, authorization_url|message, reference }
     */
    public function initializePayment(array $data): array
    {
        $amount      = (float) ($data['amount']    ?? 0);
        $currency    = strtoupper($data['currency'] ?? 'UGX');
        $reference   = $data['reference'];
        $orderType   = $data['order_type']  ?? 'shop';
        $payerName   = $data['name']        ?? 'LUXE Customer';
        $phone       = $this->formatUgandanPhoneNumber($data['phone'] ?? '');
        $email       = $data['email']       ?? '';
        $callbackUrl = $data['callback_url'] ?? url('/');

        // ── Sandbox / Demo mode ───────────────────────────────────────────────
        if ($this->isDemoKey()) {
            session([
                'iotech_sandbox_' . $reference => [
                    'email'        => $email,
                    'phone'        => $phone,
                    'amount'       => $amount,
                    'currency'     => $currency,
                    'reference'    => $reference,
                    'name'         => $payerName,
                    'order_type'   => $orderType,
                    'order_id'     => $data['order_id'] ?? null,
                    'callback_url' => $callbackUrl,
                ]
            ]);

            return [
                'success'           => true,
                'authorization_url' => route('iotech.sandbox', ['reference' => $reference]),
                'reference'         => $reference,
            ];
        }

        // ── Live mode ─────────────────────────────────────────────────────────
        try {
            $token = $this->getAccessToken();
            if (!$token) {
                throw new \Exception('Unable to obtain ioTec authorization token.');
            }

            $endpoint = "{$this->baseUrl}/api/collections/collect";
            $payload  = [
                'category'                   => 'MobileMoney',
                'currency'                   => $currency,
                'walletId'                   => $this->walletId,
                'externalId'                 => $reference,
                'payer'                      => $phone,
                'payerName'                  => $payerName,
                'payerNote'                  => 'LUXE ' . ucfirst($orderType),
                'amount'                     => $amount,
                'payeeNote'                  => 'LUXE Networks',
                'redirectUrl'                => $callbackUrl,
                'transactionChargesCategory' => 'ChargeWallet',
            ];

            $response = Http::withToken($token)
                ->withOptions(['verify' => false])
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $resData       = $response->json();
                $transactionId = $resData['id'] ?? null;
                $payerNameRes  = $resData['payerName'] ?? null;
                $vendor        = $resData['vendor'] ?? null;
                $gwStatus      = $resData['status'] ?? 'Pending';
                $statusCode    = $resData['statusCode'] ?? null;
                $statusMessage = $resData['statusMessage'] ?? null;

                if ($transactionId) {
                    Cache::put('iotech_tx_' . $reference, $transactionId, 86400);

                    // Wait briefly so ioTec/MTN/Airtel resolves subscriber name & initial wallet check
                    try {
                        usleep(2200000); // 2.2 seconds
                        $statusCheck = Http::withToken($token)
                            ->withOptions(['verify' => false])
                            ->timeout(6)
                            ->get("{$this->baseUrl}/api/collections/status/{$transactionId}");

                        if ($statusCheck->successful()) {
                            $sData         = $statusCheck->json();
                            $payerNameRes  = $sData['payerName'] ?? $payerNameRes;
                            $vendor        = $sData['vendor'] ?? $vendor;
                            $gwStatus      = $sData['status'] ?? $gwStatus;
                            $statusCode    = $sData['statusCode'] ?? $statusCode;
                            $statusMessage = $sData['statusMessage'] ?? $statusMessage;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('ioTec initial status poll warning: ' . $e->getMessage());
                    }
                }

                // Check if mobile network immediately rejected (e.g. not-enough-funds)
                if (strtolower((string) $gwStatus) === 'failed') {
                    return [
                        'success'           => false,
                        'gateway_failed'    => true,
                        'authorization_url' => $callbackUrl,
                        'reference'         => $reference,
                        'transaction_id'    => $transactionId,
                        'payer_name'        => $payerNameRes,
                        'vendor'            => $vendor,
                        'gateway_status'    => $gwStatus,
                        'status_code'       => $statusCode,
                        'status_message'    => $statusMessage ?: 'Transaction declined by Mobile Money provider.',
                        'message'           => ($statusMessage ?: 'Mobile Money prompt declined') . ($payerNameRes ? " ({$payerNameRes})" : ''),
                    ];
                }

                // STK/USSD push sent – return callback URL and verified subscriber info
                return [
                    'success'           => true,
                    'authorization_url' => $callbackUrl,
                    'reference'         => $reference,
                    'transaction_id'    => $transactionId,
                    'payer_name'        => $payerNameRes,
                    'vendor'            => $vendor,
                    'gateway_status'    => $gwStatus,
                    'status_code'       => $statusCode,
                    'status_message'    => $statusMessage,
                ];
            }

            $errorBody = $response->json() ?? [];
            $msg       = $errorBody['message'] ?? $errorBody['error'] ?? $response->body();
            Log::warning('ioTec Collection Error: ' . $response->body());

            return ['success' => false, 'message' => 'ioTec Pay error: ' . $msg];

        } catch (\Exception $e) {
            Log::error('ioTec initializePayment Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Payment connection error: ' . $e->getMessage()];
        }
    }

    /**
     * Verify payment status.
     */
    public function verifyPayment(string $reference): array
    {
        // Sandbox verification
        if (session('iotech_sandbox_paid_' . $reference)) {
            return [
                'success' => true,
                'data'    => [
                    'status'    => 'Success',
                    'reference' => $reference,
                    'amount'    => session('iotech_sandbox_' . $reference)['amount'] ?? 0,
                    'currency'  => 'UGX',
                    'gateway'   => 'iotech',
                ],
            ];
        }

        if ($this->isDemoKey()) {
            return ['success' => false, 'message' => 'Demo transaction – pending verification.'];
        }

        try {
            $transactionId = Cache::get('iotech_tx_' . $reference);
            $token         = $this->getAccessToken();

            if (!$token) {
                return ['success' => false, 'message' => 'Could not authenticate with ioTec server.'];
            }
            if (!$transactionId) {
                return ['success' => false, 'message' => 'Awaiting transaction confirmation from ioTec.'];
            }

            $statusUrl = "{$this->baseUrl}/api/collections/status/{$transactionId}";
            $response  = Http::withToken($token)
                ->withOptions(['verify' => false])
                ->get($statusUrl);

            if ($response->successful()) {
                $data   = $response->json();
                $status = strtolower($data['status'] ?? '');

                if (in_array($status, ['success', 'successful', 'completed'])) {
                    return ['success' => true, 'data' => $data];
                }
                if (in_array($status, ['pending', 'processing', 'initiated'])) {
                    return ['success' => false, 'message' => 'Payment is still being processed.'];
                }
                return ['success' => false, 'status' => 'failed', 'message' => "Payment status: {$data['status']}."];
            }

            Log::warning('ioTec status check error: ' . $response->status() . ' ' . $response->body());
            return ['success' => false, 'message' => 'Could not reach ioTec status endpoint.'];

        } catch (\Exception $e) {
            Log::error('ioTec verifyPayment Exception: ' . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Format a phone number to Uganda MSISDN (256XXXXXXXXX).
     */
    public function formatUgandanPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/[^\d]/', '', $phone);

        if (empty($phone)) {
            return '256700000000';
        }
        if (str_starts_with($phone, '256')) {
            return $phone;
        }
        if (str_starts_with($phone, '0')) {
            return '256' . substr($phone, 1);
        }
        return '256' . $phone;
    }
}
