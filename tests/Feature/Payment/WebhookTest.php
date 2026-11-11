<?php

use App\Models\Order;

beforeEach(function () {
    config(['midtrans.server_key' => 'test-server-key']);
    $this->user = makeUser('customer');
    $this->variant = makeVariant(stock: 10, price: 100000);
    $this->order = makeOrder($this->user, $this->variant, 2);
    $this->payment = $this->order->payments()->create([
        'amount' => $this->order->grand_total, 'status' => 'pending', 'snap_token' => 'tok',
    ]);
});

function webhookPayload(Order $order, array $overrides = []): array
{
    $p = array_merge([
        'order_id'           => $order->order_number,
        'status_code'        => '200',
        'gross_amount'       => number_format($order->grand_total, 2, '.', ''),
        'transaction_status' => 'settlement',
        'transaction_id'     => 'trx-123',
        'payment_type'       => 'bank_transfer',
    ], $overrides);

    $p['signature_key'] = $overrides['signature_key'] ?? hash('sha512',
        $p['order_id'] . $p['status_code'] . $p['gross_amount'] . config('midtrans.server_key'));

    return $p;
}

it('marks the order as paid on a valid settlement', function () {
    $this->postJson('/api/v1/payments/webhook', webhookPayload($this->order))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PAID);

    $payment = $this->payment->fresh();
    expect($payment->status)->toBe('settlement')
        ->and($payment->transaction_id)->toBe('trx-123')
        ->and($payment->paid_at)->not->toBeNull();
});

it('rejects an invalid signature', function () {
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['signature_key' => 'palsu']))->assertForbidden();

    expect($this->order->fresh()->status)->toBe(Order::PENDING);
});

it('rejects a payload tampered after signing', function () {
    $payload = webhookPayload($this->order);
    $payload['gross_amount'] = '1.00';

    $this->postJson('/api/v1/payments/webhook', $payload)->assertForbidden();

    expect($this->order->fresh()->status)->toBe(Order::PENDING);
});

it('is idempotent on duplicate notifications', function () {
    $payload = webhookPayload($this->order);

    $this->postJson('/api/v1/payments/webhook', $payload)->assertOk();
    $paidAt = $this->payment->fresh()->paid_at;

    $this->postJson('/api/v1/payments/webhook', $payload)->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PAID)
        ->and($this->payment->fresh()->paid_at->equalTo($paidAt))->toBeTrue()
        ->and($this->variant->fresh()->stock)->toBe(8);
});

it('ignores a late expire notification for an already paid order', function () {
    $this->postJson('/api/v1/payments/webhook', webhookPayload($this->order))->assertOk();
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['transaction_status' => 'expire']))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PAID)
        ->and($this->variant->fresh()->stock)->toBe(8);
});

it('expires the order and restores stock on an expire notification', function () {
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['transaction_status' => 'expire']))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::EXPIRED)
        ->and($this->payment->fresh()->status)->toBe('expired')
        ->and($this->variant->fresh()->stock)->toBe(10);
});

it('cancels the order and restores stock on a deny notification', function () {
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['transaction_status' => 'deny']))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::CANCELLED)
        ->and($this->payment->fresh()->status)->toBe('failed')
        ->and($this->variant->fresh()->stock)->toBe(10);
});

it('keeps the order pending on a pending notification', function () {
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['transaction_status' => 'pending']))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PENDING);
});

it('does not accept capture with challenge fraud status', function () {
    $this->postJson('/api/v1/payments/webhook', webhookPayload($this->order, [
        'transaction_status' => 'capture', 'fraud_status' => 'challenge',
    ]))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PENDING);
});

it('ignores a notification whose amount does not match the order', function () {
    $this->postJson('/api/v1/payments/webhook',
        webhookPayload($this->order, ['gross_amount' => '1000.00']))->assertOk();

    expect($this->order->fresh()->status)->toBe(Order::PENDING);
});

it('returns OK for an unknown order number', function () {
    $ghost = new Order(['order_number' => 'INV-TIDAK-ADA', 'grand_total' => 5000]);

    $this->postJson('/api/v1/payments/webhook', webhookPayload($ghost))->assertOk();
});