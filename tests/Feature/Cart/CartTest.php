<?php

use App\Models\CartItem;

it('requires authentication', function () {
    $this->getJson('/api/v1/cart')->assertUnauthorized();
});

it('returns an empty cart', function () {
    actingAsCustomer();

    $this->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonCount(0, 'data.items');
});

it('adds an item to the cart', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 10);

    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])
        ->assertCreated();

    expect($user->cart->items()->first()->quantity)->toBe(2);
});

it('accumulates quantity when adding the same variant again', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 10);

    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);
    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 3]);

    expect($user->cart->items()->count())->toBe(1)
        ->and($user->cart->items()->first()->quantity)->toBe(5);
});

it('rejects quantity above stock', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 3);

    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 4])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('quantity');

    expect($user->cart?->items()->count() ?? 0)->toBe(0);
});

it('rejects accumulated quantity above stock', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 4);

    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 3])->assertCreated();
    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])
        ->assertUnprocessable();

    expect($user->cart->items()->first()->quantity)->toBe(3);
});

it('cannot add a variant of an inactive product', function () {
    actingAsCustomer();
    $variant = makeVariant(productAttrs: ['is_active' => false]);

    $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])
        ->assertNotFound();
});

it('updates item quantity within stock', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 10);
    addToCart($user, $variant, 1);
    $item = CartItem::first();

    $this->patchJson("/api/v1/cart/items/{$item->id}", ['quantity' => 4])->assertOk();

    expect($item->fresh()->quantity)->toBe(4);
});

it('rejects update above stock', function () {
    $user = actingAsCustomer();
    $variant = makeVariant(stock: 3);
    addToCart($user, $variant, 1);
    $item = CartItem::first();

    $this->patchJson("/api/v1/cart/items/{$item->id}", ['quantity' => 9])
        ->assertUnprocessable();

    expect($item->fresh()->quantity)->toBe(1);
});

it('removes an item', function () {
    $user = actingAsCustomer();
    addToCart($user, makeVariant(), 1);
    $item = CartItem::first();

    $this->deleteJson("/api/v1/cart/items/{$item->id}")->assertOk();

    expect(CartItem::count())->toBe(0);
});

it('cannot touch another user cart item', function () {
    actingAsCustomer();
    addToCart(makeUser('customer'), makeVariant(), 1);
    $foreign = CartItem::first();

    $this->patchJson("/api/v1/cart/items/{$foreign->id}", ['quantity' => 2])->assertNotFound();
    $this->deleteJson("/api/v1/cart/items/{$foreign->id}")->assertNotFound();

    expect(CartItem::count())->toBe(1);
});

