<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class IotechSandboxController extends Controller
{
    /**
     * Display the interactive ioTec Pay MoMo sandbox screen.
     */
    public function show(string $reference)
    {
        $sessionData = session('iotech_sandbox_' . $reference);

        if (!$sessionData) {
            return redirect()->route('home')->with('error', 'ioTec payment session expired or invalid reference.');
        }

        return view('checkout.iotech_sandbox', compact('sessionData', 'reference'));
    }

    /**
     * Simulate PIN authorisation → mark session as paid → redirect to callback.
     */
    public function processPayment(Request $request, string $reference)
    {
        $sessionData = session('iotech_sandbox_' . $reference);

        if (!$sessionData) {
            return redirect()->route('home')->with('error', 'ioTec payment session expired.');
        }

        session(['iotech_sandbox_paid_' . $reference => true]);

        $callbackUrl = $sessionData['callback_url'];

        return redirect($callbackUrl)->with('success', 'ioTec Mobile Money Test Payment Successful!');
    }

    /**
     * Customer cancelled the sandbox payment.
     */
    public function cancel(string $reference)
    {
        return redirect('/')->with('error', 'ioTec payment was cancelled.');
    }
}
