import { DeleteProductDialog } from '@/components/admin/products/delete-product-dialog';
import ProductTable from '@/components/admin/products/product-table';
import FilterSelect from '@/components/filter-select';
import PaginationBlock from '@/components/pagination-block';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import AdminLayout from '@/layouts/admin-layout';
import type { Paginated } from '@/types/pagination';
import type { CategoryOption, ProductWithCategory } from '@/types/product';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { type SyntheticEvent, useState } from 'react';

type ProductsProps = {
    products: Paginated<ProductWithCategory>;
    categories: CategoryOption[];
    filters: {
        search: string;
        category: string | null;
        status: boolean | null;
    };
};

export default function Products({
    products,
    categories,
    filters,
}: ProductsProps) {
    const { auth } = usePage().props;
    const canManageProducts = auth.can.manageProducts;

    const form = useForm({
        search: filters.search,
        category: filters.category ?? 'all',
        status: filters.status === null ? 'all' : filters.status ? '1' : '0',
    });

    const hasAppliedFilters =
        filters.search !== '' ||
        filters.category !== null ||
        filters.status !== null;

    const [selectedProduct, setSelectedProduct] = useState<{
        id: number;
        name: string;
    } | null>(null);

    const categoryOptions = [
        { label: 'All categories', value: 'all' },
        ...categories.map((category) => ({
            label: category.name,
            value: String(category.id),
        })),
    ];

    const statusOptions = [
        { label: 'All statuses', value: 'all' },
        { label: 'Only active', value: '1' },
        { label: 'Only inactive', value: '0' },
    ];

    function handleSubmit(event: SyntheticEvent<HTMLFormElement>) {
        event.preventDefault();

        form.transform((data) => ({
            search: data.search.trim() || undefined,
            category: data.category === 'all' ? undefined : data.category,
            status: data.status === 'all' ? undefined : data.status,
        }));

        form.get('/admin/products', {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <AdminLayout
            title="Products"
            subtitle={
                canManageProducts
                    ? 'Manage products in your catalog.'
                    : 'View products in your catalog.'
            }
            actions={
                canManageProducts && (
                    <Link
                        href="/admin/products/create"
                        className="inline-flex items-center gap-2 rounded-lg bg-storefront-brand px-4 py-2 text-sm font-medium text-storefront-canvas hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Add product
                    </Link>
                )
            }
        >
            <Card className="w-full">
                <form
                    method="get"
                    action="/admin/products"
                    onSubmit={handleSubmit}
                >
                    <CardHeader className="grid w-full gap-3 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto_auto]">
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                type="search"
                                aria-label="Search products by name or SKU"
                                placeholder="Search products…"
                                maxLength={100}
                                value={form.data.search}
                                onChange={(event) =>
                                    form.setData('search', event.target.value)
                                }
                                className="pl-9"
                            />
                        </div>

                        <FilterSelect
                            options={categoryOptions}
                            value={form.data.category}
                            onChange={(value) =>
                                form.setData('category', value ?? 'all')
                            }
                            label="Filter by category"
                        />

                        <FilterSelect
                            options={statusOptions}
                            value={form.data.status}
                            onChange={(value) =>
                                form.setData('status', value ?? 'all')
                            }
                            label="Filter by status"
                        />

                        <Button
                            type="submit"
                            variant="default"
                            disabled={form.processing}
                            className="w-full cursor-pointer bg-storefront-brand hover:bg-storefront-brand hover:opacity-90"
                        >
                            Search
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            className="w-full cursor-pointer"
                            onClick={() => {
                                router.get(
                                    '/admin/products',
                                    {},
                                    {
                                        preserveState: false,
                                        preserveScroll: true,
                                    },
                                );
                            }}
                        >
                            Clear filters
                        </Button>
                    </CardHeader>

                    {form.errors.search && (
                        <Error message={form.errors.search} />
                    )}
                    {form.errors.category && (
                        <Error message={form.errors.category} />
                    )}
                    {form.errors.status && (
                        <Error message={form.errors.status} />
                    )}
                </form>

                <CardContent className="m-0 p-0">
                    <ProductTable
                        products={products.data}
                        hasAppliedFilters={hasAppliedFilters}
                        onDelete={(product) => setSelectedProduct(product)}
                    />
                </CardContent>

                <PaginationBlock items={products} label="products" />
            </Card>

            {canManageProducts && selectedProduct && (
                <DeleteProductDialog
                    product={selectedProduct}
                    onClose={() => setSelectedProduct(null)}
                />
            )}
        </AdminLayout>
    );
}
