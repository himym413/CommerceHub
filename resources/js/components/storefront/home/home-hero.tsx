export default function HomeHero() {
    return (
        <div className="mx-auto max-w-storefront px-storefront-gutter">
            <section
                className="flex min-h-80 items-center overflow-hidden rounded-storefront-card bg-storefront-sage bg-cover bg-center p-6 sm:min-h-96 sm:p-10 lg:min-h-[460px] lg:p-14"
                style={{
                    backgroundImage: "url('/images/commercehub-hero.png')",
                }}
            >
                <div className="max-w-[65%] sm:max-w-[50%] lg:max-w-[45%]">
                    <h1 className="font-storefront-heading text-storefront-hero-sm leading-tight font-bold text-storefront-ink md:text-storefront-hero">
                        Your everyday essentials, all in one place.
                    </h1>

                    <p className="mt-4 max-w-sm text-sm leading-relaxed text-storefront-ink/75 sm:text-base">
                        Stock up on pantry favourites, everyday groceries, and
                        household essentials. Discover what you need for the
                        week ahead.
                    </p>

                    <a
                        href="#products"
                        className="mt-6 inline-flex items-center justify-center rounded-lg bg-storefront-brand px-5 py-3 text-sm font-semibold text-storefront-surface transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                    >
                        Browse products
                    </a>
                </div>
            </section>
        </div>
    );
}
