import { CartContext } from '@/contexts/cart-context';
import { readCart, writeCart } from '@/lib/cart';
import type { CartItem } from '@/types/cart';
import { type ReactNode, useEffect, useState } from 'react';
import { toast } from './ui/toast';

type CartProviderProps = {
    children: ReactNode;
};

export default function CartProvider({ children }: CartProviderProps) {
    const [items, setItems] = useState<CartItem[]>([]);
    const [isLoaded, setIsLoaded] = useState(false);

    useEffect(() => {
        setItems(readCart());
        setIsLoaded(true);
    }, []);

    useEffect(() => {
        if (!isLoaded) {
            return;
        }

        if (!writeCart(items)) {
            toast.add({
                title: 'Your cart could not be saved in this browser.',
                type: 'error',
            });
        }
    }, [items, isLoaded]);

    function increaseQuantity(productId: number, maxQuantity: number): void {
        if (!isLoaded) {
            return;
        }

        if (
            !Number.isSafeInteger(productId) ||
            productId <= 0 ||
            !Number.isSafeInteger(maxQuantity) ||
            maxQuantity <= 0
        ) {
            return;
        }

        const limit = Math.min(maxQuantity, 999);

        setItems((currentItems) => {
            const existingItem = currentItems.find(
                (item) => item.product_id === productId,
            );

            if (!existingItem) {
                if (currentItems.length >= 100) {
                    return currentItems;
                }

                return [
                    ...currentItems,
                    { product_id: productId, quantity: 1 },
                ];
            }

            if (existingItem.quantity >= limit) {
                return currentItems;
            }

            return currentItems.map((item) =>
                item.product_id === productId
                    ? { ...item, quantity: item.quantity + 1 }
                    : item,
            );
        });
    }

    function decreaseQuantity(productId: number): void {
        if (!isLoaded) {
            return;
        }

        if (!Number.isSafeInteger(productId) || productId <= 0) {
            return;
        }

        setItems((currentItems) => {
            const existingItem = currentItems.find(
                (item) => item.product_id === productId,
            );

            if (!existingItem) {
                return currentItems;
            }

            if (existingItem.quantity === 1) {
                return currentItems.filter(
                    (item) => item.product_id !== productId,
                );
            }

            return currentItems.map((item) =>
                item.product_id === productId
                    ? { ...item, quantity: item.quantity - 1 }
                    : item,
            );
        });
    }

    function removeItem(productId: number): void {
        if (!isLoaded || !Number.isSafeInteger(productId) || productId <= 0) {
            return;
        }

        setItems((currentItems) =>
            currentItems.filter((item) => item.product_id !== productId),
        );
    }

    return (
        <CartContext
            value={{
                items,
                increaseQuantity,
                decreaseQuantity,
                isLoaded,
                removeItem,
            }}
        >
            {children}
        </CartContext>
    );
}
