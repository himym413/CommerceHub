import type { CartItem, CartPreviewResponse } from '@/types/cart';
import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';

type PreviewResult = {
    source: CartItem[] | null;
    data: CartPreviewResponse | null;
    error: string | null;
};

export function useCartPreview(items: CartItem[], enabled: boolean) {
    const { post, transform, cancel } = useHttp<
        { items: CartItem[] },
        CartPreviewResponse
    >({ items: [] });

    const [result, setResult] = useState<PreviewResult | null>(null);
    const [version, setVersion] = useState(0);

    useEffect(() => {
        if (!enabled) {
            return;
        }

        let active = true;

        function fail(message: string) {
            if (!active) {
                return;
            }

            setResult((previous) => ({
                source: items,
                data: previous?.data ?? null,
                error: message,
            }));
        }

        transform(() => ({ items }));

        void post('/cart/resolve', {
            onSuccess: (data) => {
                if (!active) {
                    return;
                }

                setResult({
                    source: items,
                    data,
                    error: null,
                });
            },
            onError: () => {
                fail(
                    'Some cart details are invalid. Update your cart and try again.',
                );
            },
        }).catch(() => {
            fail('Could not refresh your cart. Please try again.');
        });

        return () => {
            active = false;
            cancel();
        };
    }, [items, enabled, version, post, transform, cancel]);

    function refresh() {
        setResult((previous) =>
            previous ? { ...previous, source: null, error: null } : null,
        );

        setVersion((current) => current + 1);
    }

    const matchesCurrentItems = result?.source === items;

    return {
        preview: result?.data ?? null,
        error: enabled && matchesCurrentItems ? (result?.error ?? null) : null,
        isRefreshing: enabled && !matchesCurrentItems,
        isCurrent:
            enabled &&
            matchesCurrentItems &&
            result?.error === null &&
            result?.data !== null,
        refresh,
    };
}

export type CartPreviewRequest = ReturnType<typeof useCartPreview>;
