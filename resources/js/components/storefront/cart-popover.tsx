import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useCart } from '@/hooks/use-cart';
import { useCartPreview } from '@/hooks/use-cart-preview';
import { ShoppingCart, X } from 'lucide-react';
import { useId, useState } from 'react';
import CartPreviewContent from './cart-preview-content';
import { Link } from '@inertiajs/react';

type CartPopoverProps = {
    onOpen?: () => void;
};

export default function CartPopover({ onOpen }: CartPopoverProps) {
    const { items, isLoaded } = useCart();
    const [isOpen, setIsOpen] = useState(false);
    const titleId = useId();

    const previewRequest = useCartPreview(
        items,
        isOpen && isLoaded && items.length > 0,
    );

    const cartQuantity = items.reduce(
        (total, item) => total + item.quantity,
        0,
    );

    return (
        <Popover
            open={isOpen}
            onOpenChange={(open) => {
                if (open) {
                    previewRequest.refresh();
                    onOpen?.();
                }

                setIsOpen(open);
            }}
        >
            <PopoverTrigger
                render={
                    <button
                        type="button"
                        aria-label={
                            isLoaded
                                ? `Cart, ${cartQuantity} ${
                                      cartQuantity === 1 ? 'item' : 'items'
                                  }`
                                : 'Cart'
                        }
                        className="inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-full border border-storefront-brand/20 bg-storefront-brand/5 px-3 text-storefront-brand transition-colors hover:border-storefront-brand/40 hover:bg-storefront-brand/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                    />
                }
            >
                <ShoppingCart aria-hidden="true" className="size-4.5" />

                <span className="hidden text-sm font-semibold sm:inline">
                    Cart
                </span>

                <span className="flex min-w-5 items-center justify-center rounded-full bg-storefront-brand px-1.5 py-0.5 text-xs font-bold text-storefront-canvas tabular-nums">
                    {isLoaded ? cartQuantity : '…'}
                </span>
            </PopoverTrigger>

            <PopoverContent
                side="bottom"
                align="end"
                sideOffset={12}
                aria-labelledby={titleId}
                className="flex max-h-[min(80dvh,var(--available-height))] w-[min(24rem,calc(100vw-2rem))] flex-col gap-0 overflow-hidden rounded-2xl border border-storefront-border bg-storefront-surface p-0 text-storefront-ink shadow-xl"
            >
                <div className="flex shrink-0 items-center justify-between gap-3 border-b border-storefront-border px-5 py-4">
                    <h2
                        id={titleId}
                        className="font-storefront-heading text-lg font-bold"
                    >
                        Your cart
                    </h2>

                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Close cart"
                        onClick={() => setIsOpen(false)}
                        className="size-8 cursor-pointer rounded-full text-storefront-muted hover:bg-storefront-brand/5 hover:text-storefront-brand"
                    >
                        <X aria-hidden="true" className="size-4" />
                    </Button>
                </div>

                <CartPreviewContent
                    request={previewRequest}
                    onNavigate={() => setIsOpen(false)}
                />

                <div className="flex shrink-0 flex-col gap-2 border-t border-storefront-border px-5 py-4">
                    {isLoaded && items.length > 0 && (
                        <Link
                            href="/checkout"
                            onClick={() => setIsOpen(false)}
                            className="inline-flex h-11 w-full items-center justify-center rounded-lg bg-storefront-brand px-4 text-sm font-semibold text-storefront-canvas transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                        >
                            Proceed to checkout
                        </Link>
                    )}

                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setIsOpen(false)}
                        className="w-full cursor-pointer rounded-lg"
                    >
                        Continue shopping
                    </Button>
                </div>
            </PopoverContent>
        </Popover>
    );
}
