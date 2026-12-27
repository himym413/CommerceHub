import { useCart } from '@/hooks/use-cart';
import { Link, usePage } from '@inertiajs/react';
import { Menu, ShoppingCart, X } from 'lucide-react';
import { useRef, useState } from 'react';

type Auth = {
    isAuthenticated: boolean;
};

const navigation = [
    { label: 'Categories', href: '/#categories' },
    { label: 'Products', href: '/#products' },
];

const navigationLinkClass =
    'flex h-10 items-center rounded-full px-4 text-sm font-semibold text-storefront-muted transition-colors hover:bg-storefront-brand/5 hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand';

export default function StorefrontHeader() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { items } = useCart();
    const [isOpenMenu, setIsOpenMenu] = useState(false);
    const menuButtonRef = useRef<HTMLButtonElement>(null);

    const cartQuantity = items.reduce(
        (total, item) => total + item.quantity,
        0,
    );

    function closeMenu() {
        setIsOpenMenu(false);
    }

    const accountActions = auth.isAuthenticated ? (
        <Link
            href="/logout"
            method="post"
            as="button"
            type="button"
            onClick={closeMenu}
            className="inline-flex h-10 flex-1 cursor-pointer items-center justify-center rounded-full border border-storefront-border px-4 text-sm font-semibold text-storefront-muted transition-colors hover:bg-storefront-brand/5 hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand md:flex-none"
        >
            Log out
        </Link>
    ) : (
        <>
            <Link
                href="/login"
                onClick={closeMenu}
                className="inline-flex h-10 flex-1 items-center justify-center rounded-full px-4 text-sm font-semibold text-storefront-muted transition-colors hover:bg-storefront-brand/5 hover:text-storefront-brand focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand md:flex-none"
            >
                Log in
            </Link>

            <Link
                href="/register"
                onClick={closeMenu}
                className="inline-flex h-10 flex-1 items-center justify-center rounded-full bg-storefront-brand px-5 text-sm font-semibold text-storefront-canvas shadow-sm transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand md:flex-none"
            >
                Register
            </Link>
        </>
    );

    return (
        <header
            className="relative z-30 mb-3 border-b border-storefront-border bg-storefront-surface font-storefront-body"
            onKeyDown={(event) => {
                if (event.key === 'Escape' && isOpenMenu) {
                    event.preventDefault();
                    closeMenu();
                    menuButtonRef.current?.focus();
                }
            }}
        >
            <nav aria-label="Main navigation">
                <div className="mx-auto flex h-18 max-w-storefront items-center justify-between gap-4 px-storefront-gutter">
                    <Link
                        href="/"
                        aria-label="CommerceHub home"
                        onClick={closeMenu}
                        className="shrink-0 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-storefront-brand"
                    >
                        <img
                            src="/images/commercehub-logo.png"
                            alt="CommerceHub"
                            className="block h-auto w-36 sm:w-40"
                        />
                    </Link>

                    <ul className="hidden flex-1 items-center justify-center gap-1 md:flex">
                        {navigation.map(({ label, href }) => (
                            <li key={href}>
                                <Link
                                    href={href}
                                    onClick={closeMenu}
                                    className={navigationLinkClass}
                                >
                                    {label}
                                </Link>
                            </li>
                        ))}
                    </ul>

                    <div className="flex shrink-0 items-center gap-2">
                        <div className="hidden items-center gap-1 md:flex">
                            {accountActions}
                        </div>

                        <span
                            aria-hidden="true"
                            className="mx-1 hidden h-6 w-px bg-storefront-border md:block"
                        />

                        <button
                            type="button"
                            disabled
                            aria-label={`Cart, ${cartQuantity} ${cartQuantity === 1 ? 'item' : 'items'}`}
                            title="Cart is coming soon"
                            className="inline-flex h-10 shrink-0 cursor-not-allowed items-center gap-2 rounded-full border border-storefront-border bg-storefront-canvas px-3 text-storefront-muted"
                        >
                            <ShoppingCart
                                aria-hidden="true"
                                className="size-4.5"
                            />

                            <span className="hidden text-sm font-semibold sm:inline">
                                Cart
                            </span>

                            <span className="flex size-5 items-center justify-center rounded-full bg-storefront-brand/10 text-xs font-bold text-storefront-brand">
                                {cartQuantity}
                            </span>
                        </button>

                        <button
                            ref={menuButtonRef}
                            type="button"
                            aria-label={
                                isOpenMenu
                                    ? 'Close navigation'
                                    : 'Open navigation'
                            }
                            aria-expanded={isOpenMenu}
                            aria-controls="storefront-menu"
                            onClick={() => setIsOpenMenu((open) => !open)}
                            className="inline-flex size-10 cursor-pointer items-center justify-center rounded-full border border-storefront-border text-storefront-brand transition-colors hover:bg-storefront-brand/5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand md:hidden"
                        >
                            {isOpenMenu ? (
                                <X aria-hidden="true" className="size-5" />
                            ) : (
                                <Menu aria-hidden="true" className="size-5" />
                            )}
                        </button>
                    </div>
                </div>

                <div
                    id="storefront-menu"
                    hidden={!isOpenMenu}
                    className="border-t border-storefront-border bg-storefront-surface md:hidden"
                >
                    <div className="mx-auto max-w-storefront px-storefront-gutter py-4">
                        <ul className="grid gap-1">
                            {navigation.map(({ label, href }) => (
                                <li key={href}>
                                    <Link
                                        href={href}
                                        onClick={closeMenu}
                                        className={navigationLinkClass}
                                    >
                                        {label}
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="mt-4 flex items-center gap-2 border-t border-storefront-border pt-4">
                            {accountActions}
                        </div>
                    </div>
                </div>
            </nav>
        </header>
    );
}
