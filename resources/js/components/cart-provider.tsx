import { CartContext } from '@/contexts/cart-context';
import type { CartItem } from '@/types/cart';
import { type ReactNode, useState } from 'react';

type CartProviderProps = {
    children: ReactNode;
};

export default function CartProvider({ children }: CartProviderProps) {
    const [items, setItems] = useState<CartItem[]>([]);

    function increaseQuantity(productId: number, maxQuantity: number): void {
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

    return (
        <CartContext value={{ items, increaseQuantity, decreaseQuantity }}>
            {children}
        </CartContext>
    );
}
