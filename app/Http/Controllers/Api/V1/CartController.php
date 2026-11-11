<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    private function cart(Request $request): Cart
    {
        return Cart::firstOrCreate(['user_id' => $request->user()->id]);
    }

    private function loaded(Cart $cart): Cart
    {
        return $cart->load([
            'items.variant.product.images' => fn ($q) => $q->where('is_primary', true),
        ]);
    }

    private function ensureStock(ProductVariant $variant, int $qty): void
    {
        if ($qty > $variant->stock) {
            throw ValidationException::withMessages([
                'quantity' => ["Stok tidak cukup. Tersisa {$variant->stock}."],
            ]);
        }
    }

    public function index(Request $request)
    {
        return (new CartResource($this->loaded($this->cart($request))))
            ->response()->setStatusCode(200);
    }

    public function store(CartItemRequest $request)
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('is_active', true))
            ->findOrFail($request->variant_id);

        $cart = $this->cart($request);
        $item = $cart->items()->firstOrNew(['variant_id' => $variant->id]);

        $newQty = ($item->exists ? $item->quantity : 0) + $request->quantity;
        $this->ensureStock($variant, $newQty);

        $item->quantity = $newQty;
        $item->save();

        return (new CartResource($this->loaded($cart)))->response()->setStatusCode(201);
    }

    public function update(CartItemRequest $request, int $id)
    {
        $cart = $this->cart($request);
        $item = $cart->items()->with('variant')->findOrFail($id);

        $this->ensureStock($item->variant, $request->quantity);
        $item->update(['quantity' => $request->quantity]);

        return new CartResource($this->loaded($cart));
    }

    public function destroy(Request $request, int $id)
    {
        $cart = $this->cart($request);
        $cart->items()->findOrFail($id)->delete();

        return new CartResource($this->loaded($cart));
    }
}