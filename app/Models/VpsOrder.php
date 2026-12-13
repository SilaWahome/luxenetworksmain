<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VpsOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'hostname',
        'os',
        'location',
        'vcpus',
        'ram_gb',
        'storage_gb',
        'plan_name',
        'total_price',
        'currency',
        'status',
        'paystack_reference',
        'payment_reference',
        'notes',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
