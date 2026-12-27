import { Button } from '@/components/ui/button';
import { Minus, Plus } from 'lucide-react';

type ProductCartControlProps = {
    productName: string;
    quantity: number;
    maxQuantity: number;
    onIncrease: () => void;
    onDecrease: () => void;
    cartIsFull?: boolean;
    disabled?: boolean;
};

export default function ProductCartControl({
    productName,
    quantity,
    maxQuantity,
    onIncrease,
    onDecrease,
    cartIsFull = false,
    disabled = false,
}: ProductCartControlProps) {
    if (quantity === 0) {
        return (
            <Button
                type="button"
                variant="outline"
                size="sm"
                disabled={disabled || maxQuantity <= 0 || cartIsFull}
                onClick={onIncrease}
                aria-label={
                    maxQuantity <= 0
                        ? `${productName} is out of stock`
                        : cartIsFull
                          ? `Cart is full. Cannot add ${productName}`
                          : `Add ${productName} to cart`
                }
                className="h-9 cursor-pointer gap-1.5 rounded-lg border-storefront-brand/20 bg-storefront-brand/5 px-3 text-xs font-semibold text-storefront-brand shadow-none transition-colors hover:border-storefront-brand/40 hover:bg-storefront-brand/10 hover:text-storefront-brand"
            >
                {maxQuantity > 0 && (
                    <Plus aria-hidden="true" className="size-3.5" />
                )}

                {maxQuantity <= 0
                    ? 'Out of stock'
                    : cartIsFull
                      ? 'Cart full'
                      : 'Add to cart'}
            </Button>
        );
    }

    return (
        <div
            role="group"
            aria-label={`Cart quantity for ${productName}`}
            className="inline-flex h-9 items-center gap-1 rounded-lg border border-storefront-brand/20 bg-storefront-brand/5 p-0.5"
        >
            <Button
                type="button"
                variant="ghost"
                size="icon"
                onClick={onDecrease}
                disabled={disabled}
                aria-label={`Decrease quantity of ${productName}`}
                className="size-8 cursor-pointer rounded-md text-storefront-brand hover:bg-storefront-brand/10 hover:text-storefront-brand"
            >
                <Minus aria-hidden="true" className="size-3.5" />
            </Button>

            <span
                aria-live="polite"
                aria-atomic="true"
                className="min-w-7 text-center text-sm font-semibold text-storefront-brand tabular-nums"
            >
                {quantity}
            </span>

            <Button
                type="button"
                variant="ghost"
                size="icon"
                disabled={disabled || quantity >= maxQuantity}
                onClick={onIncrease}
                aria-label={`Increase quantity of ${productName}`}
                className="size-8 cursor-pointer rounded-md text-storefront-brand hover:bg-storefront-brand/10 hover:text-storefront-brand"
            >
                <Plus aria-hidden="true" className="size-3.5" />
            </Button>
        </div>
    );
}
