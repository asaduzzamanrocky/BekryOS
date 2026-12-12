import { BranchSwitcher } from '@/components/branch-switcher';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-sidebar-border/50 px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-2 size-11" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <BranchSwitcher />
        </header>
    );
}
