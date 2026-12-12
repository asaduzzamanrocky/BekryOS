import { LogOut, Store } from 'lucide-react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { BrandMark } from '@/components/brand-mark';
import { HeaderControls } from '@/components/header-controls';
import { Button } from '@/components/ui/button';
import { HttpError, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import { posConfig } from '@/pos/config';
import { ShortcutsHelp } from '@/pos/shortcuts-help';
import type { PosCatalog } from '@/pos/types';

/** Cashiers have no office pages to go back to, so for them leaving is signing out. */
export async function leavePos() {
    if (posConfig.canOpenOffice) {
        window.location.assign('/dashboard');

        return;
    }

    try {
        await requestJson('POST', '/logout');
        window.location.assign('/login');
    } catch (error) {
        toast.error(error instanceof HttpError ? error.message : String(error));
    }
}

export function PosHeader({
    branch,
    children,
}: {
    branch: PosCatalog['branch'];
    /** The cash register menu. */
    children?: ReactNode;
}) {
    const { bakery, canOpenOffice } = posConfig;

    return (
        <header className="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <div className="flex min-w-0 items-center gap-3">
                <BrandMark
                    logo={bakery.logo}
                    initials={bakery.initials}
                    className="size-11"
                />
                <div className="min-w-0 max-md:sr-only">
                    <p className="truncate text-sm text-muted-foreground">
                        {bakery.name}
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight">
                        {t('Point of sale')}
                    </h1>
                </div>
            </div>
            <div className="flex items-center gap-1 sm:gap-2">
                <ShortcutsHelp />
                <HeaderControls />
                <p className="flex min-h-12 items-center gap-2 rounded-xl bg-muted px-4 text-sm font-medium max-lg:hidden">
                    <Store aria-hidden="true" className="size-4 text-primary" />
                    {branch.name}
                </p>
                {children}
                {canOpenOffice ? (
                    <Button
                        variant="outline"
                        asChild
                        className="min-h-12 max-sm:px-3"
                    >
                        <a href="/dashboard">
                            <LogOut aria-hidden="true" />
                            <span className="max-sm:sr-only">
                                {t('Exit POS')}
                            </span>
                        </a>
                    </Button>
                ) : (
                    <Button
                        variant="outline"
                        className="min-h-12 max-sm:px-3"
                        onClick={() => void leavePos()}
                    >
                        <LogOut aria-hidden="true" />
                        <span className="max-sm:sr-only">{t('Log out')}</span>
                    </Button>
                )}
            </div>
            <p className="flex w-full items-center gap-2 text-sm font-medium lg:hidden">
                <Store aria-hidden="true" className="size-4 text-primary" />
                {branch.name}
            </p>
        </header>
    );
}
