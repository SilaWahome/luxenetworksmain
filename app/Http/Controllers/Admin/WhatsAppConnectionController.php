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

    /**
     * Render the Admin WhatsApp QR Scanner & Server Sync page.
     */
    public function index()
    {
        $botUrl = $this->botUrl();
        $adminNumber = config('services.whatsapp.admin_number', env('ADMIN_WHATSAPP_NUMBER', '256763206676'));

        return view('admin.whatsapp.connect', compact('botUrl', 'adminNumber'));
    }

    /**
     * Poll the live status & QR code SVG from the Baileys WhatsApp server.
     */
    public function status()
    {
        $botUrl = $this->botUrl();

        try {
            $response = Http::timeout(4)->get("{$botUrl}/qr");

            if ($response->successful()) {
                $data = $response->json() ?? [];
                return response()->json(array_merge([
                    'reachable' => true,
                    'botUrl'    => $botUrl,
                ], $data));
            }

            return response()->json([
                'reachable' => false,
                'online'    => false,
                'state'     => 'error',
                'botUrl'    => $botUrl,
                'message'   => 'WhatsApp server responded with HTTP ' . $response->status(),
            ], 502);
        } catch (\Throwable $e) {
            return response()->json([
                'reachable' => false,
                'online'    => false,
                'state'     => 'offline',
                'botUrl'    => $botUrl,
                'message'   => 'WhatsApp server is not reachable at ' . $botUrl,
            ]);
        }
    }

    /**
     * Trigger a soft reconnect / QR refresh on the WhatsApp server.
     */
    public function reconnect()
    {
        $botUrl = $this->botUrl();

        try {
            $response = Http::timeout(10)->post("{$botUrl}/reconnect");
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning('Admin WhatsApp reconnect failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Unlink current WhatsApp device, clear auth_session, and generate a new QR code.
     */
    public function logout()
    {
        $botUrl = $this->botUrl();

        try {
            $response = Http::timeout(15)->post("{$botUrl}/logout");
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning('Admin WhatsApp logout failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Request an 8-digit phone pairing code as an alternative to scanning QR.
     */
    public function pairingCode(Request $request)
    {
        $data = $request->validate([
            'phone' => 'required|string|min:10|max:20',
        ]);

        $botUrl = $this->botUrl();
        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);

        try {
            $response = Http::timeout(15)->post("{$botUrl}/pairing-code", [
                'phone' => $cleanPhone,
            ]);
            return response()->json($response->json() ?? ['success' => $response->successful()], $response->status());
        } catch (\Throwable $e) {
            Log::warning('Admin WhatsApp pairing code failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }

    /**
     * Send a quick test message to verify the synced WhatsApp connection.
     */
    public function testMessage(Request $request)
    {
        $data = $request->validate([
            'phone'   => 'required|string|min:10|max:20',
            'message' => 'required|string|max:1000',
        ]);

        $botUrl = $this->botUrl();
        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);

        try {
            $response = Http::timeout(10)->post("{$botUrl}/send", [
                'to'      => $cleanPhone,
                'message' => $data['message'],
            ]);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test message sent to +' . $cleanPhone . '!',
                ]);
            }

            return response()->json([
                'success' => false,
                'error'   => $response->json('error') ?? ('WhatsApp server returned HTTP ' . $response->status()),
            ], $response->status() >= 400 ? $response->status() : 502);
        } catch (\Throwable $e) {
            Log::warning('Admin WhatsApp test message failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error'   => 'Could not reach WhatsApp server at ' . $botUrl,
            ], 503);
        }
    }
}
