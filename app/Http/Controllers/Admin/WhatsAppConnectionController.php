<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppConnectionController extends Controller
{
    private function botUrl(): string
    {
        return rtrim((string) config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001')), '/');
    }

    private function resolveSession(Request $request): string
    {
        $session = (string) $request->input('session', 'session1');
        return in_array($session, ['session1', 'session2'], true) ? $session : 'session1';
    }

    /**
     * Render the Admin WhatsApp QR Scanner & Multi-Session Server Sync page.
     */
    public function index()
    {
        $botUrl = $this->botUrl();
        $adminNumber = config('services.whatsapp.admin_number', env('ADMIN_WHATSAPP_NUMBER', '256763206676'));

        return view('admin.whatsapp.connect', compact('botUrl', 'adminNumber'));
    }

    /**
     * Poll live status & QR code SVGs for both WhatsApp sessions.
     */
    public function status(Request $request)
    {
        $botUrl = $this->botUrl();
        $session = $this->resolveSession($request);

        try {
            $response = Http::timeout(4)->get("{$botUrl}/qr", ['session' => $session]);

            if ($response->successful()) {
                $data = $response->json() ?? [];
                return response()->json(array_merge([
                    'reachable' => true,
                    'botUrl'    => $botUrl,
                    'session'   => $session,
                ], $data));
            }

            return response()->json([
                'reachable' => false,
                'online'    => false,
                'state'     => 'error',
                'session'   => $session,
                'botUrl'    => $botUrl,
                'message'   => 'WhatsApp server responded with HTTP ' . $response->status(),
            ], 502);
        } catch (\Throwable $e) {
            return response()->json([
                'reachable' => false,
                'online'    => false,
                'state'     => 'offline',
                'session'   => $session,
                'botUrl'    => $botUrl,
                'message'   => 'WhatsApp server is not reachable at ' . $botUrl,
            ]);
        }
    }

    /**
     * Trigger a soft reconnect / QR refresh for the selected WhatsApp session.
     */
    public function reconnect(Request $request)
    {
        $botUrl = $this->botUrl();
        $session = $this->resolveSession($request);

        try {
            $response = Http::timeout(10)->post("{$botUrl}/reconnect", ['session' => $session]);
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning("Admin WhatsApp reconnect ({$session}) failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Unlink current WhatsApp device for the selected session, clear its auth folder, and generate a fresh QR.
     */
    public function logout(Request $request)
    {
        $botUrl = $this->botUrl();
        $session = $this->resolveSession($request);

        try {
            $response = Http::timeout(15)->post("{$botUrl}/logout", ['session' => $session]);
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning("Admin WhatsApp logout ({$session}) failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Request an 8-digit phone pairing code for the selected session.
     */
    public function pairingCode(Request $request)
    {
        $data = $request->validate([
            'phone'   => 'required|string|min:10|max:20',
            'session' => 'nullable|in:session1,session2',
        ]);

        $botUrl = $this->botUrl();
        $session = $this->resolveSession($request);
        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);

        try {
            $response = Http::timeout(15)->post("{$botUrl}/pairing-code", [
                'session' => $session,
                'phone'   => $cleanPhone,
            ]);
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning("Admin WhatsApp pairing code ({$session}) failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Send a quick test message from the selected session.
     */
    public function testMessage(Request $request)
    {
        $data = $request->validate([
            'phone'   => 'required|string|min:10|max:20',
            'message' => 'required|string|max:1000',
            'session' => 'nullable|in:session1,session2',
        ]);

        $botUrl = $this->botUrl();
        $session = $this->resolveSession($request);
        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);

        try {
            $response = Http::timeout(10)->post("{$botUrl}/send", [
                'session' => $session,
                'to'      => $cleanPhone,
                'message' => $data['message'],
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => "Test message sent via {$session} to +{$cleanPhone}!",
                ]);
            }

            return response()->json([
                'success' => false,
                'error'   => $response->json('error') ?? ('WhatsApp server returned HTTP ' . $response->status()),
            ], $response->status() >= 400 ? $response->status() : 502);
        } catch (\Throwable $e) {
            Log::warning("Admin WhatsApp test message ({$session}) failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }
}
