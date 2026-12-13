<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppPayment extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_payments';

    protected $fillable = [
        'reference',
        'phone',
        'customer_name',
        'amount',
        'currency',
        'gateway',
        'purpose',
        'status',
        'paid_at',
        'paystack_reference',
        'payment_reference',
        'metadata',
    ];

    protected $casts = [
        'amount'   => 'float',
        'paid_at'  => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Get formatted amount with currency.
     */
    public function getFormattedAmountAttribute(): string
    {
        return $this->currency . ' ' . number_format($this->amount, $this->currency === 'UGX' ? 0 : 2);
    }
}

