import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { Link } from '@inertiajs/react';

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
                            isActive={location.pathname === item.url}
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
