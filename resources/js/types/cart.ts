export type CartItem = {
    product_id: number;
    quantity: number;
};

export type ResolvedCartItem = {
    product_id: number;
    quantity: number;
    name: string | null;
    image_path: string | null;
    unit_price_cents: number | null;
    line_total_cents: number | null;
    available_stock: number;
    status: 'available' | 'out_of_stock' | 'insufficient_stock' | 'unavailable';
};

export type CartPreviewResponse = {
    items: ResolvedCartItem[];
    subtotal_cents: number;
    items_ready: boolean;
};
