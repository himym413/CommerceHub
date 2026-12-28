<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('a customer has orders and each order belongs to that customer', function () {
    $user = User::factory()->create();

    $order = Order::factory()->for($user)->create();

    expect($order->user->is($user))->toBeTrue();
    expect($user->orders->contains($order))->toBeTrue();
});

test('a guest order can exist without a customer account', function () {
    $userCount = User::count();

    $order = Order::factory()->guest()->create();

    expect($order->user_id)->toBeNull();
    expect($order->user)->toBeNull();
    $this->assertDatabaseCount('users', $userCount);
});

test('an order has items that belong to their order and product', function () {
    $order = Order::factory()->guest()->create();

    $product = Product::factory()->create();

    $item = OrderItem::factory()->for($order)->for($product)->create();

    expect($item->order->is($order))->toBeTrue();
    expect($item->product->is($product))->toBeTrue();
    expect($order->items()->whereKey($item->getKey())->exists())->toBeTrue();
});

test('deleting a product preserves order items and their snapshots', function () {
    $product = Product::factory()->create();

    $item = OrderItem::factory()->for($product)->create();

    $productName = $item->product_name;
    $productPrice = $item->unit_price_cents;

    $product->delete();
    $item->refresh();

    $this->assertDatabaseHas('order_items', [
        'id' => $item->id,
    ]);
    expect($item->product_id)->toBeNull();
    expect($item->product)->toBeNull();
    expect($item->product_name)->toBe($productName);
    expect($item->unit_price_cents)->toBe($productPrice);
});

test('deleting a customer preserves their orders, delivery details, and order items', function () {
    $user = User::factory()->create();

    $order = Order::factory()->for($user)->create([
        'delivery_instructions' => 'Ring the doorbell.',
    ]);

    $item = OrderItem::factory()->for($order)->create();

    $snapshot = $order->only([
        'recipient_name',
        'email',
        'phone',
        'address_line',
        'city',
        'country',
        'delivery_instructions',
    ]);

    $user->delete();

    $order->refresh();

    $this->assertDatabaseMissing('users', [
        'id' => $user->id,
    ]);

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'user_id' => null,
    ]);

    expect($order->user_id)->toBeNull();
    expect($order->user)->toBeNull();
    expect($order->only(array_keys($snapshot)))->toBe($snapshot);

    $this->assertDatabaseHas('order_items', [
        'id' => $item->id,
        'order_id' => $order->id,
    ]);
});

test('deleting an order removes its items but preserves its customer and products', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create();

    $order = Order::factory()->for($user)->create();

    OrderItem::factory()
        ->for($order)
        ->for($product)
        ->create();

    $order->delete();

    $this->assertDatabaseMissing('orders', [
        'id' => $order->id,
    ]);

    $this->assertDatabaseMissing('order_items', [
        'order_id' => $order->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
    ]);
});

test('updating a product does not change existing order item snapshots', function () {
    $product = Product::factory()->create([
        'name' => 'Olive Oil 500 ml',
        'price' => '7.50',
    ]);

    $item = OrderItem::factory()->for($product)->create([
        'quantity' => 2,
        'unit_price_cents' => 750,
    ]);

    $product->update([
        'name' => 'Premium Olive Oil 500 ml',
        'price' => '9.00',
    ]);

    $item->refresh();

    expect($item->product_id)->toBe($product->id);
    expect($item->product_name)->toBe('Olive Oil 500 ml');
    expect($item->unit_price_cents)->toBe(750);
    expect($item->quantity)->toBe(2);

    expect($item->product->name)->toBe('Premium Olive Oil 500 ml');
    expect($item->product->price)->toBe('9.00');
});

test('updating a customer does not change existing order contact details', function () {
    $user = User::factory()->create([
        'first_name' => 'Alex',
        'last_name' => 'Smith',
        'email' => 'alex@example.com',
    ]);

    $order = Order::factory()->for($user)->create([
        'recipient_name' => 'Alex Smith',
        'email' => 'alex@example.com',
    ]);

    $user->update([
        'first_name' => 'Jordan',
        'last_name' => 'Jones',
        'email' => 'jordan@example.com',
    ]);

    $order->refresh();

    expect($order->user_id)->toBe($user->id);
    expect($order->recipient_name)->toBe('Alex Smith');
    expect($order->email)->toBe('alex@example.com');

    expect($order->user->first_name)->toBe('Jordan');
    expect($order->user->email)->toBe('jordan@example.com');
});

test('a customer can have multiple orders using the same contact email', function () {
    $user = User::factory()->create();

    $firstOrder = Order::factory()->for($user)->create([
        'email' => $user->email,
    ]);

    $secondOrder = Order::factory()->for($user)->create([
        'email' => $user->email,
    ]);

    $orderIds = $user->orders()
        ->orderBy('id')
        ->pluck('orders.id')
        ->all();

    expect($orderIds)->toBe([
        $firstOrder->id,
        $secondOrder->id,
    ]);

    $this->assertDatabaseHas('orders', [
        'id' => $firstOrder->id,
        'user_id' => $user->id,
        'email' => $user->email,
    ]);

    $this->assertDatabaseHas('orders', [
        'id' => $secondOrder->id,
        'user_id' => $user->id,
        'email' => $user->email,
    ]);
});

test('two orders cannot share the same idempotency key', function () {
    $order = Order::factory()->guest()->create();

    expect(fn () => Order::factory()->guest()->create([
        'idempotency_key' => $order->idempotency_key,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

test('order statuses and numeric fields are cast correctly', function (
    string $storedStatus,
    OrderStatus $expectedStatus,
) {
    $order = Order::factory()->guest()->create([
        'status' => $storedStatus,
        'subtotal_cents' => 1500,
        'delivery_fee_cents' => 800,
        'total_cents' => 2300,
    ]);

    $item = OrderItem::factory()->for($order)->create([
        'quantity' => 2,
        'unit_price_cents' => 750,
    ]);

    $order->refresh();
    $item->refresh();

    expect($order->status)->toBe($expectedStatus);
    expect($order->subtotal_cents)->toBe(1500);
    expect($order->delivery_fee_cents)->toBe(800);
    expect($order->total_cents)->toBe(2300);

    expect($item->quantity)->toBe(2);
    expect($item->unit_price_cents)->toBe(750);

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'status' => $storedStatus,
    ]);
})->with([
    'pending' => ['pending', OrderStatus::PENDING],
    'approved' => ['approved', OrderStatus::APPROVED],
    'dispatched' => ['dispatched', OrderStatus::DISPATCHED],
    'delivered' => ['delivered', OrderStatus::DELIVERED],
    'cancelled' => ['cancelled', OrderStatus::CANCELLED],
]);
