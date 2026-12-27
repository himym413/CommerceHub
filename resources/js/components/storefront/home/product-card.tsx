import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useCart } from '@/hooks/use-cart';
import type { ProductWithCategory } from '@/types/product';
import { Link } from '@inertiajs/react';
import ProductCartControl from '../product-cart-control';
import { MAX_CART_ITEMS, MAX_CART_QUANTITY } from '@/lib/cart';

type ProductCardProps = {
    product: ProductWithCategory;
};

export default function ProductCard({ product }: ProductCardProps) {
    const { items, increaseQuantity, decreaseQuantity, isLoaded } = useCart();

    const quantity =
        items.find((item) => item.product_id === product.id)?.quantity ?? 0;

    const maxQuantity = Math.min(product.available_stock, MAX_CART_QUANTITY);
    const cartIsFull = items.length >= MAX_CART_ITEMS;
    const inStock = product.available_stock > 0;

    return (
        <li>
            <Card className="h-full">
                <Link
                    href={`/products/${product.id}`}
                    className="group block h-full rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                >
                    {' '}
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
                </Link>

                <CardFooter className="mt-auto justify-end">
                    <ProductCartControl
                        productName={product.name}
                        quantity={quantity}
                        maxQuantity={maxQuantity}
                        cartIsFull={cartIsFull}
                        onIncrease={() =>
                            increaseQuantity(product.id, maxQuantity)
                        }
                        onDecrease={() => decreaseQuantity(product.id)}
                        disabled={!isLoaded}
                    />
                </CardFooter>
            </Card>
        </li>
    );
}
