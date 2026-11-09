<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $items = $this->items;

        return [
            'id'          => $this->id,
            'items'       => $items->map(fn ($item) => [
                'id'       => $item->id,
                'quantity' => $item->quantity,
                'subtotal' => $item->quantity * $item->variant->price,
                'variant'  => [
                    'id'    => $item->variant->id,
                    'sku'   => $item->variant->sku,
                    'size'  => $item->variant->size,
                    'color' => $item->variant->color,
                    'price' => $item->variant->price,
                    'stock' => $item->variant->stock,
                ],
                'product'  => [
                    'id'    => $item->variant->product->id,
                    'name'  => $item->variant->product->name,
                    'slug'  => $item->variant->product->slug,
                    'image' => optional(
                        $item->variant->product->images->first(),
                        fn ($img) => asset('storage/' . $img->path)
                    ),
                ],
            ])->values(),
            'total_items' => $items->sum('quantity'),
            'subtotal'    => $items->sum(fn ($i) => $i->quantity * $i->variant->price),
        ];
    }
}
