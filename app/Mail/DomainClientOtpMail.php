<?php

namespace App\Mail;

use App\Models\DomainClient;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DomainClientOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public DomainClient $client;
    public string $otpCode;

    public function __construct(DomainClient $client, string $otpCode)
    {
        $this->client = $client;
        $this->otpCode = $otpCode;
    }

    public function build()
    {
        return $this->subject('Your LuxeNetworks Verification OTP: ' . $this->otpCode)
            ->view('emails.domain_client_otp');
    }
}

