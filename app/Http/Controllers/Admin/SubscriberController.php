<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ClientOfferMail;
use Illuminate\Http\Request;
use App\Models\Subscriber;
use App\Models\Blog;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SubscriberController extends Controller
{
    public function index()
    {
        $subscribers = Subscriber::orderBy('id', 'asc')->get();
        $blogs = Blog::where('is_published', true)->orderBy('created_at', 'desc')->get();
        $products = Product::orderBy('name')->get();
        $invoiceClientCount = Invoice::whereNotNull('client_email')
            ->where('client_email', '!=', '')
            ->distinct('client_email')
            ->count('client_email');
        $totalSubscribers = $subscribers->count();

        return view('admin.subscribers.index', compact(
            'subscribers',
            'blogs',
            'products',
            'invoiceClientCount',
            'totalSubscribers'
        ));
    }

    /**
     * Email collected invoice clients and/or subscribers about new services & shop offers via Resend.
     */
    public function sendOffer(Request $request)
    {
        $request->validate([
            'audience' => 'required|in:invoice_clients,subscribers,all',
            'subject' => 'required|string|max:200',
            'message' => 'required|string',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:shop_products,id',
            'batch_limit' => 'nullable|integer|min:1|max:500',
        ]);

        $recipients = [];

        if (in_array($request->audience, ['invoice_clients', 'all'], true)) {
            $invoices = Invoice::whereNotNull('client_email')
                ->where('client_email', '!=', '')
                ->orderBy('id', 'desc')
                ->get();

            foreach ($invoices as $inv) {
                $email = strtolower(trim($inv->client_email));
                if (filter_var($email, FILTER_VALIDATE_EMAIL) && !isset($recipients[$email])) {
                    $recipients[$email] = $inv->person_name ?: $inv->company_name;
                }
            }
        }

        if (in_array($request->audience, ['subscribers', 'all'], true)) {
            foreach (Subscriber::orderBy('id', 'asc')->get() as $sub) {
                $email = strtolower(trim($sub->email));
                if (filter_var($email, FILTER_VALIDATE_EMAIL) && !isset($recipients[$email])) {
                    $recipients[$email] = $sub->name;
                }
            }
        }

        if (empty($recipients)) {
            return back()->with('error', 'No valid client emails found for the selected audience.');
        }

        $limit = (int) ($request->input('batch_limit') ?: 100);
        $recipients = array_slice($recipients, 0, $limit, true);

        $products = !empty($request->product_ids)
            ? Product::whereIn('id', $request->product_ids)->get()
            : collect();

        $useResend = !empty(config('services.resend.key'));
        $mailerName = $useResend ? 'resend' : config('mail.default');

        $sent = 0;
        $failed = 0;

        foreach ($recipients as $email => $name) {
            try {
                Mail::mailer($mailerName)
                    ->to($email)
                    ->send(new ClientOfferMail($request->subject, $request->message, $name, $products));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Failed to send client offer email', [
                    'email' => $email,
                    'mailer' => $mailerName,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $viaLabel = $useResend ? 'Resend' : strtoupper($mailerName) . ' (set RESEND_API_KEY in .env to send via Resend)';

        if ($sent === 0) {
            return back()->with('error', "Failed to send offer emails ({$failed} failed). Check logs and RESEND_API_KEY.");
        }

        $msg = "Sent {$sent} client offer email(s) via {$viaLabel}.";
        if ($failed > 0) {
            $msg .= " ({$failed} failed — see logs.)";
        }

        return back()->with('success', $msg);
    }

    /**
     * Broadcast a selected blog to a batch of subscribers based on daily quota.
     */
    public function broadcast(Request $request)
    {
        $request->validate([
            'blog_id' => 'required|exists:blogs,id',
        ]);

        $blog = Blog::findOrFail($request->blog_id);

        return app(BlogController::class)->shareWithGoogle($request, $blog);
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:subscribers,email',
            'name' => 'nullable|string|max:255'
        ]);

        Subscriber::create($request->only('email', 'name'));

        return back()->with('success', 'Subscriber added successfully.');
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();
        return back()->with('success', 'Subscriber removed successfully.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt'
        ]);

        $path = $request->file('file')->getRealPath();
        $data = array_map('str_getcsv', file($path));

        // Skip header row if exists by checking if first element is 'email' or similar
        // Let's just blindly import if valid email
        $importedCount = 0;
        foreach ($data as $row) {
            if (isset($row[0])) {
                $email = trim($row[0]);
                $name = isset($row[1]) ? trim($row[1]) : null;

                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    Subscriber::firstOrCreate(
                        ['email' => $email],
                        ['name' => $name]
                    );
                    $importedCount++;
                }
            }
        }

        return back()->with('success', "$importedCount subscribers imported successfully.");
    }
}
