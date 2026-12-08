import DashboardSummary from '@/components/admin/dashboard/dashboard-summary';
import LowStock from '@/components/admin/dashboard/low-stock';
import RecentOrders from '@/components/admin/dashboard/recent-orders';
import AdminLayout from '@/layouts/admin-layout';
import type { DashboardProps } from '@/types/dashboard';

export default function Dashboard({
    summary,
    lowStockThreshold,
    lowStockProducts,
}: DashboardProps) {
    return (
        <AdminLayout title="Dashboard" subtitle="Review orders and inventory">
            <div className="space-y-6">
                <DashboardSummary
                    summary={summary}
                    lowStockThreshold={lowStockThreshold}
                />
                <div className="flex flex-col items-start gap-5 lg:flex-row">
                    <RecentOrders />
                    {summary.low_stock_products !== null && (
                        <LowStock products={lowStockProducts} />
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
