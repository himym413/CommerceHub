import * as React from 'react';

import { NavOperations } from '@/components/nav-operations';
import { NavAdministration } from '@/components/nav-administration';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarRail,
} from '@/components/ui/sidebar';
import { House, Box, Tag, ShoppingCart, Users, ShieldUser } from 'lucide-react';
import { usePage } from '@inertiajs/react';

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
    const { auth } = usePage().props;

    const data = {
        operations: [
            {
                title: 'Dashboard',
                url: '/admin/dashboard',
                icon: <House />,
                visible: auth.can.accessAdmin,
            },
            {
                title: 'Categories',
                url: '/admin/categories',
                icon: <Tag />,
                visible: auth.can.viewCategories,
            },
            {
                title: 'Products',
                url: '/admin/products',
                icon: <Box />,
                visible: auth.can.viewProducts,
            },
            {
                title: 'Orders',
                url: '/admin/orders',
                icon: <ShoppingCart />,
                visible: true,
            },
        ],
        administration: [
            {
                name: 'Staff',
                url: '/admin/staff',
                icon: <Users />,
                visible: auth.can.viewStaff,
            },
            {
                name: 'Roles',
                url: '/admin/roles',
                icon: <ShieldUser />,
                visible: auth.can.viewRoles,
            },
        ],
    };

    const administrationItems = data.administration.filter(
        (item) => item.visible,
    );

    return (
        <Sidebar collapsible="icon" {...props}>
            <SidebarHeader>
                <a
                    href="/admin/dashboard"
                    aria-label="Commercehub dashboard"
                    className="flex h-9 items-center justify-center"
                >
                    <img
                        src="/images/commercehub-logo.png"
                        alt=""
                        className="w-40 group-data-[collapsible=icon]:hidden"
                    />
                    <img
                        src="/images/favicon-32x32.png"
                        alt=""
                        className="hidden size-6 shrink-0 object-contain group-data-[collapsible=icon]:block"
                    />
                </a>
            </SidebarHeader>
            <SidebarContent>
                <NavOperations
                    items={data.operations.filter((item) => item.visible)}
                />
                {administrationItems.length > 0 && (
                    <NavAdministration
                        projects={data.administration.filter(
                            (item) => item.visible,
                        )}
                    />
                )}
            </SidebarContent>
            <SidebarRail />
        </Sidebar>
    );
}
