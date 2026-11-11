<?php

use App\Models\{Address, Cart, Category, Order, Product, ProductVariant, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function makeUser(string $role = 'customer', array $attrs = []): User
{
    Role::findOrCreate($role, 'web');
    $user = User::factory()->create($attrs);
    $user->assignRole($role);

    return $user;
}

function actingAsCustomer(array $attrs = []): User
{
    $user = makeUser('customer', $attrs);
    Sanctum::actingAs($user);

    return $user;
}

function makeVariant(int $stock = 10, int $price = 100000, array $productAttrs = []): ProductVariant
{
    $category = Category::create(['name' => 'Kat ' . Str::random(4), 'slug' => Str::slug(Str::random(8))]);

    $product = Product::create(array_merge([
        'category_id' => $category->id,
        'name'        => 'Produk ' . Str::random(4),
        'slug'        => Str::slug(Str::random(8)),
        'base_price'  => $price,
        'is_active'   => true,
    ], $productAttrs));

    return $product->variants()->create([
        'sku'   => strtoupper(Str::random(8)),
        'size'  => 'M',
        'color' => 'Hitam',
        'price' => $price,
        'stock' => $stock,
    ]);
}

function makeAddress(User $user): Address
{
    return $user->addresses()->create([
        'label' => 'Rumah', 'recipient_name' => 'Budi', 'phone' => '08123456789',
        'province' => 'Jawa Timur', 'city' => 'Surabaya', 'district' => 'Gubeng',
        'postal_code' => '60281', 'full_address' => 'Jl. Contoh No. 1', 'is_default' => true,
    ]);
}

function addToCart(User $user, ProductVariant $variant, int $qty): void
{
    Cart::firstOrCreate(['user_id' => $user->id])
        ->items()->create(['variant_id' => $variant->id, 'quantity' => $qty]);
}

/** Order pending yang stoknya sudah dikurangi (meniru hasil checkout). */
function makeOrder(User $user, ProductVariant $variant, int $qty = 2, array $attrs = []): Order
{
    $variant->decrement('stock', $qty);
    $subtotal = $variant->price * $qty;

    $order = Order::create(array_merge([
        'order_number'     => 'INV-' . strtoupper(Str::random(10)),
        'user_id'          => $user->id,
        'address_snapshot' => ['recipient_name' => 'Budi', 'phone' => '08123456789'],
        'subtotal'         => $subtotal,
        'discount'         => 0,
        'shipping_cost'    => 15000,
        'grand_total'      => $subtotal + 15000,
        'status'           => Order::PENDING,
        'expired_at'       => now()->addDay(),
    ], $attrs));

    $order->items()->create([
        'variant_id'    => $variant->id,
        'product_name'  => $variant->product->name,
        'variant_label' => 'M / Hitam',
        'price'         => $variant->price,
        'quantity'      => $qty,
        'subtotal'      => $subtotal,
    ]);

    return $order;
}