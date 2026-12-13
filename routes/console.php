<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Models\Blog;
use App\Models\User;
use App\Mail\BlogSharedMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:set-password {email} {password}', function ($email, $password) {
    $user = User::where('email', $email)->first();
    if (!$user) {
        $this->error("User with email {$email} not found!");
        return 1;
    }
    $user->password = \Illuminate\Support\Facades\Hash::make($password);
    $user->save();
    $this->info("Password for {$email} successfully updated and hashed with Bcrypt!");
    return 0;
})->purpose('Reset and properly hash a user password');

Artisan::command('user:inspect {email}', function ($email) {
    $user = User::where('email', $email)->first();
    if (!$user) {
        $this->error("User not found!");
        return 1;
    }
    $this->info("User ID: {$user->id}");
    $this->info("Email: {$user->email}");
    $this->info("Password length: " . strlen($user->password ?? ''));
    $this->info("Password start: " . substr($user->password ?? '', 0, 10));
    $info = password_get_info($user->password ?? '');
    $this->info("Algo: " . ($info['algoName'] ?? 'unknown'));
    return 0;
})->purpose('Inspect user password hash format');

// Daily cron job at 9 AM to send any blogs published in the last 24 hours to subscribers
Schedule::call(function () {
    // Get blogs created in the last 24 hours
    $recentBlogs = Blog::where('created_at', '>=', Carbon::now()->subHours(24))->get();

    if ($recentBlogs->isNotEmpty()) {
        $subscribers = \App\Models\Subscriber::all();

        foreach ($recentBlogs as $blog) {
            foreach ($subscribers as $sub) {
                Mail::to($sub->email)->queue(new BlogSharedMail($blog, $sub->id));
            }
        }
    }
})->dailyAt('09:00');

// Background watcher to automatically push the WhatsApp receipt with the official M-Pesa / Telecom receipt code (e.g. UFHJ08GBEQ)
// as soon as the customer completes their PIN prompt on their phone.
Artisan::command('whatsapp:watch-payment {reference}', function (string $reference) {
    $controller = app(\App\Http\Controllers\WhatsAppPaymentController::class);
    $brain = new \App\Services\WhatsAppBotBrainService();

    // Poll every 4 seconds for up to ~72 seconds (18 iterations)
    for ($i = 0; $i < 18; $i++) {
        sleep(4);

        $payment = \App\Models\WhatsAppPayment::where('reference', $reference)
            ->orWhere('paystack_reference', $reference)
            ->orWhere('payment_reference', $reference)
            ->first();

        if (!$payment) {
            return 0;
        }

        if ($payment->status === 'paid') {
            // Ensure receipt number is populated if missing
            if (empty($payment->metadata['mpesa_receipt'])) {
                $info = $brain->fetchGatewayReceiptAndStatus($payment);
                if (!empty($info['receipt_number'])) {
                    $meta = $payment->metadata ?? [];
                    $meta['mpesa_receipt'] = $info['receipt_number'];
                    $payment->update([
                        'payment_reference' => $info['receipt_number'],
                        'metadata'          => $meta,
                    ]);
                }
            }
            return 0;
        }

        $info = $brain->fetchGatewayReceiptAndStatus($payment);
        if (($info['status'] ?? '') === 'paid') {
            $controller->finalizePaidWhatsAppPayment($payment, $info['receipt_number'] ?? null);
            $this->info("Payment {$reference} confirmed! Receipt: " . ($info['receipt_number'] ?? 'N/A'));
            return 0;
        }

        if (($info['status'] ?? '') === 'failed') {
            return 0;
        }
    }

    return 0;
})->purpose('Watch a pending WhatsApp payment and automatically send the M-Pesa / Telecom receipt code upon completion');

