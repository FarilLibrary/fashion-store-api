<?php

use App\Models\Order;

beforeEach(function () {
    $this->user = actingAsCustomer();
    $this->address = makeAddress($this->user);
});

it('creates an order, decrements stock and empties the cart', function () {
    $variant = makeVariant(stock: 10, price: 100000);
    addToCart($this->user, $variant, 3);

    $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])
        ->assertCreated();

    $order = Order::first();
    expect($order->status)->toBe(Order::PENDING)
        ->and($order->subtotal)->toBe(300000)
        ->and($order->grand_total)->toBe(315000)
        ->and($order->items)->toHaveCount(1)
        ->and($variant->fresh()->stock)->toBe(7)
        ->and($this->user->cart->items()->count())->toBe(0);
});

it('rejects checkout with an empty cart', function () {
    $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cart');

    expect(Order::count())->toBe(0);
});

it('rolls back everything when one item lacks stock', function () {
    $ok  = makeVariant(stock: 10);
    $low = makeVariant(stock: 1);
    addToCart($this->user, $ok, 2);
    addToCart($this->user, $low, 5);

    $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('cart');

    expect($ok->fresh()->stock)->toBe(10)
        ->and($low->fresh()->stock)->toBe(1)
        ->and(Order::count())->toBe(0)
        ->and($this->user->cart->items()->count())->toBe(2);
});

it('rejects an inactive product in the cart', function () {
    $variant = makeVariant(stock: 10, productAttrs: ['is_active' => false]);
    addToCart($this->user, $variant, 1);

    $this->postJson('/api/v1/checkout', ['address_id' => $this->address->id])
        ->assertUnprocessable();

    expect($variant->fresh()->stock)->toBe(10);
});

it('cannot checkout with another user address', function () {
    $other = makeUser('customer');
    $foreign = makeAddress($other);
    $variant = makeVariant(stock: 10);
    addToCart($this->user, $variant, 1);

    $this->postJson('/api/v1/checkout', ['address_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('address_id');

    expect(Order::count())->toBe(0)
        ->and($variant->fresh()->stock)->toBe(10);
});

// ---------- cancel ----------

it('cancels a pending order and restores stock', function () {
    $variant = makeVariant(stock: 10);
    $order = makeOrder($this->user, $variant, 3);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertOk();

    expect($order->fresh()->status)->toBe(Order::CANCELLED)
        ->and($variant->fresh()->stock)->toBe(10);
});

it('cannot cancel an order that is not pending', function () {
    $variant = makeVariant(stock: 10);
    $order = makeOrder($this->user, $variant, 3, ['status' => Order::PAID]);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertUnprocessable();

    expect($variant->fresh()->stock)->toBe(7);
});

it('cannot cancel another user order', function () {
    $other = makeUser('customer');
    $order = makeOrder($other, makeVariant(), 1);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertNotFound();
});

it('cannot cancel twice (stock restored only once)', function () {
    $variant = makeVariant(stock: 10);
    $order = makeOrder($this->user, $variant, 3);

    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertOk();
    $this->postJson("/api/v1/orders/{$order->id}/cancel")->assertUnprocessable();

    expect($variant->fresh()->stock)->toBe(10);
});