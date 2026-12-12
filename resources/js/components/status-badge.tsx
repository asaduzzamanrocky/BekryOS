import { Badge } from '@/components/ui/badge';
import { t } from '@/lib/i18n';

const statusStyles = {
    active: 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    completed:
        'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    open: 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    review: 'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    pending:
        'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    cancelled:
        'border-transparent bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
    inactive: 'border-transparent bg-muted text-muted-foreground',
    queued: 'border-transparent bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    sent: 'border-transparent bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
    recorded: 'border-transparent bg-muted text-muted-foreground',
    failed: 'border-transparent bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
} as const;

const statusLabels: Record<keyof typeof statusStyles, string> = {
    active: 'Active',
    completed: 'Completed',
    open: 'Open',
    review: 'Needs approval',
    pending: 'Pending',
    cancelled: 'Cancelled',
    inactive: 'Inactive',
    queued: 'Queued',
    sent: 'Sent',
    recorded: 'Recorded',
    failed: 'Failed',
};

export type Status = keyof typeof statusStyles;

export function StatusBadge({ status }: { status: Status }) {
    return (
        <Badge variant="outline" className={statusStyles[status]}>
            {t(statusLabels[status])}
        </Badge>
    );
}
