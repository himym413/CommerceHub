import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from './components/ui/toast';
import CartProvider from './components/cart-provider';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
    withApp(app) {
        return (
            <CartProvider>
                {app}
                <Toaster />
            </CartProvider>
        );
    },
});
