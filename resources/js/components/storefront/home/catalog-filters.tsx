import { Button } from '@/components/ui/button';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectLabel,
    SelectSeparator,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { CategoryOption } from '@/types/product';
import { useForm } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { SyntheticEvent } from 'react';

type CatalogFiltersProps = {
    categories: CategoryOption[];
    filters: {
        search: string;
        category: string | null;
        sort: string;
    };
    onProcessingChange: (processing: boolean) => void;
};

export default function CatalogFilters({
    categories,
    filters,
    onProcessingChange,
}: CatalogFiltersProps) {
    const form = useForm({
        search: filters.search,
        category: filters.category ?? 'all',
        sort: filters.sort,
    });

    const categoryOptions = [
        { label: 'All categories', value: 'all' },
        ...categories.map((category) => ({
            label: category.name,
            value: String(category.id),
        })),
    ];

    const sortNameGroup = [{ label: 'A-Z', value: 'name_asc' }];

    const sortPriceGroup = [
        { label: 'Low to high', value: 'price_asc' },
        { label: 'High to low', value: 'price_desc' },
    ];

    const sortOptions = [...sortNameGroup, ...sortPriceGroup];

    function handleSubmit(event: SyntheticEvent<HTMLFormElement>) {
        event.preventDefault();

        form.transform((data) => ({
            search: data.search.trim() || undefined,
            category: data.category === 'all' ? undefined : data.category,
            sort: data.sort === 'name_asc' ? undefined : data.sort,
        }));

        form.get('/', {
            preserveState: true,
            preserveScroll: true,
            onStart: () => onProcessingChange(true),
            onFinish: () => onProcessingChange(false),
        });
    }

    return (
        <form method="get" action="/" onSubmit={handleSubmit}>
            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_14rem_auto_auto_auto]">
                <div className="relative min-w-0 sm:col-span-2 lg:col-span-1">
                    <Search
                        aria-hidden="true"
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        type="search"
                        name="search"
                        aria-label="Search products by name or SKU"
                        placeholder="Search products…"
                        value={form.data.search}
                        onChange={(event) =>
                            form.setData('search', event.target.value)
                        }
                        className="pl-9"
                        maxLength={100}
                    />
                </div>

                <Select
                    items={categoryOptions}
                    name="category"
                    value={form.data.category}
                    onValueChange={(value) =>
                        form.setData('category', value ?? 'all')
                    }
                >
                    <SelectTrigger
                        className="w-full"
                        aria-label="Filter by category"
                    >
                        <SelectValue />
                    </SelectTrigger>

                    <SelectContent alignItemWithTrigger={false}>
                        <SelectGroup>
                            {categoryOptions.map(({ label, value }) => (
                                <SelectItem key={value} value={value}>
                                    {label}
                                </SelectItem>
                            ))}
                        </SelectGroup>
                    </SelectContent>
                </Select>

                <Select
                    items={sortOptions}
                    name="sort"
                    value={form.data.sort}
                    onValueChange={(value) =>
                        form.setData('sort', value ?? 'name_asc')
                    }
                >
                    <SelectTrigger className="w-full" aria-label="Sort by">
                        <SelectValue />
                    </SelectTrigger>

                    <SelectContent alignItemWithTrigger={false}>
                        <SelectGroup>
                            <SelectLabel>Name</SelectLabel>
                            {sortNameGroup.map(({ label, value }) => (
                                <SelectItem key={value} value={value}>
                                    {label}
                                </SelectItem>
                            ))}
                        </SelectGroup>

                        <SelectSeparator />

                        <SelectGroup>
                            <SelectLabel>Price</SelectLabel>
                            {sortPriceGroup.map(({ label, value }) => (
                                <SelectItem key={value} value={value}>
                                    {label}
                                </SelectItem>
                            ))}
                        </SelectGroup>
                    </SelectContent>
                </Select>

                <Button
                    type="submit"
                    variant={'default'}
                    disabled={form.processing}
                    className="w-full cursor-pointer bg-storefront-brand hover:bg-storefront-brand hover:opacity-90"
                >
                    Search
                </Button>

                <Button
                    type="button"
                    variant={'outline'}
                    disabled={form.processing}
                    className="w-full cursor-pointer"
                    onClick={() => {
                        form.transform(() => ({}));

                        form.get('/', {
                            preserveState: false,
                            preserveScroll: true,
                            onStart: () => onProcessingChange(true),
                            onFinish: () => onProcessingChange(false),
                        });
                    }}
                >
                    Clear filters
                </Button>
            </div>

            {form.errors.search && <Error message={form.errors.search} />}
            {form.errors.category && <Error message={form.errors.category} />}
            {form.errors.sort && <Error message={form.errors.sort} />}
        </form>
    );
}
