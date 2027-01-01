import StorefrontHeader from '@/components/storefront/storefront-header';
import { Button } from '@/components/ui/button';
import { Field, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useCart } from '@/hooks/use-cart';
import { useCartPreview } from '@/hooks/use-cart-preview';
import { Head, Link, useForm } from '@inertiajs/react';
import { SyntheticEvent } from 'react';

type CheckoutItem = {
    product_id: number;
    quantity: number;
    expected_unit_price_cents: number;
};

type CheckoutFormData = {
    recipient_name: string;
    email: string;
    phone: string;
    address_line: string;
    city: string;
    country: string;
    delivery_instructions: string;
    expected_total_cents: number;
    idempotency_key: string;
    items: CheckoutItem[];
};

type CheckoutProps = {
    checkoutRules: {
        minimum_subtotal_cents: number;
        delivery_fee_cents: number;
        free_delivery_threshold_cents: number;
    };

    idempotencyKey: string;
};

function formatMoney(cents: number): string {
    return `${(cents / 100).toFixed(2)} KM`;
}

export default function Checkout({
    checkoutRules,
    idempotencyKey,
}: CheckoutProps) {
    const { items, isLoaded, removeItem } = useCart();

    const previewRequest = useCartPreview(items, isLoaded && items.length > 0);

    const form = useForm<CheckoutFormData>({
        recipient_name: '',
        email: '',
        phone: '',
        address_line: '',
        city: '',
        country: '',
        delivery_instructions: '',
        expected_total_cents: 0,
        idempotency_key: idempotencyKey,
        items: [],
    });

    const currentPreview = previewRequest.isCurrent
        ? previewRequest.preview
        : null;

    const subtotalCents = currentPreview?.subtotal_cents ?? null;

    const deliveryFeeCents =
        subtotalCents === null || !currentPreview?.items_ready
            ? null
            : subtotalCents >= checkoutRules.free_delivery_threshold_cents
              ? 0
              : checkoutRules.delivery_fee_cents;

    const totalCents =
        subtotalCents !== null && deliveryFeeCents !== null
            ? subtotalCents + deliveryFeeCents
            : null;

    const meetsMinimum =
        subtotalCents !== null &&
        subtotalCents >= checkoutRules.minimum_subtotal_cents;

    const canPlaceOrder =
        isLoaded &&
        items.length > 0 &&
        currentPreview?.items_ready === true &&
        meetsMinimum &&
        totalCents !== null &&
        !form.processing;

    const checkoutErrors = Object.entries(form.errors).flatMap(
        ([key, message]) =>
            (key === 'idempotency_key' ||
                key === 'expected_total_cents' ||
                key === 'items' ||
                key.startsWith('items.')) &&
            typeof message === 'string'
                ? [{ key, message }]
                : [],
    );

    function handleSubmit(event: SyntheticEvent<HTMLFormElement>) {
        event.preventDefault();

        if (!canPlaceOrder || currentPreview === null || totalCents === null) {
            return;
        }

        const reviewedTotalCents = totalCents;

        const submittedItems: CheckoutItem[] = [];

        for (const item of items) {
            const row = currentPreview.items.find(
                (entry) => entry.product_id === item.product_id,
            );

            if (
                row === undefined ||
                row.status !== 'available' ||
                typeof row.unit_price_cents !== 'number' ||
                row.quantity !== item.quantity
            ) {
                previewRequest.refresh();
                return;
            }

            submittedItems.push({
                product_id: item.product_id,
                quantity: item.quantity,
                expected_unit_price_cents: row.unit_price_cents,
            });
        }

        form.transform((data) => ({
            ...data,
            items: submittedItems,
            expected_total_cents: reviewedTotalCents,
        }));

        form.post('/checkout', {
            preserveScroll: true,

            onError: (errors) => {
                const hasItemErrors = Object.keys(errors).some(
                    (key) => key === 'items' || key.startsWith('items.'),
                );

                if (
                    hasItemErrors ||
                    typeof errors.expected_total_cents === 'string'
                ) {
                    previewRequest.refresh();
                }
            },

            onSuccess: (page) => {
                if (page.component !== 'storefront/checkout/success') {
                    return;
                }

                for (const item of submittedItems) {
                    removeItem(item.product_id);
                }
            },
        });
    }

    return (
        <div className="flex min-h-svh flex-col bg-storefront-canvas font-storefront-body text-storefront-ink">
            <Head title="Checkout" />

            <div inert={form.processing}>
                <StorefrontHeader />
            </div>

            <main className="mx-auto w-full max-w-storefront flex-1 px-storefront-gutter py-8">
                <h1 className="font-storefront-heading text-3xl font-bold">
                    Checkout
                </h1>

                <p className="mt-2 text-sm text-storefront-muted">
                    Enter your contact and delivery details to place your order.
                </p>

                <div className="mt-8 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <form
                        className="grid gap-x-5 gap-y-6 rounded-2xl border border-storefront-border bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-8"
                        onSubmit={handleSubmit}
                    >
                        <div className="flex items-center gap-3 sm:col-span-2">
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-storefront-brand/10 text-xs font-bold text-storefront-brand">
                                01
                            </span>

                            <h2 className="font-storefront-heading text-xl font-semibold">
                                Contact details
                            </h2>
                        </div>

                        <Field data-invalid={!!form.errors.recipient_name}>
                            <FieldLabel htmlFor="checkout-recipient-name">
                                Recipient name
                            </FieldLabel>

                            <Input
                                id="checkout-recipient-name"
                                name="recipient_name"
                                value={form.data.recipient_name}
                                onChange={(event) =>
                                    form.setData(
                                        'recipient_name',
                                        event.target.value,
                                    )
                                }
                                autoComplete="shipping name"
                                required
                                maxLength={255}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.recipient_name}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.recipient_name && (
                                <FieldError>
                                    {form.errors.recipient_name}
                                </FieldError>
                            )}
                        </Field>

                        <Field data-invalid={!!form.errors.email}>
                            <FieldLabel htmlFor="checkout-email">
                                Email
                            </FieldLabel>

                            <Input
                                id="checkout-email"
                                name="email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                autoComplete="email"
                                required
                                maxLength={255}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.email}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.email && (
                                <FieldError>{form.errors.email}</FieldError>
                            )}
                        </Field>

                        <Field
                            className="sm:col-span-2"
                            data-invalid={!!form.errors.phone}
                        >
                            <FieldLabel htmlFor="checkout-phone">
                                Phone
                            </FieldLabel>

                            <Input
                                id="checkout-phone"
                                name="phone"
                                type="tel"
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                                autoComplete="shipping tel"
                                required
                                maxLength={30}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.phone}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.phone && (
                                <FieldError>{form.errors.phone}</FieldError>
                            )}
                        </Field>

                        <div className="mt-2 flex items-center gap-3 border-t border-storefront-border pt-6 sm:col-span-2">
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-storefront-brand/10 text-xs font-bold text-storefront-brand">
                                02
                            </span>

                            <h2 className="font-storefront-heading text-xl font-semibold">
                                Delivery details
                            </h2>
                        </div>

                        <Field
                            className="sm:col-span-2"
                            data-invalid={!!form.errors.address_line}
                        >
                            <FieldLabel htmlFor="checkout-address">
                                Address
                            </FieldLabel>

                            <Input
                                id="checkout-address"
                                name="address_line"
                                value={form.data.address_line}
                                onChange={(event) =>
                                    form.setData(
                                        'address_line',
                                        event.target.value,
                                    )
                                }
                                autoComplete="shipping address-line1"
                                required
                                maxLength={255}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.address_line}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.address_line && (
                                <FieldError>
                                    {form.errors.address_line}
                                </FieldError>
                            )}
                        </Field>

                        <Field data-invalid={!!form.errors.city}>
                            <FieldLabel htmlFor="checkout-city">
                                City
                            </FieldLabel>

                            <Input
                                id="checkout-city"
                                name="city"
                                value={form.data.city}
                                onChange={(event) =>
                                    form.setData('city', event.target.value)
                                }
                                autoComplete="shipping address-level2"
                                required
                                maxLength={100}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.city}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.city && (
                                <FieldError>{form.errors.city}</FieldError>
                            )}
                        </Field>

                        <Field data-invalid={!!form.errors.country}>
                            <FieldLabel htmlFor="checkout-country">
                                Country
                            </FieldLabel>

                            <Input
                                id="checkout-country"
                                name="country"
                                value={form.data.country}
                                onChange={(event) =>
                                    form.setData('country', event.target.value)
                                }
                                autoComplete="shipping country-name"
                                required
                                maxLength={100}
                                readOnly={form.processing}
                                aria-invalid={!!form.errors.country}
                                className="h-11 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.country && (
                                <FieldError>{form.errors.country}</FieldError>
                            )}
                        </Field>

                        <Field
                            className="sm:col-span-2"
                            data-invalid={!!form.errors.delivery_instructions}
                        >
                            <FieldLabel htmlFor="checkout-delivery-instructions">
                                Delivery instructions (optional)
                            </FieldLabel>

                            <Textarea
                                id="checkout-delivery-instructions"
                                name="delivery_instructions"
                                value={form.data.delivery_instructions}
                                onChange={(event) =>
                                    form.setData(
                                        'delivery_instructions',
                                        event.target.value,
                                    )
                                }
                                rows={3}
                                maxLength={1000}
                                readOnly={form.processing}
                                aria-invalid={
                                    !!form.errors.delivery_instructions
                                }
                                className="min-h-28 rounded-lg border-storefront-border bg-white shadow-none transition-colors hover:border-storefront-brand/40"
                            />

                            {form.errors.delivery_instructions && (
                                <FieldError>
                                    {form.errors.delivery_instructions}
                                </FieldError>
                            )}
                        </Field>

                        <div className="space-y-4 border-t border-storefront-border pt-6 sm:col-span-2">
                            {checkoutErrors.length > 0 && (
                                <div
                                    role="alert"
                                    className="rounded-lg border border-destructive/20 bg-destructive/5 p-4"
                                >
                                    <p className="text-sm font-semibold text-destructive">
                                        Please review your order
                                    </p>

                                    <ul className="mt-2 list-disc space-y-1 pl-5 text-sm text-destructive">
                                        {checkoutErrors.map(
                                            ({ key, message }) => (
                                                <li key={key}>{message}</li>
                                            ),
                                        )}
                                    </ul>
                                </div>
                            )}

                            <p className="text-sm text-storefront-muted">
                                Payment is collected in cash on delivery.
                            </p>

                            <Button
                                type="submit"
                                disabled={!canPlaceOrder}
                                className="h-12 w-full cursor-pointer rounded-lg bg-storefront-brand text-storefront-canvas hover:bg-storefront-brand hover:opacity-90"
                            >
                                {form.processing
                                    ? 'Placing your order…'
                                    : totalCents === null
                                      ? 'Place order'
                                      : `Place order · ${formatMoney(totalCents)}`}
                            </Button>
                        </div>
                    </form>

                    <aside className="rounded-2xl border border-storefront-border bg-white p-5 shadow-sm sm:p-6">
                        <h2 className="text-lg font-semibold">Order summary</h2>

                        {!isLoaded && (
                            <p
                                role="status"
                                className="mt-4 text-sm text-storefront-muted"
                            >
                                Loading your cart…
                            </p>
                        )}

                        {isLoaded && items.length === 0 && (
                            <div className="mt-4 space-y-3 text-sm">
                                <p className="text-storefront-muted">
                                    Your cart is empty.
                                </p>

                                <Link
                                    href="/#products"
                                    className="font-medium text-storefront-brand underline underline-offset-4 hover:opacity-80"
                                >
                                    Browse products
                                </Link>
                            </div>
                        )}

                        {previewRequest.isRefreshing && (
                            <p
                                role="status"
                                className="mt-4 text-sm text-storefront-muted"
                            >
                                Checking prices and availability…
                            </p>
                        )}

                        {previewRequest.error && (
                            <div className="mt-4 space-y-3">
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {previewRequest.error}
                                </p>

                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={previewRequest.refresh}
                                    className="cursor-pointer"
                                >
                                    Try again
                                </Button>
                            </div>
                        )}

                        {previewRequest.isCurrent && previewRequest.preview && (
                            <>
                                <ul className="mt-4 divide-y divide-storefront-border">
                                    {previewRequest.preview.items.map(
                                        (item) => (
                                            <li
                                                key={item.product_id}
                                                className="flex items-start justify-between gap-4 py-3"
                                            >
                                                <div className="min-w-0">
                                                    <p className="text-sm font-medium wrap-break-word">
                                                        {item.name ??
                                                            'Unavailable product'}
                                                    </p>

                                                    <p className="mt-1 text-xs text-storefront-muted">
                                                        Quantity:{' '}
                                                        {item.quantity}
                                                    </p>
                                                </div>

                                                <p className="shrink-0 text-sm font-semibold tabular-nums">
                                                    {item.line_total_cents ===
                                                    null
                                                        ? '-'
                                                        : formatMoney(
                                                              item.line_total_cents,
                                                          )}
                                                </p>
                                            </li>
                                        ),
                                    )}
                                </ul>

                                <div className="mt-4 flex items-center justify-between gap-3 border-t border-storefront-border pt-4 text-sm">
                                    <span>Available items subtotal</span>

                                    <strong className="tabular-nums">
                                        {formatMoney(
                                            previewRequest.preview
                                                .subtotal_cents,
                                        )}
                                    </strong>
                                </div>

                                {!previewRequest.preview.items_ready && (
                                    <p className="mt-3 text-sm text-amber-800">
                                        Some items need attention before
                                        checkout.
                                    </p>
                                )}

                                <div className="mt-3 flex items-center justify-between text-sm">
                                    <span className="text-storefront-muted">
                                        Delivery
                                    </span>

                                    <span className="font-medium tabular-nums">
                                        {deliveryFeeCents === null
                                            ? '—'
                                            : deliveryFeeCents === 0
                                              ? 'Free'
                                              : formatMoney(deliveryFeeCents)}
                                    </span>
                                </div>

                                <div className="mt-4 flex items-center justify-between border-t border-storefront-border pt-4">
                                    <span className="font-semibold">Total</span>

                                    <strong className="text-xl text-storefront-brand tabular-nums">
                                        {totalCents === null
                                            ? '—'
                                            : formatMoney(totalCents)}
                                    </strong>
                                </div>

                                {currentPreview && !meetsMinimum && (
                                    <p className="mt-3 text-sm text-amber-800">
                                        The minimum order subtotal is{' '}
                                        {formatMoney(
                                            checkoutRules.minimum_subtotal_cents,
                                        )}
                                        .
                                    </p>
                                )}

                                <p className="mt-4 text-xs text-storefront-muted">
                                    Payment: cash on delivery.
                                </p>
                            </>
                        )}
                    </aside>
                </div>
            </main>
        </div>
    );
}
