<?php

namespace App\Http\Controllers;

use App\Models\MeetGreetSlide;
use App\Models\MeetGreetAnnouncement;
use App\Models\MeetGreetApplication;
use App\Models\Setting;
use App\Services\IoTechService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SQLite3;

class MeetGreetController extends Controller
{
    // Frontend View
    public function index()
    {
        $slides = MeetGreetSlide::orderBy('order')->get();
        $announcements = MeetGreetAnnouncement::where('is_active', true)->latest()->get();
        $settings = Setting::whereIn('key', ['event_title', 'event_date', 'event_time', 'event_location', 'event_ticket_price'])->get()->pluck('value', 'key');
        return view('meet-greet', compact('slides', 'announcements', 'settings'));
    }

    public function showRegister()
    {
        $settings = Setting::whereIn('key', ['event_title', 'event_date', 'event_time', 'event_location', 'event_ticket_price'])->get()->pluck('value', 'key');

        $location = $settings['event_location'] ?? 'Kampala Tech Meetup';
        $date     = $settings['event_date']     ?? 'TBA';
        $time     = $settings['event_time']     ?? 'TBA';
        $activeInstance = "{$location} ({$date} @ {$time})";

        // Price in USD (stored in Settings); converted at checkout
        $priceUsd = floatval($settings['event_ticket_price'] ?? 0);
        $priceUgx = (int) round($priceUsd * 4000);
        $priceKes = (int) round($priceUsd * 130);

        return view('meet-greet.register', compact('settings', 'activeInstance', 'priceUsd', 'priceUgx', 'priceKes'));
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function getDb(): \SQLite3
    {
        $path = public_path('Techmeet/database.sqlite');
        $db   = new \SQLite3($path);
        // Ensure schema
        $db->exec("CREATE TABLE IF NOT EXISTS confirmations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            phone TEXT, name TEXT, email TEXT,
            payment_ref TEXT, payment_provider TEXT DEFAULT 'iotech',
            amount_paid REAL DEFAULT 0.00,
            status TEXT DEFAULT 'pending',
            is_downloaded INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        // Add email column if missing
        $cols = $db->query("PRAGMA table_info(confirmations)");
        $existing = [];
        while ($c = $cols->fetchArray()) { $existing[] = $c['name']; }
        if (!in_array('email', $existing)) {
            $db->exec("ALTER TABLE confirmations ADD COLUMN email TEXT");
        }
        return $db;
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strpos($phone, '254') === 0) { $phone = '0' . substr($phone, 3); }
        if (strpos($phone, '256') === 0) { $phone = '0' . substr($phone, 3); }
        if (strlen($phone) == 9 && $phone[0] !== '0') { $phone = '0' . $phone; }
        return $phone;
    }

    /**
     * Initiate ioTec Pay Mobile Money collection via IoTechService.
     * Returns sandbox authorization_url when credentials are missing/demo.
     */
    private function initiateIotechPayment(string $phone, int $amount, string $reference, string $email, string $name): array
    {
        $callbackUrl = rtrim(env('APP_URL', url('/')), '/') . '/meet-greet/payment/iotech-callback?reference=' . urlencode($reference);

        $service = new IoTechService();
        return $service->initializePayment([
            'phone'        => $phone,
            'amount'       => $amount,
            'currency'     => 'UGX',
            'reference'    => $reference,
            'email'        => $email,
            'name'         => $name,
            'order_type'   => 'ticket',
            'callback_url' => $callbackUrl,
        ]);
    }

    // ── Payment: Initiate ────────────────────────────────────────────────────
    public function initiatePayment(Request $request)
    {
        $name       = trim($request->input('name', ''));
        $email      = trim($request->input('email', ''));
        $phone      = $this->normalizePhone(trim($request->input('phone', '')));
        $org        = trim($request->input('org', ''));
        $motivation = trim($request->input('motivation', ''));
        $payMethod  = $request->input('pay_method', 'iotech'); // 'iotech' | 'paystack' | 'free'
        $payPhone   = $this->normalizePhone(trim($request->input('pay_phone', $phone)));

        if (!$name || !$phone) {
            return response()->json(['success' => false, 'message' => 'Name and phone are required.']);
        }

        // Fetch price
        $priceUsd = floatval(Setting::where('key', 'event_ticket_price')->value('value') ?? 0);
        $priceUgx = (int) round($priceUsd * 4000);
        $priceKes = (int) round($priceUsd * 130);
        $eventTitle = Setting::where('key', 'event_title')->value('value') ?? 'Techmeet';
        $event      = Setting::where('key', 'event_location')->value('value') ?? 'Event';

        // Save to MeetGreetApplication
        try {
            MeetGreetApplication::firstOrCreate(
                ['phone' => $phone],
                ['name' => $name, 'email' => $email, 'organization' => $org, 'motivation' => $motivation, 'event' => $event]
            );
        } catch (\Exception $e) { /* non-fatal */ }

        $db = $this->getDb();

        // Check for existing confirmed ticket
        $check = $db->prepare('SELECT id, name FROM confirmations WHERE phone = :phone AND status = "confirmed" LIMIT 1');
        $check->bindValue(':phone', $phone, SQLITE3_TEXT);
        $existing = $check->execute()->fetchArray(SQLITE3_ASSOC);
        if ($existing) {
            return response()->json([
                'success'   => true,
                'already'   => true,
                'ticket_id' => '#TM-' . str_pad($existing['id'], 4, '0', STR_PAD_LEFT),
                'name'      => $existing['name'],
            ]);
        }

        // ── FREE ──────────────────────────────────────────────
        if ($priceUsd <= 0) {
            $ref  = 'FREE-' . strtoupper(Str::random(8));
            $stmt = $db->prepare('INSERT INTO confirmations (phone, name, email, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :email, :ref, "free", 0, "confirmed")');
            $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
            $stmt->bindValue(':name',  $name,  SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':ref',   $ref,   SQLITE3_TEXT);
            $stmt->execute();
            $newId = $db->lastInsertRowID();
            return response()->json([
                'success'   => true,
                'free'      => true,
                'ticket_id' => '#TM-' . str_pad($newId, 4, '0', STR_PAD_LEFT),
                'name'      => $name,
            ]);
        }

        // ── PAYSTACK (pending — popup handled client-side) ─────
        $reference = 'TM-' . strtoupper(Str::random(10));

        if ($payMethod === 'paystack') {
            // Delete any stale pending record
            $db->exec("DELETE FROM confirmations WHERE phone = '" . SQLite3::escapeString($phone) . "' AND status = 'pending'");
            $stmt = $db->prepare('INSERT INTO confirmations (phone, name, email, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :email, :ref, "paystack", :amount, "pending")');
            $stmt->bindValue(':phone',  $phone,   SQLITE3_TEXT);
            $stmt->bindValue(':name',   $name,    SQLITE3_TEXT);
            $stmt->bindValue(':email',  $email,   SQLITE3_TEXT);
            $stmt->bindValue(':ref',    $reference, SQLITE3_TEXT);
            $stmt->bindValue(':amount', $priceKes,  SQLITE3_FLOAT);
            $stmt->execute();
            return response()->json([
                'success'   => true,
                'pending'   => true,
                'reference' => $reference,
                'message'   => 'Paystack checkout ready.',
            ]);
        }

        // ── IOTECH ────────────────────────────────────────────────
        $push = $this->initiateIotechPayment($payPhone, $priceUgx, $reference, $email, $name);

        if (!$push['success']) {
            return response()->json(['success' => false, 'message' => $push['message'] ?? 'IOtech payment failed.']);
        }

        // Save pending record
        $db->exec("DELETE FROM confirmations WHERE phone = '" . SQLite3::escapeString($phone) . "' AND status = 'pending'");
        $stmt = $db->prepare('INSERT INTO confirmations (phone, name, email, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :email, :ref, "iotech", :amount, "pending")');
        $stmt->bindValue(':phone',  $phone,     SQLITE3_TEXT);
        $stmt->bindValue(':name',   $name,      SQLITE3_TEXT);
        $stmt->bindValue(':email',  $email,     SQLITE3_TEXT);
        $stmt->bindValue(':ref',    $reference, SQLITE3_TEXT);
        $stmt->bindValue(':amount', $priceUgx,  SQLITE3_FLOAT);
        $stmt->execute();

        // Return authorization_url (sandbox screen or live callback)
        $redirectUrl = $push['authorization_url'] ?? null;
        return response()->json([
            'success'           => true,
            'pending'           => true,
            'reference'         => $reference,
            'authorization_url' => $redirectUrl,
            'checkout_url'      => $redirectUrl,  // backward compat
        ]);
    }

    // ── Payment: Poll status ─────────────────────────────────────────────────
    public function checkPayment(Request $request)
    {
        $ref = $request->query('reference', '');
        if (!$ref) { return response()->json(['success' => false, 'message' => 'Reference required.']); }

        try {
            $db   = $this->getDb();
            $stmt = $db->prepare('SELECT id, name, status FROM confirmations WHERE payment_ref = :ref LIMIT 1');
            $stmt->bindValue(':ref', $ref, SQLITE3_TEXT);
            $row  = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

            if (!$row) { return response()->json(['success' => false, 'status' => 'not_found', 'message' => 'Payment record not found.']); }

            if ($row['status'] === 'confirmed') {
                return response()->json([
                    'success'   => true,
                    'status'    => 'confirmed',
                    'ticket_id' => '#TM-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT),
                    'name'      => $row['name'],
                ]);
            } elseif ($row['status'] === 'failed') {
                return response()->json(['success' => false, 'status' => 'failed', 'message' => 'Payment failed or cancelled.']);
            }
            return response()->json(['success' => true, 'status' => 'pending', 'message' => 'Waiting for confirmation...']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // ── Payment: Verify Paystack (client calls after popup success) ──────────
    public function verifyPaystack(Request $request)
    {
        $ref        = $request->query('reference', '');
        $secretKey  = env('PAYSTACK_SECRET_KEY', '');

        if (!$ref) { return response()->json(['success' => false, 'message' => 'Reference required.']); }
        if (!$secretKey) { return response()->json(['success' => false, 'message' => 'Paystack not configured.']); }

        $ch = curl_init('https://api.paystack.co/transaction/verify/' . urlencode($ref));
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secretKey, 'Accept: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($err) { return response()->json(['success' => false, 'message' => 'Verification request failed.']); }

        $data = json_decode($raw, true);
        Log::info('Paystack verify', ['ref' => $ref, 'status' => $data['data']['status'] ?? null]);

        if (($data['data']['status'] ?? '') === 'success') {
            try {
                $db   = $this->getDb();
                $stmt = $db->prepare('UPDATE confirmations SET status = "confirmed" WHERE payment_ref = :ref AND status = "pending"');
                $stmt->bindValue(':ref', $ref, SQLITE3_TEXT);
                $stmt->execute();

                $row = $db->prepare('SELECT id, name FROM confirmations WHERE payment_ref = :ref LIMIT 1');
                $row->bindValue(':ref', $ref, SQLITE3_TEXT);
                $r = $row->execute()->fetchArray(SQLITE3_ASSOC);

                return response()->json([
                    'success'   => true,
                    'status'    => 'confirmed',
                    'ticket_id' => '#TM-' . str_pad($r['id'], 4, '0', STR_PAD_LEFT),
                    'name'      => $r['name'],
                ]);
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        return response()->json(['success' => false, 'status' => 'failed', 'message' => 'Payment not confirmed. Status: ' . ($data['data']['status'] ?? 'unknown')]);
    }

    // ── Payment: IOtech Webhook Callback ─────────────────────────────────────
    public function iotechCallback(Request $request)
    {
        $raw  = $request->getContent();
        $data = json_decode($raw, true) ?: $request->all();
        Log::info('IOtech callback', ['data' => $data]);

        $reference = $data['reference'] ?? $data['order_id'] ?? $data['ref'] ?? '';
        $status    = strtolower($data['status'] ?? $data['payment_status'] ?? '');

        if (!$reference) { return response()->json(['error' => 'Reference missing'], 400); }

        try {
            $db   = $this->getDb();
            $newStatus = in_array($status, ['success','successful','completed','paid']) ? 'confirmed' : 'failed';
            $stmt = $db->prepare('UPDATE confirmations SET status = :status WHERE payment_ref = :ref AND status = "pending"');
            $stmt->bindValue(':status', $newStatus, SQLITE3_TEXT);
            $stmt->bindValue(':ref',    $reference,  SQLITE3_TEXT);
            $stmt->execute();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // ── Payment: Paystack Webhook ─────────────────────────────────────────────
    public function paystackCallback(Request $request)
    {
        $raw       = $request->getContent();
        $secretKey = env('PAYSTACK_SECRET_KEY', '');
        $hash      = hash_hmac('sha512', $raw, $secretKey);

        if ($hash !== $request->header('X-Paystack-Signature')) {
            Log::warning('Paystack webhook signature mismatch');
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($raw, true);
        Log::info('Paystack webhook', ['event' => $event['event'] ?? null]);

        if (($event['event'] ?? '') === 'charge.success') {
            $ref = $event['data']['reference'] ?? '';
            if ($ref) {
                try {
                    $db   = $this->getDb();
                    $stmt = $db->prepare('UPDATE confirmations SET status = "confirmed" WHERE payment_ref = :ref AND status = "pending"');
                    $stmt->bindValue(':ref', $ref, SQLITE3_TEXT);
                    $stmt->execute();
                } catch (\Exception $e) { Log::error('Paystack webhook DB error', ['e' => $e->getMessage()]); }
            }
        }
        return response()->json(['success' => true]);
    }

    // ── Mark Downloaded ───────────────────────────────────────────────────────
    public function markDownloaded(Request $request)
    {
        $phone = $this->normalizePhone($request->input('phone', ''));
        if (!$phone) { return response()->json(['success' => false]); }
        try {
            $db   = $this->getDb();
            $stmt = $db->prepare('UPDATE confirmations SET is_downloaded = 1 WHERE phone = :phone');
            $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
            $stmt->execute();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // Handle Applications
    public function apply(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'organization' => 'nullable|string|max:255',
            'motivation' => 'nullable|string',
            'event' => 'required|string|max:255',
        ]);

        $application = MeetGreetApplication::create($validated);

        $phoneRaw = $validated['phone'] ?? '';
        $phoneNorm = preg_replace('/[^0-9]/', '', $phoneRaw);
        if (strpos($phoneNorm, '256') === 0) {
            $phoneNorm = '0' . substr($phoneNorm, 3);
        }
        if (strlen($phoneNorm) == 9 && $phoneNorm[0] != '0') {
            $phoneNorm = '0' . $phoneNorm;
        }

        if (!empty($phoneNorm)) {
            try {
                $dbPath = public_path('Techmeet/database.sqlite');
                if (file_exists($dbPath)) {
                    $db = new \SQLite3($dbPath);
                    $ticketPrice = floatval(Setting::where('key', 'event_ticket_price')->value('value') ?? 0);
                    
                    $check = $db->prepare('SELECT id, status FROM confirmations WHERE phone = :phone LIMIT 1');
                    $check->bindValue(':phone', $phoneNorm, SQLITE3_TEXT);
                    $res = $check->execute();
                    $existing = $res->fetchArray(SQLITE3_ASSOC);
                    
                    if (!$existing) {
                        $initialStatus = ($ticketPrice <= 0) ? 'confirmed' : 'pending';
                        $stmt = $db->prepare('INSERT INTO confirmations (phone, name, email, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :email, :ref, "iotech", :amount, :status)');
                        $stmt->bindValue(':phone',  $phoneNorm, SQLITE3_TEXT);
                        $stmt->bindValue(':name',   $validated['name'], SQLITE3_TEXT);
                        $stmt->bindValue(':email',  $validated['email'], SQLITE3_TEXT);
                        $stmt->bindValue(':ref',    'REG-' . strtoupper(uniqid()), SQLITE3_TEXT);
                        $stmt->bindValue(':amount', $ticketPrice, SQLITE3_FLOAT);
                        $stmt->bindValue(':status', $initialStatus, SQLITE3_TEXT);
                        $stmt->execute();
                    }
                }
            } catch (\Exception $e) {
                // Silently handle if database locked
            }
        }

        $ticketPrice = floatval(Setting::where('key', 'event_ticket_price')->value('value') ?? 0);
        if ($ticketPrice > 0) {
            return redirect()->route('meet-greet.register')->with('info', 'Registration details received. Please complete your ticket payment below.');
        }

        return redirect()->route('meet-greet.register')->with('success', 'Registration submitted successfully! You can claim your free ticket below.');
    }

    // Admin Management Dashboard
    public function adminIndex()
    {
        $slides = MeetGreetSlide::orderBy('order')->get();
        $announcements = MeetGreetAnnouncement::latest()->get();
        $applications = MeetGreetApplication::latest()->get();
        $settings = Setting::whereIn('key', ['event_title', 'event_date', 'event_time', 'event_location', 'event_ticket_price'])->get()->pluck('value', 'key');
        
        return view('admin.meet-greet.index', compact('slides', 'announcements', 'applications', 'settings'));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'event_title' => 'required|string|max:255',
            'event_date' => 'required|date',
            'event_time' => 'required',
            'event_location' => 'required|string',
            'event_ticket_price' => 'nullable|numeric|min:0',
        ]);

        // Format to uppercase "M d, Y" e.g. "APR 06, 2026"
        $formattedDate = strtoupper(date('M d, Y', strtotime($data['event_date'])));
        
        // Format to "g:i A" e.g. "2:30 PM"
        $formattedTime = date('g:i A', strtotime($data['event_time']));

        $data['event_date'] = $formattedDate;
        $data['event_time'] = $formattedTime;
        $data['event_ticket_price'] = $data['event_ticket_price'] ?? 0;

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Sync with Techmeet config.json
        $configPath = public_path('Techmeet/config.json');
        file_put_contents($configPath, json_encode($data, JSON_PRETTY_PRINT));

        return back()->with('success', 'Event settings and ticket details updated successfully.');
    }

    // Manage Slides
    public function storeSlide(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:10240',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'order' => 'nullable|integer',
        ]);

        $path = $request->file('image')->store('meet-greet', 'public');

        MeetGreetSlide::create([
            'image' => $path,
            'title' => $request->title,
            'description' => $request->description,
            'order' => $request->order ?? 0,
        ]);

        return back()->with('success', 'Event slide added successfully.');
    }

    public function deleteSlide(MeetGreetSlide $slide)
    {
        if (Storage::disk('public')->exists($slide->image)) {
            Storage::disk('public')->delete($slide->image);
        }
        $slide->delete();
        return back()->with('success', 'Slide removed.');
    }

    // Manage Announcements
    public function storeAnnouncement(Request $request)
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        MeetGreetAnnouncement::create([
            'content' => $request->content,
            'is_active' => true,
        ]);

        return back()->with('success', 'Announcement published.');
    }

    public function toggleAnnouncement(MeetGreetAnnouncement $announcement)
    {
        $announcement->update(['is_active' => !$announcement->is_active]);
        return back()->with('success', 'Announcement status updated.');
    }

    public function deleteAnnouncement(MeetGreetAnnouncement $announcement)
    {
        $announcement->delete();
        return back()->with('success', 'Announcement deleted.');
    }

    // Manage Applications
    public function updateApplicationStatus(Request $request, MeetGreetApplication $application)
    {
        $request->validate([
            'status' => 'required|in:pending,approved,declined'
        ]);

        $application->update(['status' => $request->status]);

        return back()->with('success', 'Application status updated to ' . ucfirst($request->status));
    }

    public function deleteApplication(MeetGreetApplication $application)
    {
        $application->delete();
        return back()->with('success', 'Application record removed.');
    }

    public function exportApplications()
    {
        $applications = MeetGreetApplication::all();
        $fileName = 'meet_greet_applicants_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['ID', 'Full Name', 'Email Address', 'Phone Number', 'Organization', 'Motivation', 'Status', 'Registered At'];

        $callback = function() use($applications, $columns) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM to ensure Excel opens non-ASCII characters correctly
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($file, $columns);

            foreach ($applications as $app) {
                fputcsv($file, [
                    $app->id,
                    $app->name,
                    $app->email,
                    $app->phone,
                    $app->organization ?? '-',
                    $app->motivation ?? '-',
                    ucfirst($app->status),
                    $app->created_at ? $app->created_at->format('Y-m-d H:i:s') : '-'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
