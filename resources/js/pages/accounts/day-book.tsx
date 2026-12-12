import { router } from '@inertiajs/react';
import { BookOpen, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { PaginationData } from '@/types/accounting';
import { t } from '@/lib/i18n';

type Line = {
    id: number;
    account: { name: string };
    debit: string;
    credit: string;
};
type Entry = {
    id: number;
    entry_no: string;
    description: string;
    posted_at: string;
    lines: Line[];
};
type Props = {
    entries: PaginationData<Entry>;
    filters: { from?: string; to?: string };
};

export default function DayBookPage({ entries, filters }: Props) {
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [loading, setLoading] = useState(false);
    function submit(event: FormEvent) {
        event.preventDefault();
        router.get(
            '/accounts/day-book',
            { from, to },
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }
    return (
        <main className="space-y-5 p-4 md:p-8">
            <PageHeader
                title={t('Day book')}
                description={t(
                    'Journal entries with their debit and credit lines',
                )}
            />
            <form
                onSubmit={submit}
                className="grid gap-3 rounded-xl border p-3 sm:grid-cols-[1fr_1fr_auto]"
            >
                <Input
                    type="date"
                    aria-label={t('From')}
                    value={from}
                    onChange={(event) => setFrom(event.target.value)}
                />
                <Input
                    type="date"
                    aria-label={t('To')}
                    value={to}
                    onChange={(event) => setTo(event.target.value)}
                />
                <Button type="submit" variant="outline">
                    <Search />
                    {t('Filter')}
                </Button>
            </form>
            {loading && (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('Loading journal entries...')}
                </p>
            )}
            {!entries.data.length ? (
                <EmptyState
                    icon={BookOpen}
                    title={t('No journal entries')}
                    description={t(
                        'Entries will appear here after financial activity is posted.',
                    )}
                />
            ) : (
                <div className="space-y-3">
                    {entries.data.map((entry) => (
                        <details
                            key={entry.id}
                            className="rounded-xl border p-4"
                        >
                            <summary className="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                                <span>
                                    <strong>{entry.entry_no}</strong> ·{' '}
                                    {entry.description}
                                </span>
                                <time className="text-sm text-muted-foreground">
                                    {entry.posted_at}
                                </time>
                            </summary>
                            <div className="mt-4 divide-y rounded-lg border">
                                {entry.lines.map((line) => (
                                    <div
                                        key={line.id}
                                        className="grid grid-cols-[1fr_auto_auto] gap-3 px-3 py-2 text-sm"
                                    >
                                        <span>{line.account.name}</span>
                                        <span>
                                            {t('Debit')}{' '}
                                            <MoneyText
                                                amountPaisa={Math.round(
                                                    Number(line.debit) * 100,
                                                )}
                                            />
                                        </span>
                                        <span>
                                            {t('Credit')}{' '}
                                            <MoneyText
                                                amountPaisa={Math.round(
                                                    Number(line.credit) * 100,
                                                )}
                                            />
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </details>
                    ))}
                    <Pagination
                        links={entries.links}
                        currentPage={entries.current_page}
                        lastPage={entries.last_page}
                    />
                </div>
            )}
        </main>
    );
}
