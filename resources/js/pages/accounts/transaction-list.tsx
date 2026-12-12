import { router, useForm } from '@inertiajs/react';
import { Plus, Search, Wallet } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import type {
    AccountOption,
    AccountingTransactionRecord,
    PaginationData,
} from '@/types/accounting';
import { t } from '@/lib/i18n';

type Props = {
    transactions: PaginationData<AccountingTransactionRecord>;
    accounts: AccountOption[];
    filters: { search?: string; from?: string; to?: string };
};
export type TransactionKind = 'expense' | 'income' | 'transfer';

export default function TransactionListPage({
    kind,
    transactions,
    accounts,
    filters,
}: Props & { kind: TransactionKind }) {
    const dialog = useRecordDialog<null>();
    const [reversing, setReversing] =
        useState<AccountingTransactionRecord | null>(null);
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState(filters.search ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');

    function filter(event: FormEvent) {
        event.preventDefault();
        const path =
            kind === 'income' ? '/accounts/income' : `/accounts/${kind}s`;
        router.get(
            path,
            { search, from, to },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }

    function reverse() {
        if (!reversing) return;
        router.post(
            `/accounts/transactions/${reversing.id}/reverse`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(t('Transaction reversed'));
                    setReversing(null);
                },
            },
        );
    }

    const title =
        kind === 'expense'
            ? t('Expenses')
            : kind === 'income'
              ? t('Other income')
              : t('Transfers');
    return (
        <main className="space-y-5 p-4 md:p-8">
            <PageHeader
                title={title}
                description={t('Posted accounting transactions')}
                action={
                    <Button onClick={() => dialog.show(null)}>
                        <Plus />
                        {kind === 'expense'
                            ? t('Add expense')
                            : kind === 'income'
                              ? t('Add income')
                              : t('New transfer')}
                    </Button>
                }
            />
            <form
                onSubmit={filter}
                className="grid gap-3 rounded-xl border p-3 sm:grid-cols-2 lg:grid-cols-4"
            >
                <Input
                    aria-label={t('Search')}
                    placeholder={t('Search')}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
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
                    {t('Loading transactions...')}
                </p>
            )}
            {!transactions.data.length ? (
                <EmptyState
                    icon={Wallet}
                    title={t('No transactions found')}
                    description={t('Add a transaction or adjust the filters.')}
                    action={
                        <Button onClick={() => dialog.show(null)}>
                            {t('Add transaction')}
                        </Button>
                    }
                />
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-xl border md:block">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        t('Date'),
                                        t('Description'),
                                        t('Category'),
                                        t('Account'),
                                        t('Amount'),
                                        t('Status'),
                                        '',
                                    ].map((heading) => (
                                        <th key={heading} className="px-4 py-3">
                                            {heading}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {transactions.data.map((record) => (
                                    <tr key={record.id} className="border-t">
                                        <td className="px-4 py-3">
                                            {record.occurred_on}
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.entry.description}
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.category ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.account?.name ??
                                                record.entry.lines
                                                    .map(
                                                        (line) =>
                                                            line.account.name,
                                                    )
                                                    .join(' → ')}
                                        </td>
                                        <td className="px-4 py-3">
                                            <MoneyText
                                                amountPaisa={Math.round(
                                                    Number(record.amount) * 100,
                                                )}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            {record.reversed_at
                                                ? t('Reversed')
                                                : t('Posted')}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {!record.reversed_at && (
                                                <Button
                                                    variant="ghost"
                                                    onClick={() =>
                                                        setReversing(record)
                                                    }
                                                >
                                                    {t('Reverse')}
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="space-y-3 md:hidden">
                        {transactions.data.map((record) => (
                            <article
                                key={record.id}
                                className="space-y-2 rounded-xl border p-4"
                            >
                                <div className="flex justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {record.entry.description}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {record.occurred_on} ·{' '}
                                            {record.category ??
                                                t('Uncategorised')}
                                        </p>
                                    </div>
                                    <MoneyText
                                        amountPaisa={Math.round(
                                            Number(record.amount) * 100,
                                        )}
                                    />
                                </div>
                                <p className="text-sm text-muted-foreground">
                                    {record.account?.name ??
                                        record.entry.lines
                                            .map((line) => line.account.name)
                                            .join(' → ')}
                                </p>
                                {!record.reversed_at && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setReversing(record)}
                                    >
                                        {t('Reverse')}
                                    </Button>
                                )}
                            </article>
                        ))}
                    </div>
                    <Pagination
                        links={transactions.links}
                        currentPage={transactions.current_page}
                        lastPage={transactions.last_page}
                    />
                </>
            )}
            <TransactionModal
                key={dialog.key}
                kind={kind}
                accounts={accounts}
                open={dialog.open}
                onClose={dialog.close}
            />
            <ConfirmDialog
                open={Boolean(reversing)}
                title={t('Reverse transaction?')}
                description={t(
                    'A balancing reversal will be posted. The original entry remains unchanged.',
                )}
                confirmLabel={t('Reverse')}
                onConfirm={reverse}
                onClose={() => setReversing(null)}
            />
        </main>
    );
}

function TransactionModal({
    kind,
    accounts,
    open,
    onClose,
}: {
    kind: TransactionKind;
    accounts: AccountOption[];
    open: boolean;
    onClose: () => void;
}) {
    const form = useForm({
        amount: '',
        category: '',
        account_id: '',
        from_account_id: '',
        to_account_id: '',
        description: '',
        occurred_on: new Date().toISOString().slice(0, 10),
        note: '',
        photo: null as File | null,
    });
    const [amountPaisa, setAmountPaisa] = useState('');
    function submit() {
        const amount = (Number(amountPaisa || 0) / 100).toFixed(2);
        form.transform((data) => ({ ...data, amount }));
        form.post(`/accounts/${kind}`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success(t('Transaction recorded'));
                onClose();
            },
        });
    }
    return (
        <FormModal
            open={open}
            title={
                kind === 'expense'
                    ? t('Add expense')
                    : kind === 'income'
                      ? t('Add income')
                      : t('New transfer')
            }
            description={t('This creates a balanced, immutable journal entry.')}
            submitLabel={t('Save')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <FormField
                id="transaction-amount"
                label={t('Amount (paisa)')}
                error={form.errors.amount}
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="numeric"
                        value={amountPaisa}
                        onChange={(event) =>
                            setAmountPaisa(
                                event.target.value.replace(/\D/g, ''),
                            )
                        }
                        placeholder="0"
                        required
                    />
                )}
            </FormField>
            {kind !== 'transfer' && (
                <FormField
                    id="transaction-category"
                    label={t('Category')}
                    error={form.errors.category}
                >
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.category}
                            onChange={(event) =>
                                form.setData('category', event.target.value)
                            }
                            required
                        />
                    )}
                </FormField>
            )}
            {kind !== 'transfer' && (
                <AccountSelect
                    id="account-id"
                    label={
                        kind === 'expense' ? t('Paid from') : t('Received in')
                    }
                    value={form.data.account_id}
                    accounts={accounts}
                    error={form.errors.account_id}
                    onChange={(value) => form.setData('account_id', value)}
                />
            )}
            {kind === 'transfer' && (
                <>
                    <AccountSelect
                        id="from-account"
                        label={t('From account')}
                        value={form.data.from_account_id}
                        accounts={accounts}
                        error={form.errors.from_account_id}
                        onChange={(value) =>
                            form.setData('from_account_id', value)
                        }
                    />
                    <AccountSelect
                        id="to-account"
                        label={t('To account')}
                        value={form.data.to_account_id}
                        accounts={accounts}
                        error={form.errors.to_account_id}
                        onChange={(value) =>
                            form.setData('to_account_id', value)
                        }
                    />
                </>
            )}
            <FormField
                id="transaction-description"
                label={t('Description')}
                error={form.errors.description}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.description}
                        onChange={(event) =>
                            form.setData('description', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
            <FormField
                id="transaction-date"
                label={t('Date')}
                error={form.errors.occurred_on}
            >
                {(field) => (
                    <Input
                        {...field}
                        type="date"
                        value={form.data.occurred_on}
                        onChange={(event) =>
                            form.setData('occurred_on', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
            <FormField
                id="transaction-note"
                label={t('Note')}
                error={form.errors.note}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.note}
                        onChange={(event) =>
                            form.setData('note', event.target.value)
                        }
                    />
                )}
            </FormField>
            {kind === 'expense' && (
                <div className="grid gap-2">
                    <Label htmlFor="transaction-photo">{t('Photo')}</Label>
                    <Input
                        id="transaction-photo"
                        type="file"
                        accept="image/*"
                        onChange={(event) =>
                            form.setData(
                                'photo',
                                event.target.files?.[0] ?? null,
                            )
                        }
                    />
                    <InputError message={form.errors.photo} />
                </div>
            )}
        </FormModal>
    );
}

function AccountSelect({
    id,
    label,
    value,
    accounts,
    error,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    accounts: AccountOption[];
    error?: string;
    onChange: (value: string) => void;
}) {
    return (
        <FormField id={id} label={label} error={error}>
            {(field) => (
                <Select value={value} onValueChange={onChange}>
                    <SelectTrigger
                        id={field.id}
                        aria-invalid={field['aria-invalid']}
                    >
                        <SelectValue placeholder={t('Choose account')} />
                    </SelectTrigger>
                    <SelectContent>
                        {accounts.map((account) => (
                            <SelectItem
                                key={account.id}
                                value={String(account.id)}
                            >
                                {account.code} · {account.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
        </FormField>
    );
}
