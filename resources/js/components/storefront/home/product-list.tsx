import type { CategoryOption, ProductWithCategory } from '@/types/product';
import ProductCard from './product-card';
import type { Paginated } from '@/types/pagination';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import { CatalogLoadingIndicator } from './catalog-loading-indicator';
import CatalogFilters from './catalog-filters';
import { useState } from 'react';

type ProductListProps = {
    products: Paginated<ProductWithCategory>;
    categories: CategoryOption[];
    filters: {
        search: string;
        category: string | null;
        sort: string;
    };
};

export default function ProductList({
    products,
    categories,
    filters,
}: ProductListProps) {
    const [isProcessing, setIsProcessing] = useState(false);

    const hasAppliedFilters =
        filters.search !== '' || filters.category !== null;

    return (
        <div className="mx-auto mt-5 max-w-storefront px-storefront-gutter">
            <section id="products">
                <h2 className="font-storefront-heading text-storefront-section font-bold">
                    Explore Products
                </h2>

                <CatalogFilters
                    key={JSON.stringify(filters)}
                    categories={categories}
                    filters={filters}
                    onProcessingChange={setIsProcessing}
                />

                <div className="relative min-h-40" aria-busy={isProcessing}>
                    <div className={isProcessing ? 'invisible' : ''}>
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
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                />
                            ))}
                        </ul>

                        <div className="mt-6 flex flex-col items-center justify-between gap-4 border-t border-storefront-border pt-4 sm:flex-row">
                            <p className="text-sm text-storefront-muted">
                                Showing {products.from ?? 0}–{products.to ?? 0}{' '}
                                of {products.total} products
                            </p>

                            {products.last_page > 1 && (
                                <Pagination className="mx-0 w-auto">
                                    <PaginationContent>
                                        {products.prev_page_url && (
                                            <PaginationItem>
                                                <PaginationPrevious
                                                    href={
                                                        products.prev_page_url
                                                    }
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
                                                    href={
                                                        products.next_page_url
                                                    }
                                                    preserveScroll
                                                />
                                            </PaginationItem>
                                        )}
                                    </PaginationContent>
                                </Pagination>
                            )}
                        </div>
                    </div>

                    {isProcessing && (
                        <div className="absolute inset-x-0 top-0">
                            <CatalogLoadingIndicator />
                        </div>
                    )}
                </div>
            </section>
        </div>
    );
}
