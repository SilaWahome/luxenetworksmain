<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WhatsAppBotBrainService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppBotController extends Controller
{
    protected WhatsAppBotBrainService $brain;

    public function __construct(WhatsAppBotBrainService $brain)
    {
        $this->brain = $brain;
    }

    /**
     * Handle incoming WhatsApp messages from the Baileys daemon.
     */
    public function incoming(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string',
            'name' => 'nullable|string',
        ]);

        $phone = $request->input('phone');
        $name = $request->input('name');
        $message = $request->input('message');

        try {
            $result = $this->brain->processMessage($phone, $name, $message);

            return response()->json([
                'success' => true,
                'reply' => $result['reply'],
                'country' => $result['country'],
                'category' => $result['category'],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error in WhatsAppBotController@incoming: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'reply' => "👋 Hello! We are experiencing a brief technical update. Please visit https://tech.luxenetworks.co.ke or message us shortly.",
            ], 500);
        }
    }

    /**
     * Outgoing trigger: Send a WhatsApp message to any customer from Laravel.
     */
    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required|string',
            'message' => 'required|string',
        ]);

        $botUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));

        try {
            $response = Http::timeout(10)->post("{$botUrl}/send", [
                'to' => $request->input('to'),
                'message' => $request->input('message'),
            ]);

            return response()->json($response->json(), $response->status());
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch outgoing WhatsApp message: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not connect to WhatsApp Baileys service: ' . $e->getMessage(),
            ], 503);
        }
    }

    /**
     * Check WhatsApp bot service status.
     */
    public function status()
    {
        $botUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));

        try {
            $res = Http::timeout(3)->get("{$botUrl}/status");
            return response()->json($res->json(), $res->status());
        } catch (\Throwable $e) {
            return response()->json([
                'online' => false,
                'message' => 'Baileys service not reachable on ' . $botUrl,
            ], 503);
        }
    }
}

