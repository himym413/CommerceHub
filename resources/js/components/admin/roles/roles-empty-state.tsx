import { Card, CardContent } from '@/components/ui/card';
import { Shield } from 'lucide-react';

export default function RolesEmptyState() {
    return (
        <Card className="rounded-lg border-storefront-border bg-storefront-surface shadow-none">
            <CardContent className="flex flex-col items-center px-6 py-10 text-center">
                <Shield
                    aria-hidden="true"
                    strokeWidth={1.5}
                    className="size-8 text-storefront-brand"
                />

                <h2 className="mt-4 text-lg font-semibold text-storefront-ink">
                    No roles available
                </h2>

                <p className="mt-1 text-sm text-storefront-muted">
                    No roles have been created yet.
                </p>
            </CardContent>
        </Card>
    );
}
