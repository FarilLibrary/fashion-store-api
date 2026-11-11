<?php

use App\Models\Order;

it('expires overdue pending orders and restores stock', function () {
    $user = makeUser('customer');
    $variant = makeVariant(stock: 10);
    $order = makeOrder($user, $variant, 4, ['expired_at' => now()->subMinute()]);
    $payment = $order->payments()->create(['amount' => $order->grand_total, 'status' => 'pending']);

    $this->artisan('orders:expire')->assertSuccessful();

    expect($order->fresh()->status)->toBe(Order::EXPIRED)
        ->and($payment->fresh()->status)->toBe('expired')
        ->and($variant->fresh()->stock)->toBe(10);
});

it('leaves orders that are not yet overdue', function () {
    $variant = makeVariant(stock: 10);
    $order = makeOrder(makeUser('customer'), $variant, 4, ['expired_at' => now()->addHour()]);

    $this->artisan('orders:expire')->assertSuccessful();

    expect($order->fresh()->status)->toBe(Order::PENDING)
        ->and($variant->fresh()->stock)->toBe(6);
});

it('does not touch paid or cancelled orders even if overdue', function () {
    $user = makeUser('customer');
    $variant = makeVariant(stock: 10);
    $paid = makeOrder($user, $variant, 1, ['status' => Order::PAID, 'expired_at' => now()->subDay()]);
    $cancelled = makeOrder($user, $variant, 1, ['status' => Order::CANCELLED, 'expired_at' => now()->subDay()]);

    $this->artisan('orders:expire')->assertSuccessful();

    expect($paid->fresh()->status)->toBe(Order::PAID)
        ->and($cancelled->fresh()->status)->toBe(Order::CANCELLED)
        ->and($variant->fresh()->stock)->toBe(8);
});

it('is safe to run twice (stock restored once)', function () {
    $variant = makeVariant(stock: 10);
    makeOrder(makeUser('customer'), $variant, 4, ['expired_at' => now()->subMinute()]);

    $this->artisan('orders:expire')->assertSuccessful();
    $this->artisan('orders:expire')->assertSuccessful();

    expect($variant->fresh()->stock)->toBe(10);
});