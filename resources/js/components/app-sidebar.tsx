import { Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    CakeSlice,
    Boxes,
    CreditCard,
    CookingPot,
    HeartHandshake,
    LayoutGrid,
    MessageSquareText,
    PackageSearch,
    ReceiptText,
    Settings,
    Tags,
    Truck,
    WalletCards,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarGroup,
    SidebarGroupLabel,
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
    const groups: { label: string; items: NavItem[] }[] = [
        {
            label: t('Overview'),
            items: [
                ...(can.viewReports
                    ? [
                          {
                              title: t('Dashboard'),
                              href: dashboard(),
                              icon: LayoutGrid,
                          },
                      ]
                    : []),
                { title: t('POS'), href: '/pos', icon: CookingPot },
            ],
        },
        {
            label: t('Sales'),
            items: can.viewReports
                ? [
                      {
                          title: t('Sales history'),
                          href: '/sales',
                          icon: ReceiptText,
                      },
                      {
                          title: t('Today’s sales'),
                          href: '/sales?date=today',
                          icon: ReceiptText,
                      },
                  ]
                : [
                      {
                          title: t('Today’s sales'),
                          href: '/sales?date=today',
                          icon: ReceiptText,
                      },
                  ],
        },
        {
            label: t('Products'),
            items: can.manageCatalog
                ? [
                      {
                          title: t('Products'),
                          href: '/products',
                          icon: CakeSlice,
                      },
                      {
                          title: t('Categories'),
                          href: '/categories',
                          icon: Tags,
                      },
                  ]
                : [],
        },
        {
            label: t('Production & Stock'),
            items: can.manageCatalog
                ? [
                      {
                          title: t('Daily stock'),
                          href: '/daily-stock',
                          icon: Boxes,
                      },
                      {
                          title: t('Production batches'),
                          href: '/production-batches',
                          icon: CookingPot,
                      },
                      {
                          title: t('Expiry tracker'),
                          href: '/expiry',
                          icon: PackageSearch,
                      },
                      {
                          title: t('Stock ledger'),
                          href: '/stock-ledger',
                          icon: ReceiptText,
                      },
                      {
                          title: t('Wastage'),
                          href: '/wastage',
                          icon: PackageSearch,
                      },
                  ]
                : [],
        },
        {
            label: t('Food Delivery'),
            items: can.manageCatalog
                ? [
                      {
                          title: t('Deliveries'),
                          href: '/deliveries',
                          icon: Truck,
                      },
                      {
                          title: t('Riders'),
                          href: '/riders',
                          icon: HeartHandshake,
                      },
                      {
                          title: t('Zones & time slots'),
                          href: '/delivery-zones',
                          icon: PackageSearch,
                      },
                      {
                          title: t('Delivery partners'),
                          href: '/deliveries',
                          icon: Truck,
                      },
                  ]
                : [],
        },
        {
            label: t('Accounts'),
            items: can.viewReports
                ? [
                      {
                          title: t('Overview'),
                          href: '/accounts',
                          icon: LayoutGrid,
                      },
                      {
                          title: t('Accounts'),
                          href: '/accounts/list',
                          icon: WalletCards,
                      },
                      {
                          title: t('Expenses'),
                          href: '/accounts/expenses',
                          icon: ReceiptText,
                      },
                      {
                          title: t('Income'),
                          href: '/accounts/income',
                          icon: Banknote,
                      },
                      {
                          title: t('Transfers'),
                          href: '/accounts/transfers',
                          icon: CreditCard,
                      },
                      {
                          title: t('Day book'),
                          href: '/accounts/day-book',
                          icon: ReceiptText,
                      },
                      {
                          title: t('Cash & bank book'),
                          href: '/accounts/books',
                          icon: WalletCards,
                      },
                      {
                          title: t('Reports'),
                          href: '/accounts/reports',
                          icon: LayoutGrid,
                      },
                  ]
                : [],
        },
        {
            label: t('Other'),
            items: [
                ...(can.viewReports
                    ? [
                          {
                              title: t('Payment methods'),
                              href: '/payment-methods',
                              icon: CreditCard,
                          },
                          {
                              title: t('Cash register'),
                              href: '/cash-shifts',
                              icon: Banknote,
                          },
                      ]
                    : []),
                ...(can.viewReports
                    ? [
                          {
                              title: t('SMS'),
                              href: '/settings?tab=sms',
                              icon: MessageSquareText,
                          },
                      ]
                    : []),
                { title: t('Settings'), href: '/settings', icon: Settings },
            ],
        },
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
                {groups.map((group) =>
                    group.items.length > 0 ? (
                        <SidebarGroup key={group.label} className="px-2 py-1">
                            <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                            <NavMain items={group.items} grouped={false} />
                        </SidebarGroup>
                    ) : null,
                )}
            </SidebarContent>
        </Sidebar>
    );
}
