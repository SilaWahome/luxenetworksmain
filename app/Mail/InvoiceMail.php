<?php

namespace App\Mail;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public Invoice $invoice;
    public ?string $customMessage;

    public function __construct(Invoice $invoice, ?string $customMessage = null)
    {
        $this->invoice = $invoice->loadMissing('items');
        $this->customMessage = $customMessage ? trim($customMessage) : null;
    }

    public function build()
    {
        $pdfOutput = Pdf::loadView('admin.invoices.pdf', [
            'invoice' => $this->invoice,
        ])->output();

        $filename = ($this->invoice->invoice_number ?: 'invoice') . '.pdf';

        return $this->subject('Invoice ' . $this->invoice->invoice_number . ' from Luxenet')
            ->view('emails.invoice')
            ->attachData($pdfOutput, $filename, [
                'mime' => 'application/pdf',
            ]);
    }
}

