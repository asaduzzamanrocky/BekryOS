import { Head, usePage } from '@inertiajs/react';
import { ChartNoAxesCombined, Package, ReceiptText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';

type DashboardProps = {
    currencyCode: string;
    todaySalesPaisa: number;
    salesToday: number;
    topProducts: {
        name: string;
        quantity: number;
        revenue_paisa: number;
    }[];
    recentSales: {
        uuid: string;
        invoice_no: string;
        total_paisa: number;
        sold_at: string;
        items_count: number;
    }[];
};

export default function Dashboard({
    currencyCode,
    todaySalesPaisa,
    salesToday,
    topProducts,
    recentSales,
}: DashboardProps) {
    const { activeBranch } = usePage().props;
    const scope = activeBranch?.name ?? 'all branches';

    return (
        <>
            <Head title="Dashboard" />
            <main className="space-y-8 p-4 md:p-8">
                <PageHeader
                    title="Dashboard"
                    description={`Today's activity for ${scope}.`}
                />

                <section
                    aria-label="Today's performance"
                    className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <StatCard
                        title="Today's sales"
                        value={
                            <MoneyText
                                amountPaisa={todaySalesPaisa}
                                currencyCode={currencyCode}
                            />
                        }
                        description={
                            salesToday === 0
                                ? 'No sales recorded today'
                                : `Completed sales for ${scope}`
                        }
                        icon={ChartNoAxesCombined}
                    />
                    <StatCard
                        title="Sales today"
                        value={String(salesToday)}
                        description={`Checkout activity for ${scope}`}
                        icon={ReceiptText}
                    />
                    <StatCard
                        title="Top products"
                        value={topProducts[0]?.name ?? '—'}
                        description={
                            topProducts[0]
                                ? `${topProducts[0].quantity} sold today`
                                : 'Product activity will appear here'
                        }
                        icon={Package}
                    />
                </section>

                <section className="grid gap-4 xl:grid-cols-5">
                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Sales overview
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {salesToday === 0 ? (
                                <EmptyState
                                    title="No sales today"
                                    description="Today's sales totals will appear after the first checkout."
                                    icon={ChartNoAxesCombined}
                                    className="min-h-64"
                                />
                            ) : (
                                <div className="flex min-h-64 flex-col items-center justify-center gap-2 rounded-2xl bg-muted/60 p-6 text-center">
                                    <p className="text-sm text-muted-foreground">
                                        {salesToday} completed sale
                                        {salesToday === 1 ? '' : 's'} today
                                    </p>
                                    <p className="text-3xl font-semibold">
                                        <MoneyText
                                            amountPaisa={todaySalesPaisa}
                                            currencyCode={currencyCode}
                                        />
                                    </p>
                                    <a
                                        href="/sales"
                                        className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                                    >
                                        View sales
                                    </a>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Top products
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {topProducts.length === 0 ? (
                                <EmptyState
                                    title="Nothing to rank yet"
                                    description="Products sold today will be ranked here."
                                    icon={Package}
                                    className="min-h-64"
                                />
                            ) : (
                                <ol className="space-y-3">
                                    {topProducts.map((product, index) => (
                                        <li
                                            key={product.name}
                                            className="flex items-center justify-between gap-3 rounded-xl bg-muted/40 p-3"
                                        >
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span className="flex size-8 shrink-0 items-center justify-center rounded-full bg-muted text-sm font-semibold">
                                                    {index + 1}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium">
                                                        {product.name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {product.quantity} sold
                                                    </p>
                                                </div>
                                            </div>
                                            <MoneyText
                                                amountPaisa={
                                                    product.revenue_paisa
                                                }
                                                currencyCode={currencyCode}
                                            />
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </CardContent>
                    </Card>
                </section>

                <Card className="rounded-2xl border-border/70 shadow-sm">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Recent sales
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {recentSales.length === 0 ? (
                            <EmptyState
                                title="Your first sale will show up here"
                                description={`Recent receipts for ${scope} will be listed here.`}
                                icon={ReceiptText}
                                className="min-h-48"
                            />
                        ) : (
                            <div className="divide-y">
                                {recentSales.map((sale) => (
                                    <div
                                        key={sale.uuid}
                                        className="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"
                                    >
                                        <div>
                                            <a
                                                href={`/pos/receipt/${sale.uuid}`}
                                                className="font-medium underline-offset-4 hover:underline"
                                            >
                                                {sale.invoice_no}
                                            </a>
                                            <p className="text-sm text-muted-foreground">
                                                {sale.sold_at} ·{' '}
                                                {sale.items_count} line item
                                                {sale.items_count === 1
                                                    ? ''
                                                    : 's'}
                                            </p>
                                        </div>
                                        <MoneyText
                                            amountPaisa={sale.total_paisa}
                                            currencyCode={currencyCode}
                                        />
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
