import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Link, usePage } from '@inertiajs/react';

export function NavAdministration({
    projects,
}: {
    projects: {
        name: string;
        url: string;
        icon: React.ReactNode;
        isActive?: boolean;
    }[];
}) {
    const { url } = usePage();
    const pathname = url.split(/[?#]/)[0] ?? '/';

    return (
        <SidebarGroup>
            <SidebarGroupLabel>Administration</SidebarGroupLabel>
            <SidebarMenu>
                {projects.map((item) => (
                    <SidebarMenuItem key={item.name}>
                        <SidebarMenuButton
                            render={
                                <Link href={item.url} aria-label={item.name} />
                            }
                            isActive={
                                pathname === item.url ||
                                pathname.startsWith(`${item.url}/`)
                            }
                            tooltip={item.name}
                        >
                            {item.icon}
                            <span>{item.name}</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}
