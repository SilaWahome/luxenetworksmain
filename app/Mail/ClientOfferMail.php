<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ClientOfferMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $emailSubject;
    public string $messageBody;
    public ?string $recipientName;
    public Collection $products;

    public function __construct(
        string $emailSubject,
        string $messageBody,
        ?string $recipientName = null,
        ?Collection $products = null
    ) {
        $this->emailSubject = $emailSubject;
        $this->messageBody = $messageBody;
        $this->recipientName = $recipientName;
        $this->products = $products ?? collect();
    }

    public function build()
    {
        return $this->subject($this->emailSubject)
            ->view('emails.client_offer');
    }
}

