import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { MoneyText } from '@/components/money-text';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { t } from '@/lib/i18n';

type Account = {
    id: number;
    code: string;
    name: string;
    type: string;
    balance: number;
};

type Entry = {
    id: number;
    entry_no: string;
    description: string;
    posted_at: string;
    lines: { account: string; debit: number; credit: number }[];
};

export default function AccountsIndex({
    accounts,
    entries,
}: {
    accounts: Account[];
    entries: Entry[];
}) {
    return (
        <>
            <Head title={t('Accounts')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Accounts overview')}
                    description={t('Account balances and recent journals')}
                />
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {accounts.map((account) => (
                        <Card key={account.id} className="rounded-2xl">
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm">
                                    {account.code} · {account.name}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-2xl font-semibold">
                                    <MoneyText
                                        amountPaisa={Math.round(
                                            account.balance * 100,
                                        )}
                                    />
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {account.type}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </section>
                <Card className="rounded-2xl">
                    <CardHeader>
                        <CardTitle>{t('Recent journal entries')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {entries.map((entry) => (
                            <article
                                key={entry.id}
                                className="rounded-xl border p-4"
                            >
                                <div className="flex justify-between gap-3">
                                    <div>
                                        <p className="font-medium">
                                            {entry.entry_no}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {entry.description}
                                        </p>
                                    </div>
                                    <time className="text-xs text-muted-foreground">
                                        {entry.posted_at}
                                    </time>
                                </div>
                                {entry.lines.map((line, index) => (
                                    <div
                                        key={index}
                                        className="mt-2 grid grid-cols-[1fr_100px_100px] text-sm"
                                    >
                                        <span>{line.account}</span>
                                        <span>
                                            Dr{' '}
                                            <MoneyText
                                                amountPaisa={Math.round(
                                                    line.debit * 100,
                                                )}
                                            />
                                        </span>
                                        <span>
                                            Cr{' '}
                                            <MoneyText
                                                amountPaisa={Math.round(
                                                    line.credit * 100,
                                                )}
                                            />
                                        </span>
                                    </div>
                                ))}
                            </article>
                        ))}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
