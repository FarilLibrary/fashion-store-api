<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'provider', 'transaction_id', 'snap_token', 'redirect_url',
        'payment_type', 'amount', 'status', 'paid_at', 'raw_payload',
    ];
    
    protected $casts = [
        'paid_at'     => 'datetime',
        'raw_payload' => 'array',
    ];
    
    public function order() { return $this->belongsTo(Order::class); }}
