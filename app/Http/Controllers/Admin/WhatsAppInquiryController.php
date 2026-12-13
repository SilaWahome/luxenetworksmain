<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WhatsAppInquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

if (!class_exists(\App\Models\WhatsAppInquiry::class) && file_exists(app_path('Models/WhatsAppInquiry.php'))) {
    require_once app_path('Models/WhatsAppInquiry.php');
}

class WhatsAppInquiryController extends Controller
{
    public function index(Request $request)
    {
        $query = WhatsAppInquiry::latest();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }

        $inquiries = $query->paginate(25);
        $totalIdeas = WhatsAppInquiry::where('category', 'idea')->count();
        $totalComplaints = WhatsAppInquiry::where('category', 'complaint')->count();
        $totalInquiries = WhatsAppInquiry::count();
        $products = Product::where('stock', '>', 0)->orderBy('selling_price', 'asc')->get();

        return view('admin.inquiries.index', compact('inquiries', 'totalIdeas', 'totalComplaints', 'totalInquiries', 'products'));
    }

    public function updateStatus(Request $request, WhatsAppInquiry $inquiry)
    {
        $request->validate([
            'status' => 'required|in:new,in_progress,resolved',
            'admin_notes' => 'nullable|string',
        ]);

        $inquiry->update($request->only('status', 'admin_notes'));

        return back()->with('success', 'Inquiry status updated successfully.');
    }

    /**
     * Send a direct reply to the client's WhatsApp via Baileys bot.
     */
    public function sendReply(Request $request)
    {
        $data = $request->validate([
            'phone'      => 'required|string',
            'message'    => 'required|string',
            'inquiry_id' => 'nullable|integer',
        ]);

        $cleanPhone = preg_replace('/[^0-9]/', '', $data['phone']);
        $botServiceUrl = config('services.whatsapp.bot_url', env('WHATSAPP_BOT_URL', 'http://127.0.0.1:3001'));

        try {
            $res = Http::timeout(8)->post("{$botServiceUrl}/send", [
                'to'      => $cleanPhone,
                'message' => $data['message'],
            ]);

            if (!empty($data['inquiry_id'])) {
                WhatsAppInquiry::where('id', $data['inquiry_id'])->update([
                    'reply_sent'  => $data['message'],
                    'status'      => 'resolved',
                    'admin_notes' => 'Replied via Admin Dashboard',
                ]);
            }

            if ($res->successful()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Reply sent to +' . $cleanPhone . ' on WhatsApp!',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'WhatsApp bot service returned status ' . $res->status() . '. Make sure the Baileys bot is running.',
            ], 502);
        } catch (\Throwable $e) {
            Log::warning('WhatsApp send error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Could not reach WhatsApp bot on port 3001: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(WhatsAppInquiry $inquiry)
    {
        $inquiry->delete();
        return back()->with('success', 'Record deleted successfully.');
    }
}
