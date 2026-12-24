import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { ProductWithCategory } from '@/types/product';
import { Link, usePage } from '@inertiajs/react';
import { MoreHorizontalIcon, Pencil, Trash } from 'lucide-react';

type ProductTableProps = {
    products: ProductWithCategory[];
    hasAppliedFilters: boolean;
    onDelete: (product: Pick<ProductWithCategory, 'id' | 'name'>) => void;
};

export default function ProductTable({
    products,
    hasAppliedFilters,
    onDelete,
}: ProductTableProps) {
    const { auth } = usePage().props;
    const canManageProducts = auth.can.manageProducts;

    return (
        <Table>
            <TableHeader>
                <TableRow className="bg-muted-foreground/10 hover:bg-muted-foreground/10">
                    <TableHead className="font-bold">Product</TableHead>
                    <TableHead className="font-bold">Category</TableHead>
                    <TableHead className="font-bold">Price</TableHead>
                    <TableHead className="font-bold">Stock</TableHead>
                    <TableHead className="font-bold">Status</TableHead>

                    {canManageProducts && (
                        <TableHead className="text-right font-bold">
                            Actions
                        </TableHead>
                    )}
                </TableRow>
            </TableHeader>

            <TableBody>
                {products.length === 0 && (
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
                                        Try a different search or clear your
                                        filters.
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

                {products.map(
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
                                                    className="cursor-pointer"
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
                                                    className="cursor-pointer"
                                                    onClick={() =>
                                                        onDelete({ id, name })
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
    );
}
