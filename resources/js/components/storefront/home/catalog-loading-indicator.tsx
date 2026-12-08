import { Spinner } from '../../ui/spinner';

export function CatalogLoadingIndicator() {
    return (
        <div
            role="status"
            className="flex items-center justify-center gap-3 py-8 text-storefront-brand"
        >
            <Spinner aria-hidden="true" className="size-6" />

            <span className="font-storefront-body text-base font-medium">
                Searching products…
            </span>
        </div>
    );
}
