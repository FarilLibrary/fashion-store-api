<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'order_number'  => $this->order_number,
            'status'        => $this->status,
            'subtotal'      => $this->subtotal,
            'discount'      => $this->discount,
            'shipping_cost' => $this->shipping_cost,
            'grand_total'   => $this->grand_total,
            'address'       => $this->address_snapshot,
            'notes'         => $this->notes,
            'expired_at'    => $this->expired_at,
            'created_at'    => $this->created_at,
            'items'         => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id'            => $i->id,
                'product_name'  => $i->product_name,
                'variant_label' => $i->variant_label,
                'price'         => $i->price,
                'quantity'      => $i->quantity,
                'subtotal'      => $i->subtotal,
            ])),
        ];    }
}
