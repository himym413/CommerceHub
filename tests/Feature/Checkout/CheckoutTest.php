<?php

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();

    config([
        'checkout.minimum_subtotal_cents' => 1000,
        'checkout.delivery_fee_cents' => 800,
        'checkout.free_delivery_threshold_cents' => 10000,
    ]);
});

/** @param array<string, mixed> $overrides */
function checkoutTestProduct(array $overrides = []): Product
{
    return Product::factory()->create(array_replace([
        'name' => 'Olive Oil 500 ml',
        'price' => '7.50',
        'available_stock' => 10,
        'is_active' => true,
    ], $overrides));
}

/** @return array<string, mixed> */
function checkoutTestPayload(Product $product): array
{
    return [
        'recipient_name' => 'Alex Smith',
        'email' => 'alex@example.com',
        'phone' => '+38765123456',
        'address_line' => 'Test Street 12',
        'city' => 'Doboj',
        'country' => 'Bosnia and Herzegovina',
        'delivery_instructions' => 'Ring the doorbell.',
        'expected_total_cents' => 2300,
        'idempotency_key' => (string) Str::uuid(),
        'items' => [
            [
                'product_id' => $product->id,
                'quantity' => 2,
                'expected_unit_price_cents' => 750,
            ],
        ],
    ];
}

/** @param list<Product> $products */
function assertCheckoutWasNotPersisted(array $products): void
{
    expect(Order::query()->count())->toBe(0);
    expect(OrderItem::query()->count())->toBe(0);

    foreach ($products as $product) {
        expect($product->fresh()->available_stock)
            ->toBe($product->available_stock);
    }
}

test('guests receive checkout rules and a session-bound UUID', function () {
    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/create')
            ->where('checkoutRules.minimum_subtotal_cents', 1000)
            ->where('checkoutRules.delivery_fee_cents', 800)
            ->where('checkoutRules.free_delivery_threshold_cents', 10000)
            ->where('idempotencyKey', fn ($value) => is_string($value) && Str::isUuid($value))
        );

    $key = session('checkout.idempotency_key');

    expect($key)->toBeString();
    expect(Str::isUuid($key))->toBeTrue();

    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('users', 0);
});

test('reloading an unfinished checkout preserves its key', function () {
    $this->get(route('checkout.create'))->assertOk();

    $key = session('checkout.idempotency_key');

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertSessionHas('checkout.idempotency_key', $key)
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/create')
            ->where('idempotencyKey', $key)
        );
});

test('a guest can place an order with delivery and stock deduction', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $initialCustomerCount = User::count();

    $response = $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $order = Order::query()->firstOrFail();

    $response->assertSessionHas('checkout.last_order_id', $order->id)
        ->assertSessionHas(
            'checkout.completed_idempotency_key',
            $payload['idempotency_key'],
        )
        ->assertSessionMissing('checkout.idempotency_key');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);
    $this->assertDatabaseCount('users', $initialCustomerCount);

    expect($order->user_id)->toBeNull();
    expect($order->status)->toBe(OrderStatus::PENDING);
    expect($order->subtotal_cents)->toBe(1500);
    expect($order->delivery_fee_cents)->toBe(800);
    expect($order->total_cents)->toBe(2300);
    expect($order->request_fingerprint)->toMatch('/^[a-f0-9]{64}$/');

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'recipient_name' => $payload['recipient_name'],
        'email' => $payload['email'],
        'phone' => $payload['phone'],
        'address_line' => $payload['address_line'],
        'city' => $payload['city'],
        'country' => $payload['country'],
        'delivery_instructions' => $payload['delivery_instructions'],
        'idempotency_key' => $payload['idempotency_key'],
    ]);

    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => 'Olive Oil 500 ml',
        'quantity' => 2,
        'unit_price_cents' => 750,
    ]);

    expect($product->fresh()->available_stock)->toBe(8);
});

test('an active customer order is linked to the authenticated web account', function () {
    $customer = User::factory()->create(['is_active' => true]);
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $payload['email'] = 'delivery-contact@example.com';

    $this->actingAs($customer, 'web')->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $this->assertDatabaseHas('orders', [
        'user_id' => $customer->id,
        'email' => 'delivery-contact@example.com',
        'total_cents' => 2300,
    ]);

    $this->assertDatabaseCount('users', 1);
    expect($product->fresh()->available_stock)->toBe(8);
});

test('an inactive authenticated customer cannot place an order', function () {
    $customer = User::factory()->create(['is_active' => false]);
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->actingAs($customer, 'web')->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertForbidden();

    assertCheckoutWasNotPersisted([$product]);
});

test('matching a customer email does not attach a guest order to that account', function () {
    User::factory()->create(['email' => 'alex@example.com']);
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    expect(Order::query()->firstOrFail()->user_id)->toBeNull();
    $this->assertDatabaseCount('users', 1);
});

test('staff guard authentication is not treated as customer authentication', function () {
    $staff = Staff::factory()->create(['is_active' => true]);
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->actingAs($staff, 'staff')->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    expect(Order::query()->firstOrFail()->user_id)->toBeNull();
    $this->assertDatabaseCount('users', 0);
});

test('submitted ownership status and monetary fields cannot override server values', function () {
    $otherCustomer = User::factory()->create();
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $payload = array_replace($payload, [
        'user_id' => $otherCustomer->id,
        'status' => 'delivered',
        'subtotal_cents' => 1,
        'delivery_fee_cents' => 0,
        'total_cents' => 1,
        'request_fingerprint' => str_repeat('a', 64),
    ]);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $order = Order::query()->firstOrFail();

    expect($order->user_id)->toBeNull();
    expect($order->status)->toBe(OrderStatus::PENDING);
    expect($order->subtotal_cents)->toBe(1500);
    expect($order->delivery_fee_cents)->toBe(800);
    expect($order->total_cents)->toBe(2300);
    expect($order->request_fingerprint)->not->toBe(str_repeat('a', 64));
});

test('delivery instructions may be omitted null or empty', function (?string $instructions, bool $omit) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    if ($omit) {
        unset($payload['delivery_instructions']);
    } else {
        $payload['delivery_instructions'] = $instructions;
    }

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    expect(Order::query()->firstOrFail()->delivery_instructions)->toBeNull();
})->with([
    'omitted' => [null, true],
    'null' => [null, false],
    'empty string' => ['', false],
]);

test('minimum order and free delivery boundaries are enforced in cents', function (
    string $price,
    int $subtotal,
    int $delivery,
    int $total,
    bool $allowed,
) {
    $product = checkoutTestProduct(['price' => $price]);
    $payload = checkoutTestPayload($product);
    $payload['items'][0]['quantity'] = 1;
    $payload['items'][0]['expected_unit_price_cents'] = $subtotal;
    $payload['expected_total_cents'] = $total;

    $response = $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload);

    if (! $allowed) {
        $response->assertRedirect(route('checkout.create'))
            ->assertSessionHasErrors('items');

        assertCheckoutWasNotPersisted([$product]);

        return;
    }

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $order = Order::query()->firstOrFail();

    expect($order->subtotal_cents)->toBe($subtotal);
    expect($order->delivery_fee_cents)->toBe($delivery);
    expect($order->total_cents)->toBe($total);
    expect($product->fresh()->available_stock)->toBe(9);
})->with([
    'one cent below minimum' => ['9.99', 999, 800, 1799, false],
    'exact minimum' => ['10.00', 1000, 800, 1800, true],
    'one cent below free delivery' => ['99.99', 9999, 800, 10799, true],
    'exact free delivery threshold' => ['100.00', 10000, 0, 10000, true],
    'above free delivery threshold' => ['100.01', 10001, 0, 10001, true],
]);

test('an order can purchase exactly the remaining stock', function () {
    $product = checkoutTestProduct(['available_stock' => 2]);
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    expect($product->fresh()->available_stock)->toBe(0);
    $this->assertDatabaseHas('order_items', ['quantity' => 2]);
});

test('the maximum item quantity is accepted without floating point rounding', function () {
    $product = checkoutTestProduct([
        'price' => '0.05',
        'available_stock' => 1000,
    ]);

    $payload = checkoutTestPayload($product);
    $payload['items'][0]['quantity'] = 999;
    $payload['items'][0]['expected_unit_price_cents'] = 5;
    $payload['expected_total_cents'] = 5795;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $order = Order::query()->firstOrFail();

    expect($order->subtotal_cents)->toBe(4995);
    expect($order->delivery_fee_cents)->toBe(800);
    expect($order->total_cents)->toBe(5795);
    expect($product->fresh()->available_stock)->toBe(1);
});

test('a cart with one hundred distinct products can be purchased', function () {
    $category = Category::factory()->create();

    $products = Product::factory()->count(100)->create([
        'category_id' => $category->id,
        'price' => '0.10',
        'available_stock' => 2,
        'is_active' => true,
    ]);

    $payload = checkoutTestPayload($products->firstOrFail());
    $payload['items'] = $products->map(fn (Product $product): array => [
        'product_id' => $product->id,
        'quantity' => 1,
        'expected_unit_price_cents' => 10,
    ])->all();
    $payload['expected_total_cents'] = 1800;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 100);

    $order = Order::query()->firstOrFail();

    expect($order->subtotal_cents)->toBe(1000);
    expect($order->total_cents)->toBe(1800);
    expect(Product::query()->where('available_stock', 1)->count())->toBe(100);
});

test('unavailable products prevent the entire purchase', function (string $state) {
    $validProduct = checkoutTestProduct();
    $invalidProduct = checkoutTestProduct(['name' => 'Second product']);
    $payload = checkoutTestPayload($validProduct);
    $payload['items'][] = [
        'product_id' => $invalidProduct->id,
        'quantity' => 1,
        'expected_unit_price_cents' => 750,
    ];
    $payload['expected_total_cents'] = 3050;

    if ($state === 'deleted') {
        $invalidProduct->delete();
    } else {
        $invalidProduct->update(['is_active' => false]);
    }

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors('items.1.product_id');

    assertCheckoutWasNotPersisted([$validProduct]);

    if ($state === 'deleted') {
        $this->assertDatabaseMissing('products', ['id' => $invalidProduct->id]);
    } else {
        expect($invalidProduct->fresh()->available_stock)->toBe(10);
    }
})->with(['inactive', 'deleted']);

test('insufficient stock prevents every item in the purchase', function (int $remainingStock) {
    $validProduct = checkoutTestProduct();
    $limitedProduct = checkoutTestProduct(['available_stock' => $remainingStock]);
    $payload = checkoutTestPayload($validProduct);
    $payload['items'][] = [
        'product_id' => $limitedProduct->id,
        'quantity' => 2,
        'expected_unit_price_cents' => 750,
    ];
    $payload['expected_total_cents'] = 3800;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('items.1.quantity');

    assertCheckoutWasNotPersisted([$validProduct, $limitedProduct]);
})->with([
    'out of stock' => [0],
    'less stock than requested' => [1],
]);

test('a price change requires another review before purchasing', function (string $newPrice) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $product->update(['price' => $newPrice]);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('items.0.expected_unit_price_cents');

    assertCheckoutWasNotPersisted([$product]);
})->with([
    'price increase' => ['9.00'],
    'price decrease' => ['6.00'],
]);

test('a mismatched reviewed total prevents persistence', function (int $expectedTotal) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $payload['expected_total_cents'] = $expectedTotal;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('expected_total_cents');

    assertCheckoutWasNotPersisted([$product]);
})->with([
    'zero' => [0],
    'one cent too low' => [2299],
    'one cent too high' => [2301],
]);

test('a delivery fee change requires review of the new total', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    config(['checkout.delivery_fee_cents' => 900]);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('expected_total_cents');

    assertCheckoutWasNotPersisted([$product]);
});

test('a rejected checkout can be corrected without replacing its attempt key', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $key = $payload['idempotency_key'];

    $product->update(['price' => '8.00']);

    $this->withSession([
        'checkout.idempotency_key' => $key,
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('items.0.expected_unit_price_cents')
        ->assertSessionHas('checkout.idempotency_key', $key);

    $this->get(route('checkout.create'))->assertOk();

    $payload['items'][0]['expected_unit_price_cents'] = 800;
    $payload['expected_total_cents'] = 2400;

    $this->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseHas('orders', [
        'idempotency_key' => $key,
        'subtotal_cents' => 1600,
        'total_cents' => 2400,
    ]);
    expect($product->fresh()->available_stock)->toBe(8);
});

test('a storage failure rolls back the order items and earlier stock changes', function () {
    $firstProduct = checkoutTestProduct();
    $secondProduct = checkoutTestProduct(['name' => 'Second product']);
    $payload = checkoutTestPayload($firstProduct);
    $payload['items'][] = [
        'product_id' => $secondProduct->id,
        'quantity' => 1,
        'expected_unit_price_cents' => 750,
    ];
    $payload['expected_total_cents'] = 3050;

    $eventName = 'eloquent.creating: '.OrderItem::class;
    $itemInsertions = 0;

    Event::listen($eventName, function (OrderItem $item) use (&$itemInsertions): void {
        $itemInsertions++;

        if ($itemInsertions === 2) {
            throw new RuntimeException('Simulated storage failure.');
        }
    });

    $this->withoutExceptionHandling();

    try {
        expect(fn () => $this->withSession([
            'checkout.idempotency_key' => $payload['idempotency_key'],
        ])->post(route('checkout.store'), $payload))
            ->toThrow(RuntimeException::class, 'Simulated storage failure.');
    } finally {
        Event::forget($eventName);
        $this->withExceptionHandling();
    }

    expect($itemInsertions)->toBe(2);
    assertCheckoutWasNotPersisted([$firstProduct, $secondProduct]);
    expect(session('checkout.idempotency_key'))->toBe($payload['idempotency_key']);
    expect(session('checkout.last_order_id'))->toBeNull();
    expect(session('checkout.completed_idempotency_key'))->toBeNull();
});

test('successful retries return the original order without checking changed catalog data', function (string $change) {
    $product = checkoutTestProduct(['available_stock' => 2]);
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $order = Order::query()->firstOrFail();

    if ($change === 'price') {
        $product->update(['price' => '9.00']);
    } elseif ($change === 'inactive') {
        $product->update(['is_active' => false]);
    } elseif ($change === 'deleted') {
        $product->delete();
    } elseif ($change === 'delivery fee') {
        config(['checkout.delivery_fee_cents' => 1200]);
    }

    $this->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'))
        ->assertSessionHas('checkout.last_order_id', $order->id);

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);

    $order->refresh();

    expect($order->subtotal_cents)->toBe(1500);
    expect($order->delivery_fee_cents)->toBe(800);
    expect($order->total_cents)->toBe(2300);

    if ($change === 'deleted') {
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => null,
            'product_name' => 'Olive Oil 500 ml',
            'quantity' => 2,
            'unit_price_cents' => 750,
        ]);
    } else {
        expect($product->fresh()->available_stock)->toBe(0);
    }
})->with(['stock exhausted', 'price', 'inactive', 'deleted', 'delivery fee']);

test('reordered items and numeric strings represent the same checkout attempt', function () {
    $firstProduct = checkoutTestProduct();
    $secondProduct = checkoutTestProduct(['price' => '5.00']);
    $payload = checkoutTestPayload($firstProduct);
    $payload['items'][] = [
        'product_id' => $secondProduct->id,
        'quantity' => 1,
        'expected_unit_price_cents' => 500,
    ];
    $payload['expected_total_cents'] = 2800;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();

    $payload['items'] = array_map(
        fn (array $item): array => [
            'product_id' => (string) $item['product_id'],
            'quantity' => (string) $item['quantity'],
            'expected_unit_price_cents' => (string) $item['expected_unit_price_cents'],
        ],
        array_reverse($payload['items']),
    );
    $payload['expected_total_cents'] = '2800';

    $this->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'))
        ->assertSessionHas('checkout.last_order_id', $order->id);

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 2);
    expect($firstProduct->fresh()->available_stock)->toBe(8);
    expect($secondProduct->fresh()->available_stock)->toBe(9);
});

test('a completed key cannot be reused with different checkout details', function (string $field, mixed $replacement) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $order = Order::query()->firstOrFail();
    $originalOrder = $order->getAttributes();
    $originalItem = $order->items()->firstOrFail()->getAttributes();

    data_set($payload, $field, $replacement);

    $this->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('idempotency_key');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);
    expect($order->fresh()->getAttributes())->toBe($originalOrder);
    expect($order->items()->firstOrFail()->getAttributes())->toBe($originalItem);
    expect($product->fresh()->available_stock)->toBe(8);
})->with([
    'recipient' => ['recipient_name', 'Jordan Jones'],
    'email' => ['email', 'other@example.com'],
    'phone' => ['phone', '+38765111111'],
    'address' => ['address_line', 'Another Street 4'],
    'city' => ['city', 'Another city'],
    'country' => ['country', 'Another country'],
    'instructions' => ['delivery_instructions', 'Leave at reception.'],
    'product' => ['items.0.product_id', 999999],
    'quantity' => ['items.0.quantity', 3],
    'reviewed price' => ['items.0.expected_unit_price_cents', 800],
    'reviewed total' => ['expected_total_cents', 2400],
]);

test('a completed guest attempt cannot be reassigned to a newly authenticated customer', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $customer = User::factory()->create(['is_active' => true]);

    $this->actingAs($customer, 'web')
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('idempotency_key');

    $this->assertDatabaseCount('orders', 1);
    expect(Order::query()->firstOrFail()->user_id)->toBeNull();
    expect($product->fresh()->available_stock)->toBe(8);
});

test('an attempt key must belong to the current session', function (string $sessionState) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    if ($sessionState === 'different active key') {
        $this->withSession([
            'checkout.idempotency_key' => (string) Str::uuid(),
        ]);
    } elseif ($sessionState === 'different completed key') {
        $this->withSession([
            'checkout.completed_idempotency_key' => (string) Str::uuid(),
        ]);
    }

    $this->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('idempotency_key');

    assertCheckoutWasNotPersisted([$product]);
})->with(['no session key', 'different active key', 'different completed key']);

test('knowing another sessions completed key does not authorize a retry', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $this->flushSession();

    $this->withSession([
        'checkout.idempotency_key' => (string) Str::uuid(),
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors('idempotency_key')
        ->assertSessionMissing('checkout.last_order_id');

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);
    expect($product->fresh()->available_stock)->toBe(8);
});

test('required checkout fields cannot be omitted', function (string $field) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $key = $payload['idempotency_key'];

    data_forget($payload, $field);

    $this->withSession([
        'checkout.idempotency_key' => $key,
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors($field)
        ->assertSessionHas('checkout.idempotency_key', $key)
        ->assertSessionMissing('checkout.last_order_id');

    assertCheckoutWasNotPersisted([$product]);
})->with([
    'recipient_name',
    'email',
    'phone',
    'address_line',
    'city',
    'country',
    'expected_total_cents',
    'items',
    'items.0.product_id',
    'items.0.quantity',
    'items.0.expected_unit_price_cents',
    'idempotency_key',
]);

test('malformed checkout data is rejected without changing stock', function (array $changes, string $errorKey) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $key = $payload['idempotency_key'];

    foreach ($changes as $field => $value) {
        data_set($payload, $field, $value);
    }

    $this->withSession([
        'checkout.idempotency_key' => $key,
    ])->from(route('checkout.create'))
        ->post(route('checkout.store'), $payload)
        ->assertRedirect(route('checkout.create'))
        ->assertSessionHasErrors($errorKey)
        ->assertSessionHas('checkout.idempotency_key', $key);

    assertCheckoutWasNotPersisted([$product]);
})->with([
    'blank recipient' => [['recipient_name' => '   '], 'recipient_name'],
    'recipient is an array' => [['recipient_name' => ['Alex']], 'recipient_name'],
    'recipient too long' => [['recipient_name' => str_repeat('a', 256)], 'recipient_name'],
    'invalid email' => [['email' => 'not-an-email'], 'email'],
    'email is an array' => [['email' => ['alex@example.com']], 'email'],
    'email too long' => [['email' => str_repeat('a', 250).'@example.com'], 'email'],
    'phone is numeric' => [['phone' => 123456], 'phone'],
    'phone too long' => [['phone' => str_repeat('1', 31)], 'phone'],
    'blank address' => [['address_line' => '   '], 'address_line'],
    'address too long' => [['address_line' => str_repeat('a', 256)], 'address_line'],
    'city too long' => [['city' => str_repeat('a', 101)], 'city'],
    'country too long' => [['country' => str_repeat('a', 101)], 'country'],
    'instructions too long' => [['delivery_instructions' => str_repeat('a', 1001)], 'delivery_instructions'],
    'instructions are an array' => [['delivery_instructions' => ['note']], 'delivery_instructions'],
    'negative reviewed total' => [['expected_total_cents' => -1], 'expected_total_cents'],
    'fractional reviewed total' => [['expected_total_cents' => 2300.5], 'expected_total_cents'],
    'null reviewed total' => [['expected_total_cents' => null], 'expected_total_cents'],
    'items are a string' => [['items' => 'invalid'], 'items'],
    'empty cart' => [['items' => []], 'items'],
    'items must be a list' => [['items' => [
        'named' => ['product_id' => 1, 'quantity' => 2, 'expected_unit_price_cents' => 750],
    ]], 'items'],
    'item must be an array' => [['items.0' => 'invalid'], 'items.0'],
    'unexpected item key' => [['items.0.unit_price_cents' => 1], 'items.0'],
    'zero product ID' => [['items.0.product_id' => 0], 'items.0.product_id'],
    'negative product ID' => [['items.0.product_id' => -1], 'items.0.product_id'],
    'fractional product ID' => [['items.0.product_id' => 1.5], 'items.0.product_id'],
    'zero quantity' => [['items.0.quantity' => 0], 'items.0.quantity'],
    'negative quantity' => [['items.0.quantity' => -1], 'items.0.quantity'],
    'quantity above maximum' => [['items.0.quantity' => 1000], 'items.0.quantity'],
    'fractional quantity' => [['items.0.quantity' => 1.5], 'items.0.quantity'],
    'negative reviewed price' => [['items.0.expected_unit_price_cents' => -1], 'items.0.expected_unit_price_cents'],
    'fractional reviewed price' => [['items.0.expected_unit_price_cents' => 750.5], 'items.0.expected_unit_price_cents'],
    'invalid UUID' => [['idempotency_key' => 'not-a-uuid'], 'idempotency_key'],
    'UUID is an array' => [['idempotency_key' => ['invalid']], 'idempotency_key'],
    'more than one hundred items' => [['items' => array_map(
        fn (int $id): array => ['product_id' => $id, 'quantity' => 1, 'expected_unit_price_cents' => 750],
        range(1, 101),
    )], 'items'],
]);

test('duplicate product IDs are rejected including equivalent numeric strings', function (bool $asString) {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);
    $duplicate = $payload['items'][0];

    if ($asString) {
        $duplicate['product_id'] = (string) $product->id;
    }

    $payload['items'][] = $duplicate;

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)
        ->assertSessionHasErrors([
            'items.0.product_id',
            'items.1.product_id',
        ]);

    assertCheckoutWasNotPersisted([$product]);
})->with([
    'integer duplicate' => [false],
    'numeric string duplicate' => [true],
]);

test('checkout reloads reopen the receipt instead of starting another order', function (bool $activeKeySurvived) {
    $order = Order::factory()->guest()->create();

    $sessionData = $activeKeySurvived
        ? ['checkout.idempotency_key' => $order->idempotency_key]
        : [
            'checkout.completed_idempotency_key' => $order->idempotency_key,
            'checkout.last_order_id' => $order->id,
        ];

    $this->withSession($sessionData)
        ->get(route('checkout.create'))
        ->assertRedirect(route('checkout.success'))
        ->assertSessionHas('checkout.last_order_id', $order->id)
        ->assertSessionHas('checkout.completed_idempotency_key', $order->idempotency_key)
        ->assertSessionMissing('checkout.idempotency_key');

    $this->assertDatabaseCount('orders', 1);
})->with([
    'commit succeeded but session completion was interrupted' => [true],
    'checkout already completed' => [false],
]);

test('confirmation requires a matching receipt ID and completed session key', function (string $state) {
    $order = Order::factory()->guest()->create();

    $sessionData = match ($state) {
        'missing both' => [],
        'missing receipt ID' => [
            'checkout.completed_idempotency_key' => $order->idempotency_key,
        ],
        'missing completed key' => [
            'checkout.last_order_id' => $order->id,
        ],
        'wrong completed key' => [
            'checkout.last_order_id' => $order->id,
            'checkout.completed_idempotency_key' => (string) Str::uuid(),
        ],
        'nonexistent receipt ID' => [
            'checkout.last_order_id' => $order->id + 9999,
            'checkout.completed_idempotency_key' => $order->idempotency_key,
        ],
    };

    $this->withSession($sessionData)
        ->get(route('checkout.success'))
        ->assertNotFound();
})->with([
    'missing both',
    'missing receipt ID',
    'missing completed key',
    'wrong completed key',
    'nonexistent receipt ID',
]);

test('confirmation displays stored snapshots even after customer and product deletion', function () {
    $customer = User::factory()->create();
    $product = checkoutTestProduct();

    $order = Order::factory()->for($customer)->create([
        'recipient_name' => 'Original Recipient',
        'email' => 'original@example.com',
        'phone' => '+38765123456',
        'address_line' => 'Original Street 1',
        'city' => 'Doboj',
        'country' => 'Bosnia and Herzegovina',
        'delivery_instructions' => 'Ring the doorbell.',
    ]);

    $item = OrderItem::factory()->for($order)->for($product)->create([
        'product_name' => 'Original Olive Oil',
        'quantity' => 2,
        'unit_price_cents' => 750,
    ]);

    $customer->delete();
    $product->delete();

    $this->withSession([
        'checkout.last_order_id' => $order->id,
        'checkout.completed_idempotency_key' => $order->idempotency_key,
    ])->get(route('checkout.success'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/success')
            ->where('order.id', $order->id)
            ->where('order.status', 'pending')
            ->where('order.recipient_name', 'Original Recipient')
            ->where('order.email', 'original@example.com')
            ->where('order.phone', '+38765123456')
            ->where('order.address_line', 'Original Street 1')
            ->where('order.city', 'Doboj')
            ->where('order.country', 'Bosnia and Herzegovina')
            ->where('order.delivery_instructions', 'Ring the doorbell.')
            ->where('order.subtotal_cents', 1500)
            ->where('order.delivery_fee_cents', 800)
            ->where('order.total_cents', 2300)
            ->has('order.items', 1)
            ->where('order.items.0.id', $item->id)
            ->where('order.items.0.product_id', null)
            ->where('order.items.0.product_name', 'Original Olive Oil')
            ->where('order.items.0.quantity', 2)
            ->where('order.items.0.unit_price_cents', 750)
            ->where('order.items.0.line_total_cents', 1500)
            ->missing('order.idempotency_key')
            ->missing('order.request_fingerprint')
            ->missing('order.user_id')
        );
});

test('confirmation ignores submitted IDs and keys for another order', function () {
    $ownOrder = Order::factory()->guest()->create(['email' => 'own@example.com']);
    $otherOrder = Order::factory()->guest()->create(['email' => 'other@example.com']);

    $this->withSession([
        'checkout.last_order_id' => $ownOrder->id,
        'checkout.completed_idempotency_key' => $ownOrder->idempotency_key,
    ])->get(route('checkout.success', [
        'order_id' => $otherOrder->id,
        'idempotency_key' => $otherOrder->idempotency_key,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/success')
            ->where('order.id', $ownOrder->id)
            ->where('order.email', 'own@example.com')
        );
});

test('starting another checkout requires a matching completed receipt', function (bool $mismatchedKey) {
    if ($mismatchedKey) {
        $order = Order::factory()->guest()->create();

        $this->withSession([
            'checkout.last_order_id' => $order->id,
            'checkout.completed_idempotency_key' => (string) Str::uuid(),
        ]);
    }

    $this->post(route('checkout.new'))->assertNotFound();
    expect(session('checkout.idempotency_key'))->toBeNull();
})->with([
    'no completed checkout' => [false],
    'mismatched receipt key' => [true],
]);

test('continuing shopping creates a fresh stable key and permits another checkout page', function () {
    $order = Order::factory()->guest()->create();

    $this->withSession([
        'checkout.last_order_id' => $order->id,
        'checkout.completed_idempotency_key' => $order->idempotency_key,
    ])->post(route('checkout.new'))
        ->assertRedirect(url('/#products'));

    $newKey = session('checkout.idempotency_key');

    expect($newKey)->toBeString();
    expect(Str::isUuid($newKey))->toBeTrue();
    expect($newKey)->not->toBe($order->idempotency_key);

    $this->post(route('checkout.new'))
        ->assertRedirect(url('/#products'))
        ->assertSessionHas('checkout.idempotency_key', $newKey);

    $this->get(route('checkout.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('storefront/checkout/create')
            ->where('idempotencyKey', $newKey)
        );

    $this->assertDatabaseCount('orders', 1);
});

test('retrying the previous purchase preserves a newly started checkout key', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $this->post(route('checkout.new'))->assertRedirect(url('/#products'));
    $newKey = session('checkout.idempotency_key');

    $this->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'))
        ->assertSessionHas('checkout.idempotency_key', $newKey);

    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_items', 1);
    expect($product->fresh()->available_stock)->toBe(8);
});

test('a fresh checkout key permits a deliberate second purchase', function () {
    $product = checkoutTestProduct();
    $payload = checkoutTestPayload($product);

    $this->withSession([
        'checkout.idempotency_key' => $payload['idempotency_key'],
    ])->post(route('checkout.store'), $payload)->assertSessionHasNoErrors();

    $firstOrder = Order::query()->firstOrFail();

    $this->post(route('checkout.new'))->assertRedirect(url('/#products'));

    $payload['idempotency_key'] = session('checkout.idempotency_key');

    $this->post(route('checkout.store'), $payload)
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('checkout.success'));

    $secondOrder = Order::query()
        ->where('idempotency_key', $payload['idempotency_key'])
        ->firstOrFail();

    expect($secondOrder->id)->not->toBe($firstOrder->id);
    expect($secondOrder->total_cents)->toBe(2300);
    expect($firstOrder->fresh()->total_cents)->toBe(2300);
    expect($product->fresh()->available_stock)->toBe(6);

    $this->assertDatabaseCount('orders', 2);
    $this->assertDatabaseCount('order_items', 2);
});
