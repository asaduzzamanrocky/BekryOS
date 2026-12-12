import { router } from '@inertiajs/react';
import { ChartNoAxesColumn, Printer, TableProperties } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';

type Category = { category: string; amount_paisa: number };
type Product = { name: string; quantity: number; amount_paisa: number };
type Payment = { method: string; amount_paisa: number };
type DailySummary = {
    date: string;
    sales_paisa: number;
    expenses_paisa: number;
    net_paisa: number;
};
type Props = {
    from: string;
    to: string;
    income_paisa: number;
    expense_paisa: number;
    net_paisa: number;
    transactions: Category[];
    payment_methods: Payment[];
    sales_by_product: Product[];
    daily_summary: DailySummary[];
};

export default function ReportsPage(props: Props) {
    const [from, setFrom] = useState(props.from);
    const [to, setTo] = useState(props.to);
    function filter(event: FormEvent) {
        event.preventDefault();
        router.get(
            '/accounts/reports',
            { from, to },
            { preserveState: true, preserveScroll: true },
        );
    }
    const exportUrl = `/accounts/reports/export?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`;
    return (
        <main className="space-y-5 p-4 md:p-8">
            <PageHeader
                title={t('Financial reports')}
                description={t(
                    'Profit and loss, daily summary, payment mix, and product sales',
                )}
                action={
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            onClick={() => window.print()}
                        >
                            <Printer />
                            {t('Print')}
                        </Button>
                        <Button asChild>
                            <a href={exportUrl}>{t('Export CSV')}</a>
                        </Button>
                    </div>
                }
            />
            <form
                onSubmit={filter}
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
                    {t('Apply')}
                </Button>
            </form>
            <section className="grid gap-3 sm:grid-cols-3">
                {[
                    { label: t('Income'), amount: props.income_paisa },
                    { label: t('Expenses'), amount: props.expense_paisa },
                    { label: t('Net income'), amount: props.net_paisa },
                ].map((item) => (
                    <Card key={item.label}>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-sm">
                                {item.label}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xl font-semibold">
                            <MoneyText amountPaisa={item.amount} />
                        </CardContent>
                    </Card>
                ))}
            </section>
            <Card>
                <CardHeader>
                    <CardTitle>{t('Daily summary')}</CardTitle>
                </CardHeader>
                <CardContent>
                    {props.daily_summary.length ? (
                        <div className="space-y-2">
                            {props.daily_summary.map((day) => (
                                <div
                                    key={day.date}
                                    className="grid grid-cols-2 gap-2 rounded-lg border p-3 text-sm sm:grid-cols-4"
                                >
                                    <span className="font-medium">
                                        {day.date}
                                    </span>
                                    <span>
                                        {t('Sales')}:{' '}
                                        <MoneyText
                                            amountPaisa={day.sales_paisa}
                                        />
                                    </span>
                                    <span>
                                        {t('Expenses')}:{' '}
                                        <MoneyText
                                            amountPaisa={day.expenses_paisa}
                                        />
                                    </span>
                                    <span>
                                        {t('Net')}:{' '}
                                        <MoneyText
                                            amountPaisa={day.net_paisa}
                                        />
                                    </span>
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {t('No daily activity for this period.')}
                        </p>
                    )}
                </CardContent>
            </Card>
            <section className="grid gap-4 xl:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>{t('Expense by category')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {props.transactions.length ? (
                            props.transactions.map((row) => (
                                <div key={row.category} className="space-y-1">
                                    <div className="flex justify-between text-sm">
                                        <span>{row.category}</span>
                                        <MoneyText
                                            amountPaisa={row.amount_paisa}
                                        />
                                    </div>
                                    <div className="h-2 rounded bg-muted">
                                        <div
                                            className="h-full rounded bg-primary"
                                            style={{
                                                width: `${Math.min(100, (row.amount_paisa / Math.max(1, props.expense_paisa)) * 100)}%`,
                                            }}
                                        />
                                    </div>
                                </div>
                            ))
                        ) : (
                            <EmptyState
                                icon={ChartNoAxesColumn}
                                title={t('No expense data')}
                                description={t(
                                    'No expense transactions for this period.',
                                )}
                            />
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>{t('Payment method breakdown')}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2">
                        {props.payment_methods.length ? (
                            props.payment_methods.map((row) => (
                                <div
                                    key={row.method}
                                    className="flex justify-between border-b py-2 text-sm"
                                >
                                    <span>{t(row.method)}</span>
                                    <MoneyText amountPaisa={row.amount_paisa} />
                                </div>
                            ))
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                {t('No payment data for this period.')}
                            </p>
                        )}
                    </CardContent>
                </Card>
            </section>
            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <TableProperties />
                        {t('Sales by product')}
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {props.sales_by_product.length ? (
                        <div className="divide-y">
                            {props.sales_by_product.map((row) => (
                                <div
                                    key={row.name}
                                    className="flex justify-between gap-4 py-2 text-sm"
                                >
                                    <span>
                                        {row.name} · {row.quantity}
                                    </span>
                                    <MoneyText amountPaisa={row.amount_paisa} />
                                </div>
                            ))}
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {t('No product sales for this period.')}
                        </p>
                    )}
                </CardContent>
            </Card>
        </main>
    );
}
