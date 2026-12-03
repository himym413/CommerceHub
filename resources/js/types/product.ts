export type Product = {
    id: number;
    category_id: number;
    name: string;
    description: string | null;
    image_path: string | null;
    sku: string;
    price: string;
    available_stock: number;
    is_active: boolean;
};

export type CategoryOption = {
    id: number;
    name: string;
};

export type ProductWithCategory = Product & {
    category: CategoryOption;
};
