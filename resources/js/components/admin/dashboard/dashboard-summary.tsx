import { Card, CardContent } from '@/components/ui/card';
import type { DashboardSummaryData } from '@/types/dashboard';
import {
    BoxIcon,
    ShoppingCartIcon,
    TagIcon,
    TriangleExclamationPointIcon,
} from 'lucide-react';

type DashboardSummaryProps = {
    summary: DashboardSummaryData;
    lowStockThreshold: number;
};

export default function DashboardSummary({
    summary,
    lowStockThreshold,
}: DashboardSummaryProps) {
    const cards = [
        {
            label: 'Pending orders',
            description: 'Awaiting staff approval',
            value: '-',
            icon: ShoppingCartIcon,
        },
        {
            label: 'Active products',
            description: 'Visible in the storefront catalog',
            value: summary['active_products'],
            icon: BoxIcon,
        },
        {
            label: 'Low stock',
            description: `Active products with ${lowStockThreshold} or fewer units`,
            value: summary['low_stock_products'],
            icon: TriangleExclamationPointIcon,
        },
        {
            label: 'Categories',
            description: 'Total categories in the catalog',
            value: summary['categories'],
            icon: TagIcon,
        },
    ];

    const filteredCards = cards.filter((item) => item.value !== null);

    return (
        <section className="grid grid-cols-1 gap-4 xs:grid-cols-2 xl:grid-cols-4">
            {filteredCards.map(({ label, description, value, icon: Icon }) => (
                <Card
                    key={label}
                    className="rounded-storefront-card border-storefront-border bg-storefront-surface shadow-none"
                >
                    <CardContent className="flex items-start gap-3 px-5">
                        <Icon
                            className="size-5 shrink-0 text-storefront-brand"
                            aria-hidden="true"
                        />
                        <div className="min-w-0">
                            <p className="text-sm leading-tight font-medium">
                                {label}
                            </p>
                            <p className="mt-1 text-3xl font-bold tabular-nums">
                                {value}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            ))}
        </section>
    );
}
