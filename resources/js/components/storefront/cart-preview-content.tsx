import ProductCartControl from '@/components/storefront/product-cart-control';
import { Button } from '@/components/ui/button';
import type { CartPreviewRequest } from '@/hooks/use-cart-preview';
import { useCart } from '@/hooks/use-cart';
import { MAX_CART_QUANTITY } from '@/lib/cart';
import { Link } from '@inertiajs/react';
import { ShoppingCart, Trash2 } from 'lucide-react';

type CartPreviewContentProps = {
    request: CartPreviewRequest;
    onNavigate: () => void;
};

function formatMoney(cents: number): string {
    return `${(cents / 100).toFixed(2)} KM`;
}

export default function CartPreviewContent({
    request,
    onNavigate,
}: CartPreviewContentProps) {
    const { items, isLoaded, increaseQuantity, decreaseQuantity, removeItem } =
        useCart();

    const { preview, error, isRefreshing, isCurrent, refresh } = request;

    if (!isLoaded) {
        return (
            <p
                role="status"
                className="px-5 py-10 text-center text-sm text-storefront-muted"
            >
                Loading your cart…
            </p>
        );
    }

    if (items.length === 0) {
        return (
            <div className="px-5 py-10 text-center">
                <div className="mx-auto flex size-12 items-center justify-center rounded-full bg-storefront-brand/10">
                    <ShoppingCart
                        aria-hidden="true"
                        className="size-5 text-storefront-brand"
                    />
                </div>

                <h3 className="mt-4 font-semibold">Your cart is empty</h3>

                <p className="mt-2 text-sm text-storefront-muted">
                    Add a few essentials to get started.
                </p>
            </div>
        );
    }

    if (!preview && !error) {
        return (
            <p
                role="status"
                className="px-5 py-10 text-center text-sm text-storefront-muted"
            >
                Loading current prices…
            </p>
        );
    }

    return (
        <div className="flex min-h-0 flex-1 flex-col">
            {error && (
                <div className="shrink-0 border-b border-storefront-border px-5 py-3">
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={refresh}
                        className="mt-2 cursor-pointer"
                    >
                        Try again
                    </Button>
                </div>
            )}

            {isRefreshing && preview && (
                <p
                    role="status"
                    className="shrink-0 px-5 pt-3 text-xs text-storefront-muted"
                >
                    Updating cart…
                </p>
            )}

            {preview && (
                <>
                    <ul
                        aria-busy={isRefreshing}
                        className="min-h-0 flex-1 divide-y divide-storefront-border overflow-y-auto px-5"
                    >
                        {items.map((item) => {
                            const row = preview.items.find(
                                (entry) => entry.product_id === item.product_id,
                            );

                            const name = row
                                ? (row.name ?? 'Unavailable product')
                                : 'Loading product…';

                            const maxQuantity = Math.min(
                                row?.available_stock ?? 0,
                                MAX_CART_QUANTITY,
                            );

                            const unitPrice = isCurrent
                                ? row?.unit_price_cents
                                : null;

                            const lineTotal = isCurrent
                                ? row?.line_total_cents
                                : null;

                            const warning =
                                row?.status === 'unavailable'
                                    ? 'This product is no longer available.'
                                    : row?.status === 'out_of_stock'
                                      ? 'Currently out of stock.'
                                      : row?.status === 'insufficient_stock'
                                        ? `Only ${row.available_stock} available. Reduce the quantity.`
                                        : null;

                            return (
                                <li
                                    key={item.product_id}
                                    className="flex gap-3 py-4"
                                >
                                    <img
                                        src={
                                            row?.image_path
                                                ? `/storage/${row.image_path}`
                                                : '/images/product-placeholder.png'
                                        }
                                        alt=""
                                        className="size-12 shrink-0 rounded-lg border border-storefront-border bg-storefront-canvas object-contain p-1"
                                    />

                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-start justify-between gap-2">
                                            {row &&
                                            row.status !== 'unavailable' ? (
                                                <Link
                                                    href={`/products/${item.product_id}`}
                                                    onClick={onNavigate}
                                                    className="line-clamp-2 rounded-sm text-sm font-semibold transition-colors hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-storefront-brand"
                                                >
                                                    {name}
                                                </Link>
                                            ) : (
                                                <p className="text-sm font-semibold">
                                                    {name}
                                                </p>
                                            )}

                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() =>
                                                    removeItem(item.product_id)
                                                }
                                                aria-label={`Remove ${name} from cart`}
                                                className="size-7 shrink-0 cursor-pointer text-storefront-muted hover:bg-destructive/10 hover:text-destructive"
                                            >
                                                <Trash2
                                                    aria-hidden="true"
                                                    className="size-3.5"
                                                />
                                            </Button>
                                        </div>

                                        <p className="mt-1 text-xs text-storefront-muted">
                                            {typeof unitPrice === 'number'
                                                ? `${formatMoney(unitPrice)} each`
                                                : isRefreshing
                                                  ? 'Checking price…'
                                                  : 'Price unavailable'}
                                        </p>

                                        {isCurrent && warning && (
                                            <p className="mt-2 text-xs text-amber-800">
                                                {warning}
                                            </p>
                                        )}

                                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                                            <ProductCartControl
                                                productName={name}
                                                quantity={item.quantity}
                                                maxQuantity={maxQuantity}
                                                onIncrease={() =>
                                                    increaseQuantity(
                                                        item.product_id,
                                                        maxQuantity,
                                                    )
                                                }
                                                onDecrease={() =>
                                                    decreaseQuantity(
                                                        item.product_id,
                                                    )
                                                }
                                            />

                                            <span className="text-sm font-semibold tabular-nums">
                                                {typeof lineTotal === 'number'
                                                    ? formatMoney(lineTotal)
                                                    : '—'}
                                            </span>
                                        </div>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>

                    <div className="shrink-0 border-t border-storefront-border px-5 py-4">
                        <div className="flex items-center justify-between gap-3 text-sm">
                            <span className="text-storefront-muted">
                                Available items subtotal
                            </span>

                            <strong className="tabular-nums">
                                {isCurrent
                                    ? formatMoney(preview.subtotal_cents)
                                    : '—'}
                            </strong>
                        </div>

                        {isCurrent && !preview.items_ready && (
                            <p className="mt-2 text-xs text-amber-800">
                                Some items need attention before checkout.
                            </p>
                        )}
                    </div>
                </>
            )}
        </div>
    );
}
