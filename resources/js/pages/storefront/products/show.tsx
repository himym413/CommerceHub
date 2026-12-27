import ProductCartControl from '@/components/storefront/product-cart-control';
import StorefrontHeader from '@/components/storefront/storefront-header';
import { useCart } from '@/hooks/use-cart';
import { MAX_CART_ITEMS, MAX_CART_QUANTITY } from '@/lib/cart';
import type { ProductWithCategory } from '@/types/product';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ChevronRight } from 'lucide-react';

type ShowProductProps = {
    product: ProductWithCategory;
};

export default function ShowProduct({ product }: ShowProductProps) {
    const { items, increaseQuantity, decreaseQuantity, isLoaded } = useCart();

    const quantity =
        items.find((item) => item.product_id === product.id)?.quantity ?? 0;

    const maxQuantity = Math.min(product.available_stock, MAX_CART_QUANTITY);
    const cartIsFull = items.length >= MAX_CART_ITEMS;
    const inStock = product.available_stock > 0;

    return (
        <div className="flex min-h-svh flex-col bg-storefront-canvas font-storefront-body text-storefront-ink">
            <Head title={product.name} />

            <StorefrontHeader />

            <main className="flex-1">
                <div className="mx-auto max-w-storefront px-storefront-gutter py-6 sm:py-10">
                    <nav aria-label="Breadcrumb" className="mb-6 sm:mb-8">
                        <ol className="flex flex-wrap items-center gap-2 text-sm">
                            <li>
                                <Link
                                    href="/"
                                    className="rounded-sm text-storefront-muted transition-colors hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                                >
                                    Home
                                </Link>
                            </li>

                            <li aria-hidden="true">
                                <ChevronRight className="size-3.5 text-storefront-muted" />
                            </li>

                            <li>
                                <Link
                                    href="/#products"
                                    className="rounded-sm text-storefront-muted transition-colors hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                                >
                                    Products
                                </Link>
                            </li>

                            <li aria-hidden="true">
                                <ChevronRight className="size-3.5 text-storefront-muted" />
                            </li>

                            <li
                                aria-current="page"
                                className="min-w-0 font-medium wrap-break-word"
                            >
                                {product.name}
                            </li>
                        </ol>
                    </nav>

                    <article className="grid items-start gap-8 md:grid-cols-2 lg:gap-14">
                        <div className="min-w-0">
                            <div className="flex items-center justify-center rounded-2xl border border-storefront-border bg-storefront-surface p-8 sm:p-12">
                                <img
                                    src={
                                        product.image_path
                                            ? `/storage/${product.image_path}`
                                            : '/images/product-placeholder.png'
                                    }
                                    alt={product.name}
                                    className="h-64 w-full object-contain sm:h-80 lg:h-96"
                                />
                            </div>

                            <p className="mt-3 text-xs text-storefront-muted">
                                Product image for illustration purposes.
                            </p>
                        </div>

                        <div className="min-w-0 md:py-2">
                            <Link
                                href={`/?category=${product.category.id}#products`}
                                className="inline-flex rounded-full bg-storefront-brand/10 px-3 py-1 text-xs font-semibold text-storefront-brand transition-colors hover:bg-storefront-brand/15 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                            >
                                {product.category.name}
                            </Link>

                            <h1 className="mt-4 font-storefront-heading text-3xl leading-tight font-bold wrap-break-word sm:text-4xl lg:text-5xl">
                                {product.name}
                            </h1>

                            <p className="mt-3 text-sm wrap-break-word text-storefront-muted">
                                SKU: {product.sku}
                            </p>

                            <div
                                className={`mt-5 inline-flex items-center gap-2 text-sm font-medium ${
                                    inStock
                                        ? 'text-green-700'
                                        : 'text-amber-800'
                                }`}
                            >
                                <span
                                    aria-hidden="true"
                                    className={`size-2 shrink-0 rounded-full ${
                                        inStock
                                            ? 'bg-green-700'
                                            : 'bg-amber-800'
                                    }`}
                                />

                                {inStock ? 'In stock' : 'Out of stock'}
                            </div>

                            <p className="mt-5 text-3xl font-bold tracking-tight text-storefront-brand sm:text-4xl">
                                {product.price}
                                <span className="ml-2 text-xl font-medium">
                                    KM
                                </span>
                            </p>

                            <div className="mt-6">
                                <ProductCartControl
                                    productName={product.name}
                                    quantity={quantity}
                                    maxQuantity={maxQuantity}
                                    cartIsFull={cartIsFull}
                                    onIncrease={() =>
                                        increaseQuantity(
                                            product.id,
                                            maxQuantity,
                                        )
                                    }
                                    onDecrease={() =>
                                        decreaseQuantity(product.id)
                                    }
                                    disabled={!isLoaded}
                                />
                            </div>

                            {product.description && (
                                <section
                                    aria-labelledby="product-description-heading"
                                    className="mt-7 border-t border-storefront-border pt-6"
                                >
                                    <h2
                                        id="product-description-heading"
                                        className="font-storefront-heading text-xl font-bold"
                                    >
                                        About this product
                                    </h2>

                                    <p className="mt-3 leading-relaxed wrap-break-word whitespace-pre-line text-storefront-muted">
                                        {product.description}
                                    </p>
                                </section>
                            )}

                            <div className="mt-8 border-t border-storefront-border pt-6">
                                <Link
                                    href="/#products"
                                    className="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-storefront-brand transition-colors hover:underline hover:underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                                >
                                    <ArrowLeft
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    Back to products
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>
            </main>
        </div>
    );
}
