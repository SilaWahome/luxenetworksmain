<?php

namespace App\Services;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\Subscriber;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class InvoiceMailer
{
    /**
     * Send an invoice PDF directly to the client using the configured Resend API mailer.
     *
     * @return array{ok: bool, message: string, email?: string}
     */
    public function send(Invoice $invoice, ?string $recipientEmail = null, ?string $customMessage = null): array
    {
        $email = strtolower(trim((string) ($recipientEmail ?: $invoice->client_email)));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok' => false,
                'message' => 'A valid client email address is required to send this invoice.',
            ];
        }

        if (empty(config('services.resend.key'))) {
            return [
                'ok' => false,
                'message' => 'RESEND_API_KEY is not configured in .env. Please add it to send invoices via Resend.',
            ];
        }

        $invoice->loadMissing('items');

        if ($invoice->client_email !== $email) {
            $invoice->update(['client_email' => $email]);
        }

        Subscriber::firstOrCreate(
            ['email' => $email],
            ['name' => $invoice->person_name ?: $invoice->company_name]
        );

        try {
            $sent = Mail::mailer('resend')
                ->to($email)
                ->send(new InvoiceMail($invoice, $customMessage));

            $messageId = $sent?->getMessageId();

            Log::info('Resend invoice sent', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'email' => $email,
                'resend_id' => $messageId,
            ]);

            $idNote = $messageId ? " (Resend ID: {$messageId})" : '';

            return [
                'ok' => true,
                'email' => $email,
                'resend_id' => $messageId,
                'message' => "Invoice {$invoice->invoice_number} sent to {$email} via Resend{$idNote}.",
            ];
        } catch (\Throwable $e) {
            Log::error('Resend invoice send failed', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Failed to send invoice via Resend: ' . $e->getMessage(),
            ];
        }
    }
}

