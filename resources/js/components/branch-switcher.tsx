import { router, usePage } from '@inertiajs/react';
import { Store } from 'lucide-react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { t } from '@/lib/i18n';

const ALL_BRANCHES = 'all';

/** Shows the active branch to everyone; only owners can change it. */
export function BranchSwitcher() {
    const { activeBranch, allBranches, branches, canSwitchBranch } =
        usePage().props;

    if (!activeBranch && !allBranches) {
        return null;
    }

    if (!canSwitchBranch) {
        return (
            <p className="flex min-w-0 items-center gap-2 rounded-md bg-muted px-3 py-2 text-sm font-medium">
                <Store
                    aria-hidden="true"
                    className="size-4 shrink-0 text-primary"
                />
                <span className="sr-only">{t('Active branch:')}</span>
                <span className="truncate">{activeBranch?.name}</span>
            </p>
        );
    }

    return (
        <Select
            value={activeBranch ? String(activeBranch.id) : ALL_BRANCHES}
            onValueChange={(value) => {
                router.put(
                    '/active-branch',
                    {
                        branch_id:
                            value === ALL_BRANCHES ? null : Number(value),
                    },
                    { preserveScroll: true },
                );
            }}
        >
            <SelectTrigger
                aria-label={t('Active branch')}
                className="w-full max-w-56 min-w-0 bg-card font-medium [&>span]:mr-auto [&>span]:truncate"
            >
                <Store aria-hidden="true" className="text-primary" />
                <SelectValue />
            </SelectTrigger>
            <SelectContent align="end">
                <SelectItem value={ALL_BRANCHES}>
                    {t('All branches')}
                </SelectItem>
                {branches.map((branch) => (
                    <SelectItem key={branch.id} value={String(branch.id)}>
                        {branch.name}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}
