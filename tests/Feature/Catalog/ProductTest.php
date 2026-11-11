<?php

use App\Models\Category;

it('lists only active products', function () {
    makeVariant(productAttrs: ['name' => 'Aktif']);
    makeVariant(productAttrs: ['name' => 'Nonaktif', 'is_active' => false]);

    $this->getJson('/api/v1/products')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['name' => 'Aktif']);
});

it('searches by name', function () {
    makeVariant(productAttrs: ['name' => 'Kemeja Flannel']);
    makeVariant(productAttrs: ['name' => 'Kaos Polos']);

    $this->getJson('/api/v1/products?search=kemeja')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('filters by category, including parent category', function () {
    $parent = Category::create(['name' => 'Pria', 'slug' => 'pria']);
    $child  = Category::create(['name' => 'Kemeja', 'slug' => 'pria-kemeja', 'parent_id' => $parent->id]);
    makeVariant(productAttrs: ['category_id' => $child->id]);

    $this->getJson('/api/v1/products?category=pria-kemeja')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products?category=pria')->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/products?category=wanita')->assertJsonCount(0, 'data');
});

it('filters by price range', function () {
    makeVariant(price: 50000, productAttrs: ['name' => 'Murah']);
    makeVariant(price: 200000, productAttrs: ['name' => 'Mahal']);

    $this->getJson('/api/v1/products?min_price=100000')
        ->assertJsonCount(1, 'data')
        ->assertJsonFragment(['name' => 'Mahal']);
});

it('sorts by price ascending and descending', function () {
    makeVariant(price: 200000, productAttrs: ['name' => 'Mahal']);
    makeVariant(price: 50000, productAttrs: ['name' => 'Murah']);

    expect($this->getJson('/api/v1/products?sort=price_asc')->json('data.*.name'))
        ->toBe(['Murah', 'Mahal']);
    expect($this->getJson('/api/v1/products?sort=price_desc')->json('data.*.name'))
        ->toBe(['Mahal', 'Murah']);
});

it('paginates and validates per_page', function () {
    foreach (range(1, 3) as $i) {
        makeVariant();
    }

    $this->getJson('/api/v1/products?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 3);

    $this->getJson('/api/v1/products?per_page=100')->assertUnprocessable();
});

it('shows a product by slug', function () {
    makeVariant(productAttrs: ['name' => 'Kemeja Biru', 'slug' => 'kemeja-biru']);

    $this->getJson('/api/v1/products/kemeja-biru')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Kemeja Biru']);
});

it('returns 404 for unknown or inactive product', function () {
    makeVariant(productAttrs: ['slug' => 'nonaktif', 'is_active' => false]);

    $this->getJson('/api/v1/products/nonaktif')->assertNotFound();
    $this->getJson('/api/v1/products/tidak-ada')->assertNotFound();
});