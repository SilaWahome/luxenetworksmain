<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainOrder extends Model
{
    protected $fillable = [
        'domain_client_id',
        'reference',
        'domain_name',
        'base_price_usd',
        'markup_usd',
        'total_price_usd',
        'status',
        'payment_status',
        'paystack_reference',
        'paid_amount',
        'paid_currency',
        'paid_at',
        'nameservers',
        'cloudflare_zone_id',
        'cloudflare_status',
        'server_details',
        'registrar_notes',
        'approved_at',
        'expires_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
        'expires_at' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(DomainClient::class, 'domain_client_id');
    }
}
