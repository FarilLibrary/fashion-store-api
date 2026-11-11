<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::findOrCreate('customer', 'web');
    Role::findOrCreate('admin', 'web');
});

it('registers a new customer', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Budi',
        'email' => 'budi@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertCreated()->assertJsonStructure(['user', 'token']);

    expect(User::where('email', 'budi@example.com')->first()->hasRole('customer'))->toBeTrue();
});

it('rejects register with duplicate email', function () {
    makeUser('customer', ['email' => 'dup@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'X',
        'email' => 'dup@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertUnprocessable();
});

it('logs in with valid credentials and returns a token', function () {
    makeUser('customer', ['email' => 'a@example.com', 'password' => 'password']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'a@example.com',
        'password' => 'password',
    ])->assertOk()->assertJsonStructure(['user', 'token']);
});

it('rejects login with wrong password', function () {
    makeUser('customer', ['email' => 'a@example.com', 'password' => 'password']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'a@example.com',
        'password' => 'salah',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('returns the authenticated user on /me', function () {
    $user = actingAsCustomer();

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonFragment(['email' => $user->email]);
});

it('blocks /me without a token', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('logs out and deletes the token', function () {
    $user = makeUser();
    $token = $user->createToken('t')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertSuccessful();

    expect($user->tokens()->count())->toBe(0);
});