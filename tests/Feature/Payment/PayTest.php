<?php

use App\Services\SnapGateway;

beforeEach(function () {
    $this->user = actingAsCustomer();
    $this->order = makeOrder($this->user, makeVariant(stock: 10, price: 100000), 2);
});

function fakeSnap(object $test, callable $setup): void
{
    $mock = Mockery::mock(SnapGateway::class);
    $setup($mock);
    app()->instance(SnapGateway::class, $mock);
}

it('creates a snap transaction and stores a pending payment', function () {
    $order = $this->order;

    fakeSnap($this, fn ($m) => $m->shouldReceive('createTransaction')
        ->once()
        ->withArgs(fn ($p) => $p['transaction_details']['order_id'] === $order->order_number
            && $p['transaction_details']['gross_amount'] == $order->grand_total)
        ->andReturn((object) ['token' => 'snap-tok', 'redirect_url' => 'https://pay.test/x']));

    $this->postJson("/api/v1/orders/{$order->id}/pay")
        ->assertOk()
        ->assertJson([
            'order_number' => $order->order_number,
            'snap_token'   => 'snap-tok',
            'redirect_url' => 'https://pay.test/x',
        ]);

    $payment = $order->payments()->first();
    expect($payment->status)->toBe('pending')
        ->and($payment->snap_token)->toBe('snap-tok')
        ->and($payment->amount)->toBe($order->grand_total);
});

it('reuses the existing pending payment instead of creating another', function () {
    fakeSnap($this, fn ($m) => $m->shouldReceive('createTransaction')
        ->once() // hanya sekali meski dipanggil dua kali
        ->andReturn((object) ['token' => 'snap-tok', 'redirect_url' => 'https://pay.test/x']));

    $first  = $this->postJson("/api/v1/orders/{$this->order->id}/pay")->assertOk();
    $second = $this->postJson("/api/v1/orders/{$this->order->id}/pay")->assertOk();

    expect($second->json('snap_token'))->toBe($first->json('snap_token'))
        ->and($this->order->payments()->count())->toBe(1);
});

it('rejects an order that is not pending', function () {
    $paid = makeOrder($this->user, makeVariant(), 1, ['status' => \App\Models\Order::PAID]);

    fakeSnap($this, fn ($m) => $m->shouldNotReceive('createTransaction'));

    $this->postJson("/api/v1/orders/{$paid->id}/pay")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('order');
});

it('rejects an order past its expiry time', function () {
    $late = makeOrder($this->user, makeVariant(), 1, ['expired_at' => now()->subMinute()]);

    fakeSnap($this, fn ($m) => $m->shouldNotReceive('createTransaction'));

    $this->postJson("/api/v1/orders/{$late->id}/pay")->assertUnprocessable();
});

it('cannot pay another user order', function () {
    $foreign = makeOrder(makeUser('customer'), makeVariant(), 1);

    fakeSnap($this, fn ($m) => $m->shouldNotReceive('createTransaction'));

    $this->postJson("/api/v1/orders/{$foreign->id}/pay")->assertNotFound();
});

it('returns 502 and stores no payment when Midtrans fails', function () {
    fakeSnap($this, fn ($m) => $m->shouldReceive('createTransaction')
        ->once()->andThrow(new Exception('Midtrans down')));

    $this->postJson("/api/v1/orders/{$this->order->id}/pay")->assertStatus(502);

    expect($this->order->payments()->count())->toBe(0);
});