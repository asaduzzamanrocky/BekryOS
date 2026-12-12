import { Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    CakeSlice,
    LayoutGrid,
    ReceiptText,
    Settings,
    Store,
    Tags,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { can } = usePage().props;
    const mainNavItems: NavItem[] = [
        ...(can.viewReports
            ? [{ title: t('Dashboard'), href: dashboard(), icon: LayoutGrid }]
            : []),
        ...(can.manageCatalog
            ? [
                  { title: t('Products'), href: '/products', icon: CakeSlice },
                  { title: t('Categories'), href: '/categories', icon: Tags },
              ]
            : []),
        ...(can.viewReports
            ? [
                  { title: t('Sales'), href: '/sales', icon: ReceiptText },
                  {
                      title: t('Cash shifts'),
                      href: '/cash-shifts',
                      icon: Banknote,
                  },
              ]
            : []),
        { title: t('Settings'), href: '/settings', icon: Settings },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                <SidebarGroup className="px-2 py-0">
                    <SidebarGroupLabel>{t('Checkout')}</SidebarGroupLabel>
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton
                                asChild
                                tooltip={{ children: t('Open POS') }}
                            >
                                <a href="/pos">
                                    <Store aria-hidden="true" />
                                    <span>{t('Open POS')}</span>
                                </a>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
