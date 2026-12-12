import { router } from '@inertiajs/react';
import { History } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { FilterDate, FilterSelect } from '@/components/filters';
import { Pagination } from '@/components/pagination';
import { SettingsCard } from '@/components/settings/settings-card';
import { t } from '@/lib/i18n';

type Named = { id: number | string; name: string };
type Filters = Partial<
    Record<'user' | 'branch' | 'group' | 'from' | 'to', string | number>
>;
type Change = {
    field: string;
    /** A secret changed. The log does not know what it was. */
    secret: boolean;
    old: string | null;
    new: string | null;
};

export type AuditData = {
    filters: Filters;
    users: Named[];
    branches: Named[];
    groups: Named[];
    logs: {
        data: {
            id: number;
            time: string;
            user: string;
            action: string;
            subject: string | null;
            branch: string | null;
            changes: Change[];
        }[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
};

export function AuditTab({ data }: { data: AuditData }) {
    const { filters, logs } = data;

    function filter(name: keyof Filters, value: string) {
        const next: Record<string, string | number> = {
            tab: 'audit',
            ...filters,
            [name]: value,
        };

        if (value === '') {
            delete next[name];
        }

        router.get('/settings', next, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    return (
        <SettingsCard
            title={t('Activity log')}
            description={t(
                'Who changed what, and when. Nobody can edit or delete it.',
            )}
        >
            <div className="grid grid-cols-2 gap-3 border-b p-5 sm:flex sm:flex-wrap sm:p-6">
                <FilterSelect
                    id="audit-user"
                    label={t('Person')}
                    all={t('Everyone')}
                    value={filters.user}
                    options={data.users}
                    onChange={(value) => filter('user', value)}
                />
                <FilterSelect
                    id="audit-group"
                    label={t('Kind')}
                    all={t('Everything')}
                    value={filters.group}
                    options={data.groups}
                    onChange={(value) => filter('group', value)}
                />
                <FilterSelect
                    id="audit-branch"
                    label={t('Branch')}
                    all={t('All branches')}
                    value={filters.branch}
                    options={data.branches}
                    onChange={(value) => filter('branch', value)}
                />
                <FilterDate
                    id="audit-from"
                    label={t('From')}
                    value={filters.from}
                    onChange={(value) => filter('from', value)}
                />
                <FilterDate
                    id="audit-to"
                    label={t('To')}
                    value={filters.to}
                    onChange={(value) => filter('to', value)}
                />
            </div>
            {logs.data.length === 0 ? (
                <div className="p-5">
                    <EmptyState
                        title={t('Nothing to show')}
                        description={t(
                            'No activity matches these filters yet.',
                        )}
                        icon={History}
                    />
                </div>
            ) : (
                <ul className="divide-y">
                    {logs.data.map((log) => (
                        <li
                            key={log.id}
                            className="space-y-1 px-5 py-4 text-sm sm:px-6"
                        >
                            <p className="font-medium break-words">
                                {log.action}
                                {log.subject && (
                                    <span className="font-normal">
                                        {' '}
                                        · {log.subject}
                                    </span>
                                )}
                            </p>
                            {log.changes.length > 0 && (
                                <ul className="space-y-0.5">
                                    {log.changes.map((change) => (
                                        <ChangeRow
                                            key={change.field}
                                            change={change}
                                        />
                                    ))}
                                </ul>
                            )}
                            <p className="text-muted-foreground">
                                {[log.user, log.branch, log.time]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </p>
                        </li>
                    ))}
                </ul>
            )}
            <Pagination
                links={logs.links}
                currentPage={logs.current_page}
                lastPage={logs.last_page}
            />
        </SettingsCard>
    );
}

function ChangeRow({ change }: { change: Change }) {
    return (
        <li className="break-words">
            <span className="text-muted-foreground">{change.field}: </span>
            {change.secret ? (
                t('changed')
            ) : (
                <>
                    {change.old !== null && (
                        <>
                            <span className="sr-only">{t('from')} </span>
                            <del className="text-muted-foreground">
                                {change.old}
                            </del>
                            <span aria-hidden="true"> → </span>
                            <span className="sr-only"> {t('to')} </span>
                        </>
                    )}
                    {change.new ?? t('empty')}
                </>
            )}
        </li>
    );
}
