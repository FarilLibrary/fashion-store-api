<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const PENDING   = 'pending';
public const PAID      = 'paid';
public const CANCELLED = 'cancelled';
public const EXPIRED   = 'expired';

protected $fillable = [
    'order_number', 'user_id', 'address_snapshot', 'subtotal', 'discount',
    'shipping_cost', 'grand_total', 'status', 'expired_at', 'notes',
];

protected $casts = [
    'address_snapshot' => 'array',
    'expired_at'       => 'datetime',
];

public function user() { return $this->belongsTo(User::class); }
public function items() { return $this->hasMany(OrderItem::class); }

public function payments() { return $this->hasMany(Payment::class); }

public function releaseStock(): void
{
    foreach ($this->items()->orderBy('variant_id')->get() as $item) {
        if ($item->variant_id) {
            ProductVariant::whereKey($item->variant_id)
                ->increment('stock', $item->quantity);
        }
    }
}
}
