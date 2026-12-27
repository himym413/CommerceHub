<?php

use App\Models\Product;

test('guests receive current product details and totals in submitted order', function () {
    $firstProduct = Product::factory()->create([
        'name' => 'Rice',
        'price' => '2.35',
        'available_stock' => 10,
        'image_path' => 'products/rice.png',
        'is_active' => true,
    ]);

    $secondProduct = Product::factory()->create([
        'name' => 'Small item',
        'price' => '0.10',
        'available_stock' => 20,
        'image_path' => null,
        'is_active' => true,
    ]);

    // Submit in the opposite order to creation.
    $this->postJson(route('cart.resolve'), [
        'items' => [
            ['product_id' => $secondProduct->id, 'quantity' => 3],
            ['product_id' => $firstProduct->id, 'quantity' => 2],
        ],
    ])
        ->assertOk()
        ->assertExactJson([
            'items' => [
                [
                    'product_id' => $secondProduct->id,
                    'quantity' => 3,
                    'name' => 'Small item',
                    'image_path' => null,
                    'unit_price_cents' => 10,
                    'line_total_cents' => 30,
                    'available_stock' => 20,
                    'status' => 'available',
                ],
                [
                    'product_id' => $firstProduct->id,
                    'quantity' => 2,
                    'name' => 'Rice',
                    'image_path' => 'products/rice.png',
                    'unit_price_cents' => 235,
                    'line_total_cents' => 470,
                    'available_stock' => 10,
                    'status' => 'available',
                ],
            ],
            'subtotal_cents' => 500,
            'items_ready' => true,
        ]);

    $this->assertDatabaseHas('products', [
        'id' => $firstProduct->id,
        'available_stock' => 10,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $secondProduct->id,
        'available_stock' => 20,
    ]);
});

test('an empty cart returns zero subtotal and is not ready', function () {
    $this->postJson(route('cart.resolve'), [
        'items' => [],
    ])
        ->assertOk()
        ->assertExactJson([
            'items' => [],
            'subtotal_cents' => 0,
            'items_ready' => false,
        ]);
});

test('deleted and inactive products are unavailable without exposing their details', function (
    string $state,
) {
    $product = Product::factory()->create([
        'name' => 'Unpublished product',
        'price' => '12.50',
        'available_stock' => 10,
        'image_path' => 'products/unpublished.png',
        'is_active' => true,
    ]);

    if ($state === 'deleted') {
        $product->delete();
    } else {
        $product->update(['is_active' => false]);
    }

    $this->postJson(route('cart.resolve'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ])
        ->assertOk()
        ->assertExactJson([
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'name' => null,
                    'image_path' => null,
                    'unit_price_cents' => null,
                    'line_total_cents' => null,
                    'available_stock' => 0,
                    'status' => 'unavailable',
                ],
            ],
            'subtotal_cents' => 0,
            'items_ready' => false,
        ]);
})->with([
    'deleted product' => ['deleted'],
    'inactive product' => ['inactive'],
]);

test('stock availability is reported without changing requested quantities or stock', function (
    int $stock,
    int $quantity,
    string $status,
    int $lineTotal,
    int $subtotal,
    bool $ready,
) {
    $product = Product::factory()->create([
        'price' => '12.50',
        'available_stock' => $stock,
        'is_active' => true,
    ]);

    $this->postJson(route('cart.resolve'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => $quantity],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(1, 'items')
        ->assertJsonPath('items.0.quantity', $quantity)
        ->assertJsonPath('items.0.available_stock', $stock)
        ->assertJsonPath('items.0.unit_price_cents', 1250)
        ->assertJsonPath('items.0.line_total_cents', $lineTotal)
        ->assertJsonPath('items.0.status', $status)
        ->assertJsonPath('subtotal_cents', $subtotal)
        ->assertJsonPath('items_ready', $ready);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'available_stock' => $stock,
    ]);
})->with([
    'out of stock' => [
        0,
        2,
        'out_of_stock',
        2500,
        0,
        false,
    ],
    'insufficient stock' => [
        1,
        2,
        'insufficient_stock',
        2500,
        0,
        false,
    ],
    'quantity equals stock' => [
        2,
        2,
        'available',
        2500,
        2500,
        true,
    ],
    'maximum allowed quantity' => [
        999,
        999,
        'available',
        1_248_750,
        1_248_750,
        true,
    ],
]);

test('mixed carts count only available rows toward the subtotal and remain not ready', function () {
    $inactiveProduct = Product::factory()->create([
        'price' => '10.00',
        'available_stock' => 10,
        'is_active' => false,
    ]);

    $shortProduct = Product::factory()->create([
        'price' => '1.25',
        'available_stock' => 1,
        'is_active' => true,
    ]);

    $availableProduct = Product::factory()->create([
        'price' => '2.35',
        'available_stock' => 10,
        'is_active' => true,
    ]);

    // Put the available row last to ensure it cannot reset readiness to true.
    $this->postJson(route('cart.resolve'), [
        'items' => [
            ['product_id' => $inactiveProduct->id, 'quantity' => 1],
            ['product_id' => $shortProduct->id, 'quantity' => 3],
            ['product_id' => $availableProduct->id, 'quantity' => 2],
        ],
    ])
        ->assertOk()
        ->assertJsonCount(3, 'items')
        ->assertJsonPath('items.0.status', 'unavailable')
        ->assertJsonPath('items.1.status', 'insufficient_stock')
        ->assertJsonPath('items.1.quantity', 3)
        ->assertJsonPath('items.1.line_total_cents', 375)
        ->assertJsonPath('items.2.status', 'available')
        ->assertJsonPath('items.2.line_total_cents', 470)
        ->assertJsonPath('subtotal_cents', 470)
        ->assertJsonPath('items_ready', false);
});

test('each preview uses the latest database price and stock', function () {
    $product = Product::factory()->create([
        'price' => '1.00',
        'available_stock' => 5,
        'is_active' => true,
    ]);

    $payload = [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ];

    $this->postJson(route('cart.resolve'), $payload)
        ->assertOk()
        ->assertJsonPath('subtotal_cents', 200)
        ->assertJsonPath('items_ready', true);

    $product->update([
        'price' => '1.25',
        'available_stock' => 1,
    ]);

    $this->postJson(route('cart.resolve'), $payload)
        ->assertOk()
        ->assertJsonPath('items.0.unit_price_cents', 125)
        ->assertJsonPath('items.0.line_total_cents', 250)
        ->assertJsonPath('items.0.available_stock', 1)
        ->assertJsonPath('items.0.status', 'insufficient_stock')
        ->assertJsonPath('subtotal_cents', 0)
        ->assertJsonPath('items_ready', false);
});

test('a cart with 100 distinct products is accepted', function () {
    $items = array_map(
        fn (int $id) => ['product_id' => $id, 'quantity' => 1],
        range(1, 100),
    );

    $this->postJson(route('cart.resolve'), ['items' => $items])
        ->assertOk()
        ->assertJsonCount(100, 'items')
        ->assertJsonPath('items.0.product_id', 1)
        ->assertJsonPath('items.99.product_id', 100);
});

test('invalid cart payloads are rejected', function (
    array $payload,
    string $field,
) {
    $this->postJson(route('cart.resolve'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing items' => [
        [],
        'items',
    ],
    'null items' => [
        ['items' => null],
        'items',
    ],
    'items is not an array' => [
        ['items' => 'invalid'],
        'items',
    ],
    'items is not a list' => [
        ['items' => ['first' => ['product_id' => 1, 'quantity' => 1]]],
        'items',
    ],
    'item is not an array' => [
        ['items' => ['invalid']],
        'items.0',
    ],
    'client supplies an unexpected price field' => [
        ['items' => [['product_id' => 1, 'quantity' => 1, 'price' => 0.01]]],
        'items.0',
    ],
    'missing product ID' => [
        ['items' => [['quantity' => 1]]],
        'items.0.product_id',
    ],
    'non-numeric product ID' => [
        ['items' => [['product_id' => 'invalid', 'quantity' => 1]]],
        'items.0.product_id',
    ],
    'zero product ID' => [
        ['items' => [['product_id' => 0, 'quantity' => 1]]],
        'items.0.product_id',
    ],
    'negative product ID' => [
        ['items' => [['product_id' => -1, 'quantity' => 1]]],
        'items.0.product_id',
    ],
    'fractional product ID' => [
        ['items' => [['product_id' => 1.5, 'quantity' => 1]]],
        'items.0.product_id',
    ],
    'duplicate product IDs' => [
        [
            'items' => [
                ['product_id' => 1, 'quantity' => 1],
                ['product_id' => 1, 'quantity' => 2],
            ],
        ],
        'items.1.product_id',
    ],
    'equivalent numeric and string product IDs' => [
        [
            'items' => [
                ['product_id' => 1, 'quantity' => 1],
                ['product_id' => '1', 'quantity' => 2],
            ],
        ],
        'items.1.product_id',
    ],
    'missing quantity' => [
        ['items' => [['product_id' => 1]]],
        'items.0.quantity',
    ],
    'non-numeric quantity' => [
        ['items' => [['product_id' => 1, 'quantity' => 'invalid']]],
        'items.0.quantity',
    ],
    'zero quantity' => [
        ['items' => [['product_id' => 1, 'quantity' => 0]]],
        'items.0.quantity',
    ],
    'negative quantity' => [
        ['items' => [['product_id' => 1, 'quantity' => -1]]],
        'items.0.quantity',
    ],
    'fractional quantity' => [
        ['items' => [['product_id' => 1, 'quantity' => 1.5]]],
        'items.0.quantity',
    ],
    'quantity exceeds 999' => [
        ['items' => [['product_id' => 1, 'quantity' => 1000]]],
        'items.0.quantity',
    ],
    'more than 100 products' => [
        [
            'items' => array_map(
                fn (int $id) => ['product_id' => $id, 'quantity' => 1],
                range(1, 101),
            ),
        ],
        'items',
    ],
]);
