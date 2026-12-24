import { Paginated } from '@/types/pagination';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
    PaginationNext,
    PaginationPrevious,
} from './ui/pagination';

type PaginationBlockProps = {
    items: Paginated<unknown>;
    label: string;
};

export default function PaginationBlock({
    items,
    label,
}: PaginationBlockProps) {
    return (
        <div className="mt-6 flex flex-col items-center justify-between gap-4 border-t border-storefront-border p-4 pb-0 sm:flex-row">
            <p className="text-sm text-storefront-muted">
                Showing {items.from ?? 0}–{items.to ?? 0} of {items.total}{' '}
                {label}
            </p>
            <Pagination className="mx-0 w-auto">
                <PaginationContent>
                    {items.prev_page_url && (
                        <PaginationItem>
                            <PaginationPrevious
                                href={items.prev_page_url}
                                preserveScroll
                            />
                        </PaginationItem>
                    )}

                    <PaginationItem>
                        <span className="px-3 text-sm">
                            Page {items.current_page} of {items.last_page}
                        </span>
                    </PaginationItem>

                    {items.next_page_url && (
                        <PaginationItem>
                            <PaginationNext
                                href={items.next_page_url}
                                preserveScroll
                            />
                        </PaginationItem>
                    )}
                </PaginationContent>
            </Pagination>
        </div>
    );
}
