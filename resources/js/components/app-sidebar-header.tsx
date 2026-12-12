import { usePage } from '@inertiajs/react';
import { Store } from 'lucide-react';
import { useEffect } from 'react';
import { BranchSwitcher } from '@/components/branch-switcher';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { HeaderControls } from '@/components/header-controls';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { UserMenu } from '@/components/user-menu';
import { t } from '@/lib/i18n';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { can } = usePage().props;

    return (
        <header className="shrink-0 space-y-2 border-b border-sidebar-border/50 px-4 py-2.5">
            <div className="flex items-center justify-between gap-2">
                <div className="flex min-w-0 items-center gap-2">
                    <SidebarTrigger className="-ml-2 size-11" />
                    <div className="hidden min-w-0 xl:block">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                </div>
                <div className="flex min-w-0 items-center gap-1 sm:gap-2">
                    {can.usePos && <PosButton />}
                    <HeaderControls />
                    <div className="hidden min-w-0 sm:block">
                        <BranchSwitcher />
                    </div>
                    <UserMenu />
                </div>
            </div>
            {/* No room beside the buttons on a phone, and people must see where they are. */}
            <div className="*:w-full *:max-w-none sm:hidden">
                <BranchSwitcher />
            </div>
        </header>
    );
}

/** The POS is a separate page, so this is a normal link. */
function PosButton() {
    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            // An open form could have unsaved work in it.
            if (
                event.key === 'F2' &&
                !document.querySelector('[role=dialog], [role=alertdialog]')
            ) {
                event.preventDefault();
                window.location.assign('/pos');
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button asChild className="min-h-11 px-3 lg:px-4">
                    <a
                        href="/pos"
                        aria-label={t('Open POS')}
                        aria-keyshortcuts="F2"
                    >
                        <Store aria-hidden="true" />
                        <span className="hidden sm:inline md:hidden lg:inline">
                            {t('POS')}
                        </span>
                    </a>
                </Button>
            </TooltipTrigger>
            <TooltipContent>{t('Open POS (F2)')}</TooltipContent>
        </Tooltip>
    );
}
