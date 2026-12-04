import { Button } from '@/components/ui/button';
import type { Category } from '@/types/product';
import { Link } from '@inertiajs/react';
import { ShoppingBasket } from 'lucide-react';
import { useState } from 'react';

type FeaturedCategoriesProps = {
    categories: Category[];
};

export default function FeaturedCategories({
    categories,
}: FeaturedCategoriesProps) {
    const [showAll, setShowAll] = useState(false);

    if (categories.length === 0) {
        return null;
    }

    const sortedCategories = [...categories].sort(
        (a, b) =>
            b.products_count - a.products_count || a.name.localeCompare(b.name),
    );

    const visibleCategories = showAll
        ? sortedCategories
        : sortedCategories.slice(0, 4);

    return (
        <section
            id="categories"
            aria-labelledby="categories-heading"
            className="mx-auto mt-10 max-w-storefront px-storefront-gutter"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2
                    id="categories-heading"
                    className="font-storefront-heading text-xl font-bold text-storefront-ink sm:text-2xl"
                >
                    Shop by category
                </h2>

                {categories.length > 4 && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        aria-expanded={showAll}
                        aria-controls="category-list"
                        onClick={() => setShowAll((previous) => !previous)}
                        className="cursor-pointer text-xs font-medium text-storefront-brand hover:bg-storefront-brand/5 sm:text-sm"
                    >
                        {showAll ? 'Show fewer' : 'View all categories'}
                    </Button>
                )}
            </div>

            <ul
                id="category-list"
                className="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4"
            >
                {visibleCategories.map(
                    ({ id, name, image_path, products_count }) => (
                        <li key={id} className="min-w-0">
                            <Link
                                href={`/?category=${id}#products`}
                                preserveState
                                className="group flex h-full items-center gap-3 rounded-2xl border border-storefront-border/70 bg-storefront-surface p-3 transition-colors hover:border-storefront-brand/30 hover:bg-storefront-brand/5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                            >
                                <span className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-storefront-canvas sm:size-16">
                                    {image_path ? (
                                        <img
                                            src={`/storage/${image_path}`}
                                            alt=""
                                            loading="lazy"
                                            className="h-full w-full object-cover"
                                        />
                                    ) : (
                                        <ShoppingBasket
                                            aria-hidden="true"
                                            className="size-6 text-storefront-brand/70"
                                            strokeWidth={1.5}
                                        />
                                    )}
                                </span>

                                <span className="min-w-0 space-y-1">
                                    <span className="block text-xs leading-snug font-semibold text-storefront-ink transition-colors group-hover:text-storefront-brand sm:text-sm">
                                        {name}
                                    </span>

                                    <span className="block text-xs text-storefront-muted">
                                        {products_count}{' '}
                                        {products_count === 1
                                            ? 'product'
                                            : 'products'}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ),
                )}
            </ul>
        </section>
    );
}
