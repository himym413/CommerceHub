import type { CartItem } from '@/types/cart';

export const MAX_CART_ITEMS = 100;
export const MAX_CART_QUANTITY = 999;

const CART_STORAGE_KEY = 'commercehub:cart';

export function readCart(): CartItem[] {
    try {
        const storedCart = localStorage.getItem(CART_STORAGE_KEY);

        if (storedCart === null) {
            return [];
        }

        const parsedCart: unknown = JSON.parse(storedCart);

        if (!Array.isArray(parsedCart) || parsedCart.length > MAX_CART_ITEMS) {
            return [];
        }

        if (!parsedCart.every(isCartItem)) {
            return [];
        }

        const productIds = new Set(parsedCart.map((item) => item.product_id));

        if (productIds.size !== parsedCart.length) {
            return [];
        }

        return parsedCart.map((item) => ({
            product_id: item.product_id,
            quantity: item.quantity,
        }));
    } catch {
        return [];
    }
}

function isCartItem(value: unknown): value is CartItem {
    if (
        typeof value !== 'object' ||
        value === null ||
        !('product_id' in value) ||
        !('quantity' in value)
    ) {
        return false;
    }

    return (
        typeof value.product_id === 'number' &&
        Number.isSafeInteger(value.product_id) &&
        value.product_id > 0 &&
        typeof value.quantity === 'number' &&
        Number.isSafeInteger(value.quantity) &&
        value.quantity > 0 &&
        value.quantity <= MAX_CART_QUANTITY
    );
}

export function writeCart(items: CartItem[]): boolean {
    try {
        localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));

        return true;
    } catch {
        return false;
    }
}
