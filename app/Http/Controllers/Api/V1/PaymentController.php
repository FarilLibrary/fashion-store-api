<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;

class PaymentController extends Controller
{
    private function configureMidtrans(): void
    {
        MidtransConfig::$serverKey    = config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production');
        MidtransConfig::$isSanitized  = true;
        MidtransConfig::$is3ds        = true;
    }

    public function pay(Request $request, int $id)
    {
        $user  = $request->user();
        $order = $user->orders()->with('items')->findOrFail($id);

        if ($order->status !== Order::PENDING || ($order->expired_at && $order->expired_at->isPast())) {
            throw ValidationException::withMessages([
                'order' => ['Pesanan ini tidak bisa dibayar.'],
            ]);
        }

        // Kalau link bayar sudah pernah dibuat, pakai lagi (hindari transaksi ganda)
        /** @var Payment|null $payment */
        $payment = $order->payments()
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->latest()
            ->first();

        if (! $payment) {
            $this->configureMidtrans();

            $items = $order->items->map(fn ($i) => [
                'id'       => (string) $i->variant_id,
                'price'    => $i->price,
                'quantity' => $i->quantity,
                'name'     => Str::limit($i->product_name . ' ' . $i->variant_label, 50, ''),
            ])->values()->all();

            if ($order->shipping_cost > 0) {
                $items[] = ['id' => 'SHIPPING', 'price' => $order->shipping_cost, 'quantity' => 1, 'name' => 'Ongkos kirim'];
            }
            if ($order->discount > 0) {
                $items[] = ['id' => 'DISCOUNT', 'price' => -$order->discount, 'quantity' => 1, 'name' => 'Diskon'];
            }

            $params = [
                'transaction_details' => [
                    'order_id'     => $order->order_number,
                    'gross_amount' => $order->grand_total,
                ],
                'customer_details' => [
                    'first_name' => $user->name,
                    'email'      => $user->email,
                    'phone'      => $order->address_snapshot['phone'] ?? null,
                ],
                'item_details' => $items,
                'expiry' => [
                    'unit'     => 'minutes',
                    'duration' => (int) max(1, now()->diffInMinutes($order->expired_at, false)),
                ],
            ];

            try {
                $snap = Snap::createTransaction($params);
            } catch (Exception $e) {
                Log::error('Midtrans createTransaction gagal: ' . $e->getMessage());

                return response()->json([
                    'message' => 'Gagal membuat transaksi pembayaran. Coba lagi nanti.',
                ], 502);
            }

            $payment = $order->payments()->create([
                'amount'       => $order->grand_total,
                'status'       => 'pending',
                'snap_token'   => $snap->token,
                'redirect_url' => $snap->redirect_url,
            ]);
        }

        return response()->json([
            'order_number' => $order->order_number,
            'snap_token'   => $payment->snap_token,
            'redirect_url' => $payment->redirect_url,
        ]);
    }

    public function webhook(Request $request)
    {
        $p = $request->all();

        $expected = hash('sha512',
            ($p['order_id'] ?? '') .
            ($p['status_code'] ?? '') .
            ($p['gross_amount'] ?? '') .
            config('midtrans.server_key')
        );

        if (! hash_equals($expected, (string) ($p['signature_key'] ?? ''))) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        DB::transaction(function () use ($p) {
            $order = Order::where('order_number', $p['order_id'])->lockForUpdate()->first();

            // Order tidak dikenal / sudah diproses: abaikan (idempoten)
            if (! $order || $order->status !== Order::PENDING) {
                return;
            }

            if ((int) round((float) $p['gross_amount']) !== (int) $order->grand_total) {
                Log::warning("Webhook {$order->order_number}: nominal tidak cocok.");
                return;
            }

            /** @var Payment|null $payment */
            $payment = $order->payments()->latest()->first();
            $status  = $p['transaction_status'] ?? '';
            $fraud   = $p['fraud_status'] ?? null;

            $isPaid   = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
            $isFailed = in_array($status, ['deny', 'cancel', 'expire', 'failure'], true);

            $payment?->fill([
                'transaction_id' => $p['transaction_id'] ?? $payment->transaction_id,
                'payment_type'   => $p['payment_type'] ?? $payment->payment_type,
                'raw_payload'    => $p,
            ]);

            if ($isPaid) {
                $order->update(['status' => Order::PAID]);
                $payment?->fill(['status' => 'settlement', 'paid_at' => now()]);
            } elseif ($isFailed) {
                $order->releaseStock();
                $order->update([
                    'status' => $status === 'expire' ? Order::EXPIRED : Order::CANCELLED,
                ]);
                $payment?->fill(['status' => $status === 'expire' ? 'expired' : 'failed']);
            }

            $payment?->save();
        });

        return response()->json(['message' => 'OK']);
    }
}