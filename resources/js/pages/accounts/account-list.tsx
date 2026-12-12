import { router, useForm } from '@inertiajs/react';
import { Plus, Search, WalletCards } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { toast } from 'sonner';
import { EmptyState } from '@/components/empty-state';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import type { AccountRecord, PaginationData } from '@/types/accounting';
import { t } from '@/lib/i18n';

type Props = {
    accounts: PaginationData<AccountRecord>;
    filters: { search?: string; type?: string };
};

export default function AccountListPage({ accounts, filters }: Props) {
    const dialog = useRecordDialog<AccountRecord>();
    const [search, setSearch] = useState(filters.search ?? '');
    const [type, setType] = useState(filters.type ?? 'all');
    const [deactivating, setDeactivating] = useState<AccountRecord | null>(
        null,
    );
    const [loading, setLoading] = useState(false);

    function filter(event: FormEvent) {
        event.preventDefault();
        router.get(
            '/accounts/list',
            { search, type: type === 'all' ? '' : type },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setLoading(true),
                onFinish: () => setLoading(false),
            },
        );
    }

    function deactivate() {
        if (!deactivating) return;
        router.post(
            `/accounts/list/${deactivating.id}/deactivate`,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(t('Account deactivated'));
                    setDeactivating(null);
                },
            },
        );
    }

    return (
        <main className="space-y-5 p-4 md:p-8">
            <PageHeader
                title={t('Chart of accounts')}
                description={t('Accounts and current balances')}
                action={
                    <Button onClick={() => dialog.show(null)}>
                        <Plus />
                        {t('Add account')}
                    </Button>
                }
            />
            <form
                onSubmit={filter}
                className="flex flex-col gap-3 rounded-xl border p-3 sm:flex-row"
            >
                <Input
                    aria-label={t('Search')}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    placeholder={t('Search accounts')}
                />
                <Select value={type} onValueChange={setType}>
                    <SelectTrigger className="sm:w-48">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">{t('All types')}</SelectItem>
                        {[
                            'Asset',
                            'Liability',
                            'Income',
                            'Expense',
                            'Equity',
                        ].map((value) => (
                            <SelectItem key={value} value={value}>
                                {t(value)}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Button type="submit" variant="outline">
                    <Search />
                    {t('Filter')}
                </Button>
            </form>
            {loading && (
                <p role="status" className="text-sm text-muted-foreground">
                    {t('Loading accounts...')}
                </p>
            )}
            {accounts.data.length === 0 ? (
                <EmptyState
                    icon={WalletCards}
                    title={t('No accounts found')}
                    description={t('Add an account or change your filters.')}
                    action={
                        <Button onClick={() => dialog.show(null)}>
                            {t('Add account')}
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
                                        t('Code'),
                                        t('Account'),
                                        t('Type'),
                                        t('Balance'),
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
                                {accounts.data.map((account) => (
                                    <tr key={account.id} className="border-t">
                                        <td className="px-4 py-3">
                                            {account.code}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {account.name}
                                        </td>
                                        <td className="px-4 py-3">
                                            {t(account.type)}
                                        </td>
                                        <td className="px-4 py-3">
                                            <MoneyText
                                                amountPaisa={
                                                    account.balance_paisa ?? 0
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            {account.is_active
                                                ? t('Active')
                                                : t('Inactive')}
                                            {account.is_system &&
                                                ` · ${t('System')}`}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                disabled={account.is_system}
                                                onClick={() =>
                                                    dialog.show(account)
                                                }
                                            >
                                                {t('Edit')}
                                            </Button>
                                            {account.is_active && (
                                                <Button
                                                    variant="ghost"
                                                    disabled={account.is_system}
                                                    onClick={() =>
                                                        setDeactivating(account)
                                                    }
                                                >
                                                    {t('Deactivate')}
                                                </Button>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="space-y-3 md:hidden">
                        {accounts.data.map((account) => (
                            <article
                                key={account.id}
                                className="space-y-3 rounded-xl border p-4"
                            >
                                <div className="flex justify-between gap-2">
                                    <div>
                                        <p className="font-semibold">
                                            {account.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {account.code} · {t(account.type)}
                                        </p>
                                    </div>
                                    <MoneyText
                                        amountPaisa={account.balance_paisa ?? 0}
                                    />
                                </div>
                                <div className="flex justify-between text-sm">
                                    <span>
                                        {account.is_active
                                            ? t('Active')
                                            : t('Inactive')}
                                        {account.is_system &&
                                            ` · ${t('System')}`}
                                    </span>
                                    <div>
                                        {!account.is_system && (
                                            <>
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        dialog.show(account)
                                                    }
                                                >
                                                    {t('Edit')}
                                                </Button>
                                                {account.is_active && (
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setDeactivating(
                                                                account,
                                                            )
                                                        }
                                                    >
                                                        {t('Deactivate')}
                                                    </Button>
                                                )}
                                            </>
                                        )}
                                    </div>
                                </div>
                            </article>
                        ))}
                    </div>
                    <Pagination
                        links={accounts.links}
                        currentPage={accounts.current_page}
                        lastPage={accounts.last_page}
                    />
                </>
            )}
            <AccountModal
                key={dialog.key}
                account={dialog.record}
                open={dialog.open}
                onClose={dialog.close}
            />
            <ConfirmDialog
                open={Boolean(deactivating)}
                title={t('Deactivate account?')}
                description={t(
                    'The account will remain in the ledger but cannot be used for new entries.',
                )}
                confirmLabel={t('Deactivate')}
                onConfirm={deactivate}
                onClose={() => setDeactivating(null)}
            />
        </main>
    );
}

function AccountModal({
    account,
    open,
    onClose,
}: {
    account: AccountRecord | null;
    open: boolean;
    onClose: () => void;
}) {
    const form = useForm({
        code: account?.code ?? '',
        name: account?.name ?? '',
        type: account?.type ?? 'Asset',
        subtype: account?.subtype ?? '',
    });
    function submit() {
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    t(account ? 'Account updated' : 'Account created'),
                );
                onClose();
            },
        };
        if (account) form.put(`/accounts/list/${account.id}`, options);
        else form.post('/accounts/list', options);
    }
    return (
        <FormModal
            open={open}
            title={account ? t('Edit account') : t('Add account')}
            description={t('Account details')}
            submitLabel={account ? t('Save changes') : t('Add account')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <FormField
                id="account-code"
                label={t('Code')}
                error={form.errors.code}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.code}
                        disabled={Boolean(account)}
                        onChange={(event) =>
                            form.setData('code', event.target.value)
                        }
                    />
                )}
            </FormField>
            <FormField
                id="account-name"
                label={t('Name')}
                error={form.errors.name}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                )}
            </FormField>
            <FormField
                id="account-type"
                label={t('Type')}
                error={form.errors.type}
            >
                {(field) => (
                    <Select
                        value={form.data.type}
                        onValueChange={(value) =>
                            form.setData('type', value as typeof form.data.type)
                        }
                    >
                        <SelectTrigger id={field.id}>
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {[
                                'Asset',
                                'Liability',
                                'Income',
                                'Expense',
                                'Equity',
                            ].map((value) => (
                                <SelectItem key={value} value={value}>
                                    {t(value)}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </FormField>
            <FormField
                id="account-subtype"
                label={t('Subtype')}
                error={form.errors.subtype}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.subtype}
                        onChange={(event) =>
                            form.setData('subtype', event.target.value)
                        }
                    />
                )}
            </FormField>
        </FormModal>
    );
}
