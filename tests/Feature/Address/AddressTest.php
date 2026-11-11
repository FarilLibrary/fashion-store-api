<?php

function addressPayload(array $overrides = []): array
{
    return array_merge([
        'label' => 'Kantor', 'recipient_name' => 'Budi', 'phone' => '08123456789',
        'province' => 'Jawa Timur', 'city' => 'Surabaya', 'district' => 'Gubeng',
        'postal_code' => '60281', 'full_address' => 'Jl. Contoh No. 2',
    ], $overrides);
}

it('requires authentication', function () {
    $this->getJson('/api/v1/addresses')->assertUnauthorized();
});

it('makes the first address the default automatically', function () {
    $user = actingAsCustomer();

    $this->postJson('/api/v1/addresses', addressPayload())->assertCreated();

    expect($user->addresses()->first()->is_default)->toBeTrue();
});

it('moves the default when a new default address is added', function () {
    $user = actingAsCustomer();
    $old = makeAddress($user); // default

    $this->postJson('/api/v1/addresses', addressPayload(['is_default' => true]))->assertCreated();

    expect($old->fresh()->is_default)->toBeFalse()
        ->and($user->addresses()->where('is_default', true)->count())->toBe(1);
});

it('keeps the existing default when a non-default address is added', function () {
    $user = actingAsCustomer();
    $old = makeAddress($user);

    $this->postJson('/api/v1/addresses', addressPayload())->assertCreated();

    expect($old->fresh()->is_default)->toBeTrue();
});

it('lists only own addresses', function () {
    $user = actingAsCustomer();
    makeAddress($user);
    makeAddress(makeUser('customer'));

    $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(1, 'data');
});

it('updates own address and switches default', function () {
    $user = actingAsCustomer();
    $first = makeAddress($user);
    $second = $user->addresses()->create(addressPayload(['is_default' => false]));

    $this->putJson("/api/v1/addresses/{$second->id}", addressPayload(['is_default' => true]))
        ->assertOk();

    expect($second->fresh()->is_default)->toBeTrue()
        ->and($first->fresh()->is_default)->toBeFalse();
});

it('cannot update or delete another user address', function () {
    actingAsCustomer();
    $foreign = makeAddress(makeUser('customer'));

    $this->putJson("/api/v1/addresses/{$foreign->id}", addressPayload())->assertNotFound();
    $this->deleteJson("/api/v1/addresses/{$foreign->id}")->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

it('deletes own address', function () {
    $user = actingAsCustomer();
    $address = makeAddress($user);

    $this->deleteJson("/api/v1/addresses/{$address->id}")->assertOk();

    expect($user->addresses()->count())->toBe(0);
});