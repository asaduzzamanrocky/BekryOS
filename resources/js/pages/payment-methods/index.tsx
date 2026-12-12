import { Head, router } from '@inertiajs/react';
import { GripVertical, Plus, Search } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { t } from '@/lib/i18n';
import type { PaymentMethodPageProps } from '@/types/payment-methods';
import { PaymentMethodModal } from '@/components/payment-methods/payment-method-modal';

export default function PaymentMethodsIndex({
    methods,
    branches,
    accounts,
    selectedBranchId,
    filters,
}: PaymentMethodPageProps) {
    const [editing, setEditing] = useState<
        PaymentMethodPageProps['methods']['data'][number] | null
    >(null);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');
    const [loading, setLoading] = useState(false);
    const [draggedId, setDraggedId] = useState<number | null>(null);

    function open(method?: PaymentMethodPageProps['methods']['data'][number]) {
        setEditing(method ?? null);
        setDialogOpen(true);
    }

    function filter(event: FormEvent) {
        event.preventDefault();
        router.get(
            '/payment-methods',
            { branch: selectedBranchId, search },
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }

    function reorder(targetId: number) {
        if (draggedId === null || draggedId === targetId) return;
        const ordered = [...methods.data];
        const from = ordered.findIndex((method) => method.id === draggedId);
        const to = ordered.findIndex((method) => method.id === targetId);
        if (from < 0 || to < 0) return;
        const [item] = ordered.splice(from, 1);
        ordered.splice(to, 0, item);
        router.post(
            '/payment-methods/reorder',
            {
                ids: ordered.map((method) => method.id),
                start_index: (methods.current_page - 1) * 25,
            },
            {
                preserveScroll: true,
                onSuccess: () => toast.success(t('Payment methods reordered')),
            },
        );
        setDraggedId(null);
    }

    return (
        <>
            <Head title={t('Payment methods')} />
            <main className="space-y-5 p-4 md:p-8">
                <PageHeader
                    title={t('Payment methods')}
                    description={t(
                        'Branch payment methods and linked accounts',
                    )}
                    action={
                        <Button onClick={() => open()}>
                            <Plus />
                            {t('Add payment method')}
                        </Button>
                    }
                />
                <div className="grid gap-3 sm:grid-cols-[1fr_2fr]">
                    <Select
                        value={String(selectedBranchId)}
                        onValueChange={(value) =>
                            router.get(
                                '/payment-methods',
                                { branch: value, search },
                                { preserveState: true },
                            )
                        }
                    >
                        <SelectTrigger aria-label={t('Branch')}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {branches.map((branch) => (
                                <SelectItem
                                    key={branch.id}
                                    value={String(branch.id)}
                                >
                                    {branch.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                    <form onSubmit={filter} className="flex gap-2">
                        <Input
                            aria-label={t('Search')}
                            placeholder={t('Search payment methods')}
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                        />
                        <Button type="submit" variant="outline">
                            <Search />
                            {t('Filter')}
                        </Button>
                    </form>
                </div>
                {loading && (
                    <p role="status" className="text-sm text-muted-foreground">
                        {t('Loading payment methods...')}
                    </p>
                )}
                {!methods.data.length ? (
                    <EmptyState
                        icon={Plus}
                        title={t('No payment methods')}
                        description={t('Add a payment method for this branch.')}
                        action={
                            <Button onClick={() => open()}>
                                {t('Add payment method')}
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {methods.data.map((method) => {
                                const branchMethod = method.branches.find(
                                    (branch) => branch.id === selectedBranchId,
                                );
                                return (
                                    <Card
                                        key={method.id}
                                        draggable
                                        onDragStart={() =>
                                            setDraggedId(method.id)
                                        }
                                        onDragOver={(event) =>
                                            event.preventDefault()
                                        }
                                        onDrop={() => reorder(method.id)}
                                        className="rounded-2xl"
                                    >
                                        <CardHeader>
                                            <CardTitle className="flex items-start justify-between gap-3 text-base">
                                                <span className="flex items-center gap-2">
                                                    <GripVertical
                                                        className="size-4 cursor-grab text-muted-foreground"
                                                        aria-label={t(
                                                            'Drag to reorder',
                                                        )}
                                                    />
                                                    {method.name_en}
                                                </span>
                                                <span
                                                    className={
                                                        branchMethod?.pivot
                                                            .is_active
                                                            ? 'text-emerald-600'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {branchMethod?.pivot
                                                        .is_active
                                                        ? t('Active')
                                                        : t('Inactive')}
                                                </span>
                                            </CardTitle>
                                        </CardHeader>
                                        <CardContent className="space-y-2 text-sm">
                                            <p>
                                                {method.type} ·{' '}
                                                {method.requires_trx_id
                                                    ? t('TrxID required')
                                                    : t('No TrxID')}
                                            </p>
                                            <p>
                                                {t('Fee')}: {method.fee_percent}
                                                %
                                            </p>
                                            <p>
                                                {method.accounting_account_id
                                                    ? t(
                                                          'Linked account configured',
                                                      )
                                                    : t('No linked account')}
                                            </p>
                                            {method.is_system && (
                                                <p className="text-muted-foreground">
                                                    {t('System method')}
                                                </p>
                                            )}
                                            <Button
                                                variant="outline"
                                                onClick={() => open(method)}
                                            >
                                                {t('Edit')}
                                            </Button>
                                        </CardContent>
                                    </Card>
                                );
                            })}
                        </section>
                        <Pagination
                            links={methods.links}
                            currentPage={methods.current_page}
                            lastPage={methods.last_page}
                        />
                    </>
                )}
                <PaymentMethodModal
                    key={`${editing?.id ?? 'new'}-${dialogOpen}`}
                    method={editing}
                    branches={branches}
                    accounts={accounts}
                    branchId={selectedBranchId}
                    open={dialogOpen}
                    onClose={() => setDialogOpen(false)}
                />
            </main>
        </>
    );
}
