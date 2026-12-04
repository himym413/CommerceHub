import type { CategoryOption, ProductWithCategory } from '@/types/product';
import type { SyntheticEvent } from 'react';
import ProductCard from './product-card';
import { Input } from '@/components/ui/input';
import { Search } from 'lucide-react';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import { useForm } from '@inertiajs/react';
import Error from '@/components/ui/error';
import type { Paginated } from '@/types/pagination';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';

type ProductListProps = {
    products: Paginated<ProductWithCategory>;
    categories: CategoryOption[];
    filters: {
        search: string;
        category: string | null;
    };
};

export default function ProductList({
    products,
    categories,
    filters,
}: ProductListProps) {
    const form = useForm({
        search: filters.search,
        category: filters.category ?? 'all',
    });

    const hasAppliedFilters =
        filters.search !== '' || filters.category !== null;

    const categoryOptions = [
        { label: 'All categories', value: 'all' },
        ...categories.map((category) => ({
            label: category.name,
            value: String(category.id),
        })),
    ];

    function handleSubmit(event: SyntheticEvent<HTMLFormElement>) {
        event.preventDefault();

        form.transform((data) => ({
            search: data.search.trim() || undefined,
            category: data.category === 'all' ? undefined : data.category,
        }));

        form.get('/', {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <div className="mx-auto mt-5 max-w-storefront px-storefront-gutter">
            <section id="products">
                <h2 className="font-storefront-heading text-storefront-section font-bold">
                    Explore Products
                </h2>

                <form method="get" action="/" onSubmit={handleSubmit}>
                    <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_14rem_auto_auto]">
                        <div className="relative min-w-0 sm:col-span-2 lg:col-span-1">
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                type="search"
                                name="search"
                                aria-label="Search products by name or SKU"
                                placeholder="Search products…"
                                value={form.data.search}
                                onChange={(event) =>
                                    form.setData('search', event.target.value)
                                }
                                className="pl-9"
                                maxLength={100}
                            />
                        </div>

                        <Select
                            items={categoryOptions}
                            name="category"
                            value={form.data.category}
                            onValueChange={(value) =>
                                form.setData('category', value ?? 'all')
                            }
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter by category"
                            >
                                <SelectValue />
                            </SelectTrigger>

                            <SelectContent alignItemWithTrigger={false}>
                                <SelectGroup>
                                    {categoryOptions.map(({ label, value }) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>

                        <Button
                            type="submit"
                            variant={'default'}
                            disabled={form.processing}
                            className="w-full cursor-pointer bg-storefront-brand hover:bg-storefront-brand hover:opacity-90"
                        >
                            Search
                        </Button>

                        <Button
                            type="button"
                            variant={'outline'}
                            disabled={form.processing}
                            className="w-full cursor-pointer"
                            onClick={() => {
                                form.transform(() => ({}));

                                form.get('/', {
                                    preserveState: false,
                                    preserveScroll: true,
                                });
                            }}
                        >
                            Clear filters
                        </Button>
                    </div>
                    {form.errors.search && (
                        <Error message={form.errors.search} />
                    )}
                    {form.errors.category && (
                        <Error message={form.errors.category} />
                    )}
                </form>

                {products.data.length === 0 && (
                    <div className="py-12 text-center text-storefront-muted">
                        {hasAppliedFilters ? (
                            <>
                                <p className="font-medium text-storefront-ink">
                                    No matching products
                                </p>
                                <p className="mt-1 text-sm">
                                    Try a different search or clear your
                                    filters.
                                </p>
                            </>
                        ) : (
                            <>
                                <p className="font-medium text-storefront-ink">
                                    No products available
                                </p>
                                <p className="mt-1 text-sm">
                                    Please check back soon.
                                </p>
                            </>
                        )}
                    </div>
                )}

                <ul className="mt-3 grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
                    {products.data.map((product) => (
                        <ProductCard key={product.id} product={product} />
                    ))}
                </ul>

                <div className="mt-6 flex flex-col items-center justify-between gap-4 border-t border-storefront-border pt-4 sm:flex-row">
                    <p className="text-sm text-storefront-muted">
                        Showing {products.from ?? 0}–{products.to ?? 0} of{' '}
                        {products.total} products
                    </p>

                    {products.last_page > 1 && (
                        <Pagination className="mx-0 w-auto">
                            <PaginationContent>
                                {products.prev_page_url && (
                                    <PaginationItem>
                                        <PaginationPrevious
                                            href={products.prev_page_url}
                                            preserveScroll
                                        />
                                    </PaginationItem>
                                )}

                                <PaginationItem>
                                    <span className="px-3 text-sm">
                                        Page {products.current_page} of{' '}
                                        {products.last_page}
                                    </span>
                                </PaginationItem>

                                {products.next_page_url && (
                                    <PaginationItem>
                                        <PaginationNext
                                            href={products.next_page_url}
                                            preserveScroll
                                        />
                                    </PaginationItem>
                                )}
                            </PaginationContent>
                        </Pagination>
                    )}
                </div>
            </section>
        </div>
    );
}
