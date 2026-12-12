import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { t } from '@/lib/i18n';
import { playClick } from '@/lib/sound';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    grouped = true,
}: {
    items: NavItem[];
    grouped?: boolean;
}) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    const menu = (
        <SidebarMenu>
            {items.map((item) => (
                <SidebarMenuItem key={item.title}>
                    <SidebarMenuButton
                        asChild
                        isActive={isCurrentOrParentUrl(item.href)}
                        tooltip={{ children: item.title }}
                    >
                        <Link href={item.href} prefetch onClick={playClick}>
                            {item.icon && <item.icon />}
                            <span>{item.title}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            ))}
        </SidebarMenu>
    );

    if (!grouped) {
        return menu;
    }

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{t('Bakery')}</SidebarGroupLabel>
            {menu}
        </SidebarGroup>
    );
}
