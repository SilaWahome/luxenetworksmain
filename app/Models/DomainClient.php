<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainClient extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'otp_code',
        'otp_expires_at',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'otp_code',
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime',
        'email_verified_at' => 'datetime',
    ];

    public function orders()
    {
        return $this->hasMany(DomainOrder::class)->latest();
    }

    public function vpsOrders()
    {
        return VpsOrder::whereRaw('LOWER(email) = ?', [strtolower($this->email)])->latest()->get();
    }
}
