export type DashboardSummaryData = {
    total_products: number | null;
    active_products: number | null;
    low_stock_products: number | null;
    categories: number | null;
};

export type LowStockProduct = {
    id: number;
    name: string;
    available_stock: number;
};

export type DashboardProps = {
    summary: DashboardSummaryData;
    lowStockThreshold: number;
    lowStockProducts: LowStockProduct[];
};
