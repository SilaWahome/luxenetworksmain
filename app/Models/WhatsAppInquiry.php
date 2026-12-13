<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppInquiry extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_inquiries';

    protected $fillable = [
        'phone',
        'name',
        'country',
        'category',
        'service',
        'message',
        'reply_sent',
        'status',
        'forwarded_to_admin',
        'admin_notes',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'forwarded_to_admin' => 'boolean',
    ];
}

