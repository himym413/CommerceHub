import StorefrontHeader from '@/components/storefront/storefront-header';
import { Button } from '@/components/ui/button';
import { useCart } from '@/hooks/use-cart';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, CheckCircle2 } from 'lucide-react';

type OrderConfirmation = {
    id: number;
    status: string;
    recipient_name: string;
    email: string;
    phone: string;
    address_line: string;
    city: string;
    country: string;
    delivery_instructions: string | null;
    subtotal_cents: number;
    delivery_fee_cents: number;
    total_cents: number;
    items: {
        id: number;
        product_id: number | null;
        product_name: string;
        quantity: number;
        unit_price_cents: number;
        line_total_cents: number;
    }[];
};

type CheckoutSuccessProps = {
    order: OrderConfirmation;
};

function formatMoney(cents: number): string {
    return `${(cents / 100).toFixed(2)} KM`;
}

export default function CheckoutSuccess({ order }: CheckoutSuccessProps) {
    const { items, isLoaded, removeItem } = useCart();

    const purchasedProductIds = new Set(
        order.items.flatMap((item) =>
            item.product_id === null ? [] : [item.product_id],
        ),
    );

    const hasPurchasedProductsInCart =
        isLoaded &&
        items.some((item) => purchasedProductIds.has(item.product_id));

    return (
        <div className="flex min-h-svh flex-col bg-storefront-canvas font-storefront-body text-storefront-ink">
            <Head title="Order received" />

            <StorefrontHeader />

            <main className="mx-auto w-full max-w-4xl flex-1 px-storefront-gutter py-10 sm:py-14">
                <div className="mb-8">
                    <div className="mb-5 flex size-14 items-center justify-center rounded-full bg-storefront-brand/10">
                        <CheckCircle2
                            aria-hidden="true"
                            className="size-7 text-storefront-brand"
                        />
                    </div>

                    <p className="text-sm font-medium text-storefront-muted">
                        Order #{order.id}
                    </p>

                    <h1 className="mt-2 font-storefront-heading text-3xl font-bold sm:text-4xl">
                        Your order has been received.
                    </h1>

                    <p className="mt-3 text-sm leading-6 text-storefront-muted">
                        Thank you, {order.recipient_name}. Your order has been
                        placed. Payment will be collected on delivery.
                    </p>
                </div>

                <div className="grid items-start gap-6 md:grid-cols-[minmax(0,1fr)_18rem]">
                    <section
                        aria-labelledby="confirmed-items-heading"
                        className="rounded-2xl border border-storefront-border bg-white p-5 shadow-sm sm:p-6"
                    >
                        <h2
                            id="confirmed-items-heading"
                            className="text-lg font-semibold"
                        >
                            Order summary
                        </h2>

                        <ul className="mt-4 divide-y divide-storefront-border">
                            {order.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex items-start justify-between gap-4 py-4"
                                >
                                    <div className="min-w-0">
                                        <p className="text-sm font-medium wrap-break-word">
                                            {item.product_name}
                                        </p>

                                        <p className="mt-1 text-xs text-storefront-muted">
                                            {item.quantity} ×{' '}
                                            {formatMoney(item.unit_price_cents)}
                                        </p>
                                    </div>

                                    <span className="shrink-0 text-sm font-semibold tabular-nums">
                                        {formatMoney(item.line_total_cents)}
                                    </span>
                                </li>
                            ))}
                        </ul>

                        <dl className="mt-4 space-y-3 border-t border-storefront-border pt-4 text-sm">
                            <div className="flex justify-between gap-4">
                                <dt className="text-storefront-muted">
                                    Subtotal
                                </dt>
                                <dd className="font-medium tabular-nums">
                                    {formatMoney(order.subtotal_cents)}
                                </dd>
                            </div>

                            <div className="flex justify-between gap-4">
                                <dt className="text-storefront-muted">
                                    Delivery
                                </dt>
                                <dd className="font-medium tabular-nums">
                                    {order.delivery_fee_cents === 0
                                        ? 'Free'
                                        : formatMoney(order.delivery_fee_cents)}
                                </dd>
                            </div>

                            <div className="flex justify-between gap-4 border-t border-storefront-border pt-4">
                                <dt className="font-semibold">Total</dt>
                                <dd className="text-xl font-bold text-storefront-brand tabular-nums">
                                    {formatMoney(order.total_cents)}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section
                        aria-labelledby="confirmed-delivery-heading"
                        className="rounded-2xl border border-storefront-border bg-white p-5 shadow-sm sm:p-6"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2
                                id="confirmed-delivery-heading"
                                className="text-lg font-semibold"
                            >
                                Delivery details
                            </h2>

                            <span className="rounded-full bg-storefront-brand/10 px-2.5 py-1 text-xs font-medium text-storefront-brand capitalize">
                                {order.status}
                            </span>
                        </div>

                        <address className="mt-4 space-y-1 text-sm leading-6 not-italic">
                            <p className="font-medium">
                                {order.recipient_name}
                            </p>
                            <p>{order.address_line}</p>
                            <p>
                                {order.city}, {order.country}
                            </p>
                        </address>

                        <div className="mt-4 space-y-1 text-sm text-storefront-muted">
                            <p className="wrap-break-word">{order.email}</p>
                            <p>{order.phone}</p>
                        </div>

                        {order.delivery_instructions && (
                            <div className="mt-5 border-t border-storefront-border pt-4">
                                <h3 className="text-sm font-medium">
                                    Delivery instructions
                                </h3>
                                <p className="mt-2 text-sm whitespace-pre-wrap text-storefront-muted">
                                    {order.delivery_instructions}
                                </p>
                            </div>
                        )}

                        <p className="mt-5 border-t border-storefront-border pt-4 text-sm font-medium">
                            Cash on delivery
                        </p>
                    </section>
                </div>

                {hasPurchasedProductsInCart && (
                    <div className="mt-6 rounded-xl border border-storefront-border bg-white p-4">
                        <p className="text-sm text-storefront-muted">
                            Some products from this order are still in your
                            cart.
                        </p>

                        <Button
                            type="button"
                            variant="outline"
                            className="mt-3 cursor-pointer"
                            onClick={() => {
                                for (const productId of purchasedProductIds) {
                                    removeItem(productId);
                                }
                            }}
                        >
                            Remove these products from cart
                        </Button>
                    </div>
                )}

                <Link
                    href="/checkout/new"
                    method="post"
                    as="button"
                    className="mt-8 inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg bg-storefront-brand px-5 py-3 text-sm font-semibold text-storefront-canvas transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                >
                    Continue shopping
                    <ArrowRight aria-hidden="true" className="size-4" />
                </Link>
            </main>
        </div>
    );
}
