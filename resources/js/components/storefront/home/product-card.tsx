import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ProductWithCategory } from '@/types/product';
import { Link } from '@inertiajs/react';

type ProductCardProps = {
    product: ProductWithCategory;
};

export default function ProductCard({ product }: ProductCardProps) {
    const inStock = product.available_stock > 0;

    return (
        <li>
            <Link
                href={`/products/${product.id}`}
                className="group block h-full rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
            >
                {' '}
                <Card className="h-full">
                    <CardHeader>
                        <img
                            src={
                                product.image_path
                                    ? `/storage/${product.image_path}`
                                    : '/images/product-placeholder.png'
                            }
                            alt={product.name}
                            loading="lazy"
                            className="mx-auto h-25 w-full object-contain"
                        />
                    </CardHeader>
                    <CardContent>
                        <span className="text-xs font-medium text-storefront-muted">
                            {product.category.name}
                        </span>
                        <CardTitle className="line-clamp-1 font-bold">
                            {product.name}
                        </CardTitle>
                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2">
                            <p className="font-bold">{product.price} KM</p>
                            <div className="flex items-center gap-1">
                                <span
                                    className={`h-2 w-2 shrink-0 rounded-full ${inStock ? 'bg-green-700' : 'bg-amber-800'}`}
                                    aria-hidden="true"
                                ></span>
                                <span
                                    className={`text-xs ${
                                        inStock
                                            ? 'text-green-700'
                                            : 'text-amber-800'
                                    }`}
                                >
                                    {inStock ? 'In stock' : 'Out of stock'}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </Link>
        </li>
    );
}
