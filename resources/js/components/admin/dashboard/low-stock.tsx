import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { LowStockProduct } from '@/types/dashboard';
import { Link } from '@inertiajs/react';

type LowStockProps = {
    products: LowStockProduct[];
};

export default function LowStock({ products }: LowStockProps) {
    return (
        <section className="w-full min-w-0 rounded-storefront-card border-storefront-border bg-storefront-surface shadow-none lg:flex-2">
            <Card>
                <CardHeader className="flex flex-wrap items-center justify-between gap-3">
                    <CardTitle className="text-lg font-bold">
                        Low stock
                    </CardTitle>

                    <Link
                        href="/admin/products"
                        className="rounded-sm text-sm text-storefront-brand underline underline-offset-4 hover:no-underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                    >
                        View products
                    </Link>
                </CardHeader>

                <CardContent>
                    {products.length === 0 ? (
                        <p className="py-6 text-center text-sm font-medium text-storefront-brand">
                            No active products need restocking.
                        </p>
                    ) : (
                        <ul className="divide-y divide-storefront-border">
                            {products.map(({ id, name, available_stock }) => (
                                <li key={id}>
                                    <Link
                                        href={`/admin/products/${id}/edit`}
                                        className="group flex items-center justify-between gap-3 rounded-sm py-3 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                                    >
                                        <span className="min-w-0 text-sm font-medium wrap-break-word group-hover:underline group-hover:underline-offset-4">
                                            {name}
                                        </span>

                                        <span
                                            className={`shrink-0 rounded-full px-2 py-0.5 text-xs font-medium tabular-nums ${
                                                available_stock === 0
                                                    ? 'bg-red-100 text-red-900'
                                                    : 'bg-amber-100 text-amber-900'
                                            }`}
                                        >
                                            {available_stock === 0
                                                ? 'Out of stock'
                                                : `${available_stock} left`}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </section>
    );
}
