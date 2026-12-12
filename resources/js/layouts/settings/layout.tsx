import { Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    Building2,
    Calculator,
    History,
    MessageSquare,
    Percent,
    Printer,
    ShieldCheck,
    SlidersHorizontal,
    Store,
    Truck,
    UserRound,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { PropsWithChildren } from 'react';
import { PageHeader } from '@/components/page-header';
import { t } from '@/lib/i18n';
import { playClick } from '@/lib/sound';
import { cn } from '@/lib/utils';

type SettingsTab = {
    href: string;
    label: string;
    icon: LucideIcon;
    visible: boolean;
};

export default function SettingsLayout({ children }: PropsWithChildren) {
    const page = usePage();
    const { can, tab } = page.props;
    const nav = useRef<HTMLElement>(null);
    const current =
        typeof tab === 'string'
            ? `/settings?tab=${tab}`
            : page.url.split('?')[0];

    const tabs: SettingsTab[] = [
        {
            href: '/settings?tab=business',
            label: t('Business'),
            icon: Building2,
            visible: can.manageBusiness,
        },
        {
            href: '/settings?tab=branches',
            label: t('Branches'),
            icon: Store,
            visible: can.manageBranches,
        },
        {
            href: '/settings?tab=receipt',
            label: t('Receipt & printer'),
            icon: Printer,
            visible: can.manageBranches,
        },
        {
            href: '/settings?tab=tax',
            label: t('Tax'),
            icon: Percent,
            visible: can.manageBusiness,
        },
        {
            href: '/settings?tab=payments',
            label: t('Payment methods'),
            icon: Banknote,
            visible: can.manageBranches,
        },
        {
            href: '/settings?tab=cash',
            label: t('Cash register'),
            icon: Calculator,
            visible: can.manageBranches,
        },
        {
            href: '/settings?tab=delivery',
            label: t('Delivery'),
            icon: Truck,
            visible: can.manageBranches,
        },
        {
            href: '/settings?tab=sms',
            label: t('SMS'),
            icon: MessageSquare,
            visible: can.manageBusiness,
        },
        {
            href: '/settings?tab=staff',
            label: t('Staff'),
            icon: Users,
            visible: can.manageBusiness,
        },
        {
            href: '/settings?tab=audit',
            label: t('Activity log'),
            icon: History,
            visible: can.manageBusiness,
        },
        {
            href: '/settings?tab=preferences',
            label: t('Preferences'),
            icon: SlidersHorizontal,
            visible: true,
        },
        {
            href: '/settings/profile',
            label: t('Profile'),
            icon: UserRound,
            visible: true,
        },
        {
            href: '/settings/security',
            label: t('Security'),
            icon: ShieldCheck,
            visible: true,
        },
    ];

    // On phones the tabs scroll sideways, so bring the current one into view.
    useEffect(() => {
        const active = nav.current?.querySelector<HTMLElement>(
            '[aria-current="page"]',
        );

        if (nav.current && active) {
            nav.current.scrollLeft = active.offsetLeft - 16;
        }
    }, [current]);

    return (
        <main className="space-y-6 p-4 md:p-8">
            <PageHeader
                title={t('Settings')}
                description={t('Your bakery, your branches and your account.')}
            />
            <div className="flex flex-col gap-6 lg:flex-row lg:gap-10">
                <nav
                    ref={nav}
                    aria-label={t('Settings')}
                    className="relative -mx-4 flex gap-1 overflow-x-auto px-4 pb-2 md:-mx-8 md:px-8 lg:mx-0 lg:w-56 lg:shrink-0 lg:flex-col lg:overflow-visible lg:p-0"
                >
                    {tabs
                        .filter(({ visible }) => visible)
                        .map(({ href, label, icon: Icon }) => {
                            const active = href === current;

                            return (
                                <Link
                                    key={href}
                                    href={href}
                                    onClick={playClick}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'flex min-h-11 shrink-0 items-center gap-2.5 rounded-lg px-3 text-sm font-medium whitespace-nowrap transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset',
                                        active
                                            ? 'bg-primary text-primary-foreground'
                                            : 'text-muted-foreground hover:bg-accent hover:text-accent-foreground',
                                    )}
                                >
                                    <Icon
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                    {label}
                                </Link>
                            );
                        })}
                </nav>
                <div className="min-w-0 flex-1 space-y-6 lg:max-w-3xl">
                    {children}
                </div>
            </div>
        </main>
    );
}
