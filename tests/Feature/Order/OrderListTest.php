<?php

it('requires authentication', function () {
    $this->getJson('/api/v1/orders')->assertUnauthorized();
    $this->getJson('/api/v1/orders/1')->assertUnauthorized();
    $this->postJson('/api/v1/orders/1/pay')->assertUnauthorized();
});

it('lists only own orders, paginated 10 per page', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 100);

    foreach (range(1, 11) as $i) {
        makeOrder($user, $variant, 1);
    }
    makeOrder(makeUser('customer'), $variant, 1); // order orang lain

    $this->getJson('/api/v1/orders')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 11);

    $this->getJson('/api/v1/orders?page=2')->assertJsonCount(1, 'data');
});

it('shows own order with its items', function () {
    $user = actingAsCustomer();
    $order = makeOrder($user, makeVariant(stock: 10), 2);

    $this->getJson("/api/v1/orders/{$order->id}")
        ->assertOk()
        ->assertJsonFragment(['order_number' => $order->order_number])
        ->assertJsonFragment(['quantity' => 2]);
});

it('cannot show another user order', function () {
    actingAsCustomer();
    $order = makeOrder(makeUser('customer'), makeVariant(), 1);

    $this->getJson("/api/v1/orders/{$order->id}")->assertNotFound();
});

it('returns 404 for an unknown order', function () {
    actingAsCustomer();

    $this->getJson('/api/v1/orders/999999')->assertNotFound();
});