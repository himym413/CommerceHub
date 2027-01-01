<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\Checkout\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CheckoutController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $session = $request->session();

        $idempotencyKey = $session->get('checkout.idempotency_key');
        $completedKey = $session->get('checkout.completed_idempotency_key');

        $lookupKey = $idempotencyKey ?? $completedKey;

        if (is_string($lookupKey)) {
            $existingOrder = Order::query()
                ->useWritePdo()
                ->where('idempotency_key', $lookupKey)
                ->first();

            if ($existingOrder !== null) {
                $session->put(
                    'checkout.completed_idempotency_key',
                    $lookupKey,
                );

                $session->put('checkout.last_order_id', $existingOrder->id);
                $session->forget('checkout.idempotency_key');

                return redirect()->route('checkout.success');
            }
        }

        if (! is_string($idempotencyKey)) {
            $session->forget([
                'checkout.completed_idempotency_key',
                'checkout.last_order_id',
            ]);

            $idempotencyKey = (string) Str::uuid();

            $session->put('checkout.idempotency_key', $idempotencyKey);
        }

        return Inertia::render('storefront/checkout/create', [
            'checkoutRules' => config('checkout'),
            'idempotencyKey' => $idempotencyKey,
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $idempotencyKey = $validated['idempotency_key'];

        $activeKey = $request->session()->get('checkout.idempotency_key');
        $completedKey = $request->session()->get(
            'checkout.completed_idempotency_key',
        );

        if ($idempotencyKey !== $activeKey && $idempotencyKey !== $completedKey) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Your checkout session has expired. Refresh the page and try again.',
            ]);
        }

        $customer = $request->user('web');

        $customerId = $customer === null
            ? null
            : (int) $customer->getAuthIdentifier();

        $contact = [
            'recipient_name' => $validated['recipient_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'address_line' => $validated['address_line'],
            'city' => $validated['city'],
            'country' => $validated['country'],
            'delivery_instructions' => $validated['delivery_instructions'] ?? null,
        ];

        // Normalize item values and order before fingerprinting.
        $fingerprintItems = array_map(
            static fn (array $item): array => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'expected_unit_price_cents' => (int) $item['expected_unit_price_cents'],
            ],
            $validated['items'],
        );

        usort(
            $fingerprintItems,
            static fn (array $first, array $second): int => $first['product_id'] <=> $second['product_id'],
        );

        $requestFingerprint = hash(
            'sha256',
            json_encode([
                'customer_id' => $customerId,
                'contact' => $contact,
                'items' => $fingerprintItems,
                'expected_total_cents' => (int) $validated['expected_total_cents'],
            ], JSON_THROW_ON_ERROR),
        );

        $findExistingOrder = static function (
            bool $lock = false,
        ) use ($idempotencyKey, $requestFingerprint): ?Order {
            $query = Order::query()
                ->useWritePdo()
                ->where('idempotency_key', $idempotencyKey);

            if ($lock) {
                $query->lockForUpdate();
            }

            $existingOrder = $query->first();

            if ($existingOrder === null) {
                return null;
            }

            if (! hash_equals(
                (string) $existingOrder->request_fingerprint,
                $requestFingerprint,
            )) {
                throw ValidationException::withMessages([
                    'idempotency_key' => 'This checkout attempt has already been completed with different details. Start a new checkout.',
                ]);
            }

            return $existingOrder;
        };

        try {
            $order = DB::transaction(function () use (
                $validated,
                $customerId,
                $contact,
                $idempotencyKey,
                $requestFingerprint,
                $findExistingOrder,
            ): Order {
                if ($customerId !== null) {
                    $lockedCustomer = User::query()
                        ->whereKey($customerId)
                        ->lockForUpdate()
                        ->first();

                    abort_unless(
                        $lockedCustomer !== null && $lockedCustomer->is_active,
                        403,
                    );
                }

                // Resolve successful retries before checking current stock.
                $existingOrder = $findExistingOrder(true);

                if ($existingOrder !== null) {
                    return $existingOrder;
                }

                $productIds = array_column(
                    $validated['items'],
                    'product_id',
                );

                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $errors = [];
                $preparedItems = [];
                $subtotalCents = 0;

                foreach ($validated['items'] as $index => $item) {
                    $product = $products->get((int) $item['product_id']);
                    $quantity = (int) $item['quantity'];

                    if ($product === null || ! $product->is_active) {
                        $errors["items.{$index}.product_id"] =
                            'This product is no longer available. Remove it from your cart.';

                        continue;
                    }

                    if ($quantity > $product->available_stock) {
                        $errors["items.{$index}.quantity"] =
                            "Only {$product->available_stock} units of {$product->name} are available.";

                        continue;
                    }

                    // Product::price uses the decimal:2 cast.
                    $unitPriceCents = (int) str_replace(
                        '.',
                        '',
                        $product->price,
                    );

                    if (
                        $unitPriceCents !==
                        (int) $item['expected_unit_price_cents']
                    ) {
                        $errors["items.{$index}.expected_unit_price_cents"] =
                            "The price of {$product->name} has changed. Refresh the summary and review your order.";

                        continue;
                    }

                    $preparedItems[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'unit_price_cents' => $unitPriceCents,
                    ];

                    $subtotalCents += $unitPriceCents * $quantity;
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $minimumSubtotalCents = (int) config(
                    'checkout.minimum_subtotal_cents',
                );

                if ($subtotalCents < $minimumSubtotalCents) {
                    throw ValidationException::withMessages([
                        'items' => 'Your cart does not meet the minimum order subtotal.',
                    ]);
                }

                $freeDeliveryThresholdCents = (int) config(
                    'checkout.free_delivery_threshold_cents',
                );

                $deliveryFeeCents =
                    $subtotalCents >= $freeDeliveryThresholdCents
                    ? 0
                    : (int) config('checkout.delivery_fee_cents');

                $totalCents = $subtotalCents + $deliveryFeeCents;

                if ($totalCents !== (int) $validated['expected_total_cents']) {
                    throw ValidationException::withMessages([
                        'expected_total_cents' => 'The order total has changed. Review the updated summary and try again.',
                    ]);
                }

                $order = new Order;

                // Only the explicitly listed contact fields are copied.
                foreach ($contact as $attribute => $value) {
                    $order->setAttribute($attribute, $value);
                }

                $order->user_id = $customerId;
                $order->status = OrderStatus::PENDING;
                $order->subtotal_cents = $subtotalCents;
                $order->delivery_fee_cents = $deliveryFeeCents;
                $order->total_cents = $totalCents;
                $order->idempotency_key = $idempotencyKey;
                $order->request_fingerprint = $requestFingerprint;
                $order->save();

                foreach ($preparedItems as $preparedItem) {
                    $product = $preparedItem['product'];

                    $orderItem = new OrderItem;
                    $orderItem->order()->associate($order);
                    $orderItem->product()->associate($product);
                    $orderItem->product_name = $product->name;
                    $orderItem->quantity = $preparedItem['quantity'];
                    $orderItem->unit_price_cents = $preparedItem['unit_price_cents'];
                    $orderItem->save();

                    $product->available_stock -= $preparedItem['quantity'];
                    $product->save();
                }

                return $order;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException $exception) {
            // The failed transaction has rolled back, including stock changes.
            $order = $findExistingOrder();

            if ($order === null) {
                throw $exception;
            }
        }

        $request->session()->put(
            'checkout.completed_idempotency_key',
            $idempotencyKey,
        );

        $request->session()->put('checkout.last_order_id', $order->id);

        if (
            $request->session()->get('checkout.idempotency_key') ===
            $idempotencyKey
        ) {
            $request->session()->forget('checkout.idempotency_key');
        }

        return redirect()->route('checkout.success');
    }

    public function success(Request $request): Response
    {
        $orderId = $request->session()->get('checkout.last_order_id');

        $completedKey = $request->session()->get(
            'checkout.completed_idempotency_key',
        );

        abort_unless(
            $orderId !== null && is_string($completedKey),
            404,
        );

        $order = Order::query()
            ->useWritePdo()
            ->whereKey((int) $orderId)
            ->where('idempotency_key', $completedKey)
            ->with([
                'items' => fn ($query) => $query->orderBy('id'),
            ])
            ->firstOrFail();

        return Inertia::render('storefront/checkout/success', [
            'order' => [
                'id' => $order->id,
                'status' => $order->status->value,
                'recipient_name' => $order->recipient_name,
                'email' => $order->email,
                'phone' => $order->phone,
                'address_line' => $order->address_line,
                'city' => $order->city,
                'country' => $order->country,
                'delivery_instructions' => $order->delivery_instructions,
                'subtotal_cents' => $order->subtotal_cents,
                'delivery_fee_cents' => $order->delivery_fee_cents,
                'total_cents' => $order->total_cents,
                'items' => $order->items
                    ->map(static fn (OrderItem $item): array => [
                        'id' => $item->id,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price_cents' => $item->unit_price_cents,
                        'line_total_cents' => $item->quantity * $item->unit_price_cents,
                    ])
                    ->values()
                    ->all(),
            ],
        ]);
    }

    public function startNew(Request $request): RedirectResponse
    {
        $session = $request->session();

        $orderId = $session->get('checkout.last_order_id');
        $completedKey = $session->get('checkout.completed_idempotency_key');

        abort_unless(
            $orderId !== null && is_string($completedKey),
            404,
        );

        Order::query()
            ->useWritePdo()
            ->whereKey((int) $orderId)
            ->where('idempotency_key', $completedKey)
            ->firstOrFail();

        if (! $session->has('checkout.idempotency_key')) {
            $session->put(
                'checkout.idempotency_key',
                (string) Str::uuid(),
            );
        }

        return redirect('/#products');
    }
}
