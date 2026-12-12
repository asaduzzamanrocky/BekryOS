import { router } from '@inertiajs/react';
import { BookText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { AccountOption } from '@/types/accounting';
import { t } from '@/lib/i18n';

type LedgerLine = {
    id: number;
    entry_no: string;
    description: string;
    posted_at: string;
    debit_paisa: number;
    credit_paisa: number;
    balance_paisa: number;
};
type Props = {
    accounts: AccountOption[];
    selectedAccountId: number | null;
    ledger: LedgerLine[];
};

export default function BooksPage({
    accounts,
    selectedAccountId,
    ledger,
}: Props) {
    return (
        <main className="space-y-5 p-4 md:p-8">
            <PageHeader
                title={t('Cash and bank books')}
                description={t(
                    'Running balance by cash, bank, and mobile wallet account',
                )}
            />
            <div className="max-w-lg">
                <Select
                    value={selectedAccountId ? String(selectedAccountId) : ''}
                    onValueChange={(value) =>
                        router.get(
                            '/accounts/books',
                            { account: value },
                            { preserveState: true, preserveScroll: true },
                        )
                    }
                >
                    <SelectTrigger aria-label={t('Account')}>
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
            </div>
            {ledger.length === 0 ? (
                <EmptyState
                    icon={BookText}
                    title={t('No account activity')}
                    description={t(
                        'Posted journal lines for this account will appear here.',
                    )}
                />
            ) : (
                <>
                    <div className="hidden overflow-hidden rounded-xl border md:block">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        t('Date'),
                                        t('Entry'),
                                        t('Description'),
                                        t('Debit'),
                                        t('Credit'),
                                        t('Balance'),
                                    ].map((label) => (
                                        <th key={label} className="px-3 py-3">
                                            {label}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                {ledger.map((line) => (
                                    <tr key={line.id} className="border-t">
                                        <td className="px-3 py-3">
                                            {line.posted_at}
                                        </td>
                                        <td className="px-3 py-3">
                                            {line.entry_no}
                                        </td>
                                        <td className="px-3 py-3">
                                            {line.description}
                                        </td>
                                        <td className="px-3 py-3">
                                            <MoneyText
                                                amountPaisa={line.debit_paisa}
                                            />
                                        </td>
                                        <td className="px-3 py-3">
                                            <MoneyText
                                                amountPaisa={line.credit_paisa}
                                            />
                                        </td>
                                        <td className="px-3 py-3 font-semibold">
                                            <MoneyText
                                                amountPaisa={line.balance_paisa}
                                            />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="space-y-3 md:hidden">
                        {ledger.map((line) => (
                            <article
                                key={line.id}
                                className="rounded-xl border p-4"
                            >
                                <div className="flex justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {line.description}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {line.entry_no} · {line.posted_at}
                                        </p>
                                    </div>
                                    <MoneyText
                                        amountPaisa={line.balance_paisa}
                                    />
                                </div>
                                <p className="mt-2 text-sm">
                                    {t('Debit')}:{' '}
                                    <MoneyText amountPaisa={line.debit_paisa} />{' '}
                                    · {t('Credit')}:{' '}
                                    <MoneyText
                                        amountPaisa={line.credit_paisa}
                                    />
                                </p>
                            </article>
                        ))}
                    </div>
                    <Button variant="outline" onClick={() => window.print()}>
                        {t('Print')}
                    </Button>
                </>
            )}
        </main>
    );
}
