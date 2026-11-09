<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const SHIPPING_COST = 15000; // sementara, nanti diganti ongkir asli

    public function index(Request $request)
    {
        return OrderResource::collection(
            $request->user()->orders()->with('items')->latest()->paginate(10)
        );
    }

    public function show(Request $request, int $id)
    {
        $order = $request->user()->orders()->with('items')->findOrFail($id);

        return new OrderResource($order);
    }

    public function store(CheckoutRequest $request)
    {
        $user    = $request->user();
        $address = $user->addresses()->findOrFail($request->address_id);

        $order = DB::transaction(function () use ($request, $user, $address) {
            $cart = Cart::with('items')->where('user_id', $user->id)->first();

            if (! $cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => ['Keranjang masih kosong.'],
                ]);
            }

            // Kunci semua varian yang dibeli (urut by id agar tidak deadlock)
            $variants = ProductVariant::with('product')
                ->whereIn('id', $cart->items->pluck('variant_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $lines    = [];

            foreach ($cart->items as $item) {
                /** @var ProductVariant|null $variant */
                $variant = $variants->get($item->variant_id);

                if (! $variant || ! $variant->product->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => ['Ada produk di keranjang yang sudah tidak tersedia.'],
                    ]);
                }

                if ($item->quantity > $variant->stock) {
                    throw ValidationException::withMessages([
                        'cart' => ["Stok {$variant->product->name} ({$variant->size}/{$variant->color}) tidak cukup. Tersisa {$variant->stock}."],
                    ]);
                }

                $lineTotal = $variant->price * $item->quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'variant_id'    => $variant->id,
                    'product_name'  => $variant->product->name,
                    'variant_label' => "{$variant->size} / {$variant->color}",
                    'price'         => $variant->price,
                    'quantity'      => $item->quantity,
                    'subtotal'      => $lineTotal,
                ];

                $variant->decrement('stock', $item->quantity);
            }

            $shipping = self::SHIPPING_COST;

            $order = Order::create([
                'order_number'     => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                'user_id'          => $user->id,
                'address_snapshot' => $address->only([
                    'label', 'recipient_name', 'phone', 'province',
                    'city', 'district', 'postal_code', 'full_address',
                ]),
                'subtotal'         => $subtotal,
                'discount'         => 0,
                'shipping_cost'    => $shipping,
                'grand_total'      => $subtotal + $shipping,
                'status'           => Order::PENDING,
                'expired_at'       => now()->addHours(24),
                'notes'            => $request->notes,
            ]);

            $order->items()->createMany($lines);
            $cart->items()->delete();

            return $order;
        });

        return (new OrderResource($order->load('items')))->response()->setStatusCode(201);
    }

    public function cancel(Request $request, int $id)
    {
        $order = DB::transaction(function () use ($request, $id) {
            $order = $request->user()->orders()
                ->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($order->status !== Order::PENDING) {
                throw ValidationException::withMessages([
                    'order' => ['Pesanan ini tidak bisa dibatalkan.'],
                ]);
            }

            foreach ($order->items()->orderBy('variant_id')->get() as $item) {
                if ($item->variant_id) {
                    ProductVariant::whereKey($item->variant_id)
                        ->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => Order::CANCELLED]);

            return $order;
        });

        return new OrderResource($order->load('items'));
    }
}
