import { CartContext } from '@/contexts/cart-context';
import { useContext } from 'react';

export function useCart() {
    const context = useContext(CartContext);

    if (context === undefined) {
        throw new Error('useCart must be used within CartProvider.');
    }

    return context;
}
