import type { CartItem } from '@/types/cart';
import { createContext } from 'react';

export type CartContextValue = {
    items: CartItem[];
    increaseQuantity: (productId: number, maxQuantity: number) => void;
    decreaseQuantity: (productId: number) => void;
    isLoaded: boolean;
};

export const CartContext = createContext<CartContextValue | undefined>(
    undefined,
);
