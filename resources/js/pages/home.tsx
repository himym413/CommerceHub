import StorefrontHeader from '@/components/storefront/storefront-header';
import HomeHero from '@/components/storefront/home/home-hero';
import FeaturedCategories from '@/components/storefront/home/featured-categories';
import type { Category, ProductWithCategory } from '@/types/product';
import ProductList from '@/components/storefront/home/product-list';
import type { Paginated } from '@/types/pagination';

type HomeProps = {
    products: Paginated<ProductWithCategory>;
    categories: Category[];
    filters: {
        search: string;
        category: string | null;
        sort: string;
    };
};

export default function Home({ products, categories, filters }: HomeProps) {
    return (
        <>
            <StorefrontHeader />

            <main className="bg-storefront-canvas font-storefront-body text-storefront-ink">
                <HomeHero />
                <FeaturedCategories categories={categories} />
                <ProductList
                    key={JSON.stringify([filters.search, filters.category])}
                    products={products}
                    categories={categories}
                    filters={filters}
                />
            </main>
        </>
    );
}
