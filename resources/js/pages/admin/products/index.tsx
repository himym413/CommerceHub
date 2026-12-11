import { DeleteProductDialog } from '@/components/admin/products/delete-product-dialog';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AdminLayout from '@/layouts/admin-layout';
import type { Paginated } from '@/types/pagination';
import type { CategoryOption, ProductWithCategory } from '@/types/product';
import { Link, useForm, usePage } from '@inertiajs/react';
import { MoreHorizontalIcon, Pencil, Plus, Search, Trash } from 'lucide-react';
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

                        <Select
                            items={categoryOptions}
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

                        <Select
                            items={statusOptions}
                            value={form.data.status}
                            onValueChange={(value) =>
                                form.setData('status', value ?? 'all')
                            }
                        >
                            <SelectTrigger
                                className="w-full"
                                aria-label="Filter by status"
                            >
                                <SelectValue />
                            </SelectTrigger>

                            <SelectContent alignItemWithTrigger={false}>
                                <SelectGroup>
                                    {statusOptions.map(({ label, value }) => (
                                        <SelectItem key={value} value={value}>
                                            {label}
                                        </SelectItem>
                                    ))}
                                </SelectGroup>
                            </SelectContent>
                        </Select>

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
                                form.transform(() => ({}));

                                form.get('/admin/products', {
                                    preserveState: false,
                                    preserveScroll: true,
                                });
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
                    <Table>
                        <TableHeader>
                            <TableRow className="bg-muted-foreground/10 hover:bg-muted-foreground/10">
                                <TableHead className="font-bold">
                                    Product
                                </TableHead>
                                <TableHead className="font-bold">
                                    Category
                                </TableHead>
                                <TableHead className="font-bold">
                                    Price
                                </TableHead>
                                <TableHead className="font-bold">
                                    Stock
                                </TableHead>
                                <TableHead className="font-bold">
                                    Status
                                </TableHead>

                                {canManageProducts && (
                                    <TableHead className="text-right font-bold">
                                        Actions
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {products.data.length === 0 && (
                                <TableRow>
                                    <TableCell
                                        colSpan={canManageProducts ? 6 : 5}
                                        className="py-10 text-center text-muted-foreground"
                                    >
                                        {hasAppliedFilters ? (
                                            <>
                                                <p className="font-medium">
                                                    No matching products
                                                </p>
                                                <p className="mt-1 text-sm">
                                                    Try a different search or
                                                    clear your filters.
                                                </p>
                                            </>
                                        ) : (
                                            <>
                                                <p className="font-medium">
                                                    No products yet
                                                </p>
                                                <p className="mt-1 text-sm">
                                                    {canManageProducts
                                                        ? 'Add your first product to get started.'
                                                        : 'Products will appear here once added.'}
                                                </p>
                                            </>
                                        )}
                                    </TableCell>
                                </TableRow>
                            )}

                            {products.data.map(
                                ({
                                    id,
                                    name,
                                    sku,
                                    category,
                                    price,
                                    available_stock,
                                    is_active,
                                    image_path,
                                }) => (
                                    <TableRow key={id}>
                                        <TableCell>
                                            <div className="flex items-center gap-3">
                                                <img
                                                    src={
                                                        image_path
                                                            ? `/storage/${image_path}`
                                                            : '/images/product-placeholder.png'
                                                    }
                                                    alt=""
                                                    className="block h-auto w-10 rounded-sm"
                                                />
                                                <div>
                                                    <p className="text-sm font-bold">
                                                        {name}
                                                    </p>
                                                    <span className="text-xs text-storefront-muted">
                                                        {sku}
                                                    </span>
                                                </div>
                                            </div>
                                        </TableCell>

                                        <TableCell>{category.name}</TableCell>

                                        <TableCell className="font-bold">
                                            {price} KM
                                        </TableCell>

                                        <TableCell>{available_stock}</TableCell>

                                        <TableCell>
                                            {is_active ? 'Active' : 'Inactive'}
                                        </TableCell>

                                        {canManageProducts && (
                                            <TableCell className="text-right">
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger
                                                        render={
                                                            <Button
                                                                variant="outline"
                                                                size="icon"
                                                                aria-label={`Actions for ${name}`}
                                                            >
                                                                <MoreHorizontalIcon aria-hidden="true" />
                                                            </Button>
                                                        }
                                                    />

                                                    <DropdownMenuContent
                                                        align="start"
                                                        className="w-40"
                                                    >
                                                        <DropdownMenuGroup>
                                                            <DropdownMenuItem
                                                                variant="default"
                                                                className="hover:cursor-pointer"
                                                                render={
                                                                    <Link
                                                                        href={`/admin/products/${id}/edit`}
                                                                    />
                                                                }
                                                            >
                                                                <Pencil aria-hidden="true" />
                                                                Edit
                                                            </DropdownMenuItem>

                                                            <DropdownMenuItem
                                                                variant="destructive"
                                                                className="hover:cursor-pointer"
                                                                onClick={() =>
                                                                    setSelectedProduct(
                                                                        {
                                                                            id,
                                                                            name,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                <Trash aria-hidden="true" />
                                                                Delete
                                                            </DropdownMenuItem>
                                                        </DropdownMenuGroup>
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            </TableCell>
                                        )}
                                    </TableRow>
                                ),
                            )}
                        </TableBody>
                    </Table>
                </CardContent>

                <div className="mt-6 flex flex-col items-center justify-between gap-4 border-t border-storefront-border p-4 pb-0 sm:flex-row">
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
