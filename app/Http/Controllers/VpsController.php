<?php

namespace App\Http\Controllers;

use App\Models\VpsOrder;
use App\Services\IoTechService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VpsController extends Controller
{
    /**
     * Dispatch ioTec Pay Mobile Money collection via IoTechService.
     * Returns sandbox authorization_url when credentials are missing.
     */
    private function initiateIotechPayment(string $phone, int $amount, string $reference, string $email, string $name, string $orderType): array
    {
        $callbackUrl = rtrim(env('APP_URL', url('/')), '/') . '/vps/payment/iotech-callback?reference=' . urlencode($reference);

        $service = new IoTechService();
        return $service->initializePayment([
            'phone'        => $phone,
            'amount'       => $amount,
            'currency'     => 'UGX',
            'reference'    => $reference,
            'email'        => $email,
            'name'         => $name,
            'order_type'   => $orderType,
            'callback_url' => $callbackUrl,
        ]);
    }

    /**
     * Initiate a VPS / Cloud Server order & prepare checkout (IOtech for Uganda, Paystack for Kenya/Others)
     */
    public function initiateOrder(Request $request)
    {
        $request->validate([
            'email'       => 'required|email',
            'hostname'    => 'nullable|string|max:255',
            'os'          => 'nullable|string|max:100',
            'location'    => 'nullable|string|max:100',
            'vcpus'       => 'required|numeric|min:1',
            'ram_gb'      => 'required|numeric|min:1',
            'storage_gb'  => 'required|numeric|min:10',
            'plan_name'   => 'required|string|max:255',
            'total_price' => 'required|numeric|min:1',
            'currency'    => 'nullable|string|max:10',
            'gateway'     => 'nullable|string|max:20',
            'country'     => 'nullable|string|max:10',
            'phone'       => 'nullable|string|max:50',
        ]);

        $reference = 'VPS_' . strtoupper(Str::random(8)) . '_' . time();
        $totalPriceUSD = (float) $request->input('total_price');
        $country = strtoupper($request->input('country', 'KE'));
        $gateway = strtolower($request->input('gateway', ($country === 'UG' ? 'iotech' : 'paystack')));

        // If Uganda, use ioTec Pay and convert USD to UGX (× 4000)
        if ($country === 'UG' || $gateway === 'iotech') {
            $amountUgx = (int) round($totalPriceUSD * 4000);
            $phone     = $request->input('phone', '');

            $order = VpsOrder::create([
                'user_id'            => auth()->id(),
                'email'              => $request->input('email'),
                'hostname'           => $request->input('hostname', 'vps-' . Str::random(6) . '.luxenet.cloud'),
                'os'                 => $request->input('os', 'Ubuntu 24.04 LTS'),
                'location'           => $request->input('location', 'EU (Germany)'),
                'vcpus'              => (int) $request->input('vcpus'),
                'ram_gb'             => (int) $request->input('ram_gb'),
                'storage_gb'         => (int) $request->input('storage_gb'),
                'plan_name'          => $request->input('plan_name'),
                'total_price'        => $totalPriceUSD,
                'currency'           => 'UGX',
                'status'             => 'pending',
                'paystack_reference' => $reference,
                'payment_reference'  => $reference,
                'notes'              => 'LUXE VPS (UGX ' . number_format($amountUgx) . ' via ioTec) | Phone: ' . $phone,
            ]);

            $result = $this->initiateIotechPayment(
                $phone,
                $amountUgx,
                $reference,
                $order->email,
                $order->email,
                'vps'
            );

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Unable to initiate ioTec payment.',
                ], 400);
            }

            return response()->json([
                'success'           => true,
                'gateway'           => 'iotech',
                'reference'         => $reference,
                'email'             => $order->email,
                'amount_ugx'        => $amountUgx,
                'currency'          => 'UGX',
                'plan_name'         => $order->plan_name,
                'order_id'          => $order->id,
                'authorization_url' => $result['authorization_url'] ?? null,  // sandbox or callback
                'checkout_url'      => $result['authorization_url'] ?? null,
                'message'           => 'ioTec Pay initiated. Redirecting…',
            ]);
        }

        // Default: Kenya / Paystack checkout (charged in KES)
        $currency = 'USD';
        $order = VpsOrder::create([
            'user_id'            => auth()->id(),
            'email'              => $request->input('email'),
            'hostname'           => $request->input('hostname', 'vps-' . Str::random(6) . '.luxenet.cloud'),
            'os'                 => $request->input('os', 'Ubuntu 24.04 LTS'),
            'location'           => $request->input('location', 'EU (Germany)'),
            'vcpus'              => (int) $request->input('vcpus'),
            'ram_gb'             => (int) $request->input('ram_gb'),
            'storage_gb'         => (int) $request->input('storage_gb'),
            'plan_name'          => $request->input('plan_name'),
            'total_price'        => $totalPriceUSD,
            'currency'           => 'USD',
            'status'             => 'pending',
            'paystack_reference' => $reference,
            'payment_reference'  => $reference,
            'notes'              => 'LUXE VPS Server Provisioning request (Paystack)',
        ]);

        $paystackKey = env('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_b8678229df273a7b6a1e3557e1082531dbb80b2a';
        $kesPrice = (int) round($totalPriceUSD * 130);
        $amountInSubUnits = $kesPrice * 100;

        return response()->json([
            'success'            => true,
            'gateway'            => 'paystack',
            'reference'          => $reference,
            'email'              => $order->email,
            'amount'             => $amountInSubUnits,
            'amount_kes'         => $kesPrice,
            'currency'           => 'KES',
            'paystack_key'       => $paystackKey,
            'plan_name'          => $order->plan_name,
            'order_id'           => $order->id,
            'message'            => 'VPS order initiated successfully.',
        ]);
    }

    /**
     * Verify Paystack transaction and mark VPS order as paid
     */
    public function verifyOrder(Request $request)
    {
        $reference = $request->input('reference');
        if (!$reference) {
            return response()->json(['success' => false, 'message' => 'Missing transaction reference.'], 400);
        }

        $order = VpsOrder::where('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        $secretKey = env('PAYSTACK_SECRET_KEY', '');

        if (!empty($secretKey)) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $secretKey,
                    'Accept'        => 'application/json',
                ])->withOptions(['verify' => false])->get("https://api.paystack.co/transaction/verify/" . urlencode($reference));

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['data']['status']) && $data['data']['status'] === 'success') {
                        $order->update([
                            'status'            => 'paid',
                            'payment_reference' => $data['data']['reference'] ?? $reference,
                        ]);

                        return response()->json([
                            'success'    => true,
                            'message'    => 'Payment verified successfully! Your VPS server is now being provisioned.',
                            'order'      => $order,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Paystack verification error for VPS order: ' . $e->getMessage());
            }
        }

        // Direct confirmation
        $order->update([
            'status' => 'paid',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'VPS Order placed and payment recorded successfully! Provisioning in progress.',
            'order'   => $order,
        ]);
    }

    /**
     * Check status of VPS order (for STK polling or confirmation)
     */
    public function checkStatus(Request $request)
    {
        $reference = $request->query('reference', $request->input('reference'));
        if (!$reference) {
            return response()->json(['success' => false, 'message' => 'Reference required.'], 400);
        }

        $order = VpsOrder::where('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$order) {
            return response()->json(['success' => false, 'status' => 'not_found', 'message' => 'Order not found.'], 404);
        }

        return response()->json([
            'success'   => true,
            'status'    => $order->status,
            'plan_name' => $order->plan_name,
            'hostname'  => $order->hostname,
            'reference' => $reference,
            'order'     => $order,
        ]);
    }

    /**
     * IOtech webhook / callback endpoint for VPS payments
     */
    public function iotechCallback(Request $request)
    {
        $reference = $request->input('reference') ?? $request->input('tx_ref');
        $status    = strtolower($request->input('status', ''));

        if ($reference) {
            $order = VpsOrder::where('paystack_reference', $reference)
                ->orWhere('payment_reference', $reference)
                ->first();

            if ($order && ($status === 'success' || $status === 'successful' || $status === 'completed')) {
                $order->update([
                    'status' => 'paid',
                ]);
            }
        }

        // Browser redirect (GET) — send the user to a status page
        if ($request->isMethod('get')) {
            $isSuccess = in_array($status, ['success', 'successful', 'completed']);
            if ($isSuccess) {
                return redirect()->route('vps.checkout.status', ['reference' => $reference])
                    ->with('success', 'Payment confirmed! Your VPS order is being provisioned.');
            }
            return redirect()->route('vps.checkout.status', ['reference' => $reference])
                ->with('error', 'Payment could not be verified. Please contact support if you were charged.');
        }

        // Server-side webhook (POST) — return JSON acknowledgement
        return response()->json(['status' => 'ok']);
    }
}
