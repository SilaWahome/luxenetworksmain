<?php

namespace App\Mail;

use App\Models\DomainOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DomainOrderDetailsMail extends Mailable
{
    use Queueable, SerializesModels;

    public DomainOrder $order;
    public string $headline;

    public function __construct(DomainOrder $order, string $headline = 'Thank You for Your Domain Order!')
    {
        $this->order = $order->loadMissing('client');
        $this->headline = $headline;
    }

    public function build()
    {
        return $this->subject($this->headline . ' — ' . $this->order->domain_name)
            ->view('emails.domain_order_details');
    }
}

