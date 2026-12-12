import { Head, usePage } from '@inertiajs/react';
import { ChartNoAxesCombined, Package, ReceiptText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { PrintButton } from '@/components/printing/print-button';
import { StatCard } from '@/components/stat-card';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { displayDigits, t } from '@/lib/i18n';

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
    const scope = activeBranch?.name ?? t('all branches');

    return (
        <>
            <Head title={t('Dashboard')} />
            <main className="space-y-8 p-4 md:p-8">
                <PageHeader
                    title={t('Dashboard')}
                    description={t('Today’s activity for :branch.', {
                        branch: scope,
                    })}
                />

                <section
                    aria-label={t('Today’s performance')}
                    className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <StatCard
                        title={t('Today’s sales')}
                        value={
                            <MoneyText
                                amountPaisa={todaySalesPaisa}
                                currencyCode={currencyCode}
                            />
                        }
                        description={
                            salesToday === 0
                                ? t('No sales recorded today')
                                : t('Completed sales for :branch', {
                                      branch: scope,
                                  })
                        }
                        icon={ChartNoAxesCombined}
                    />
                    <StatCard
                        title={t('Sales today')}
                        value={displayDigits(salesToday)}
                        description={t('Checkout activity for :branch', {
                            branch: scope,
                        })}
                        icon={ReceiptText}
                    />
                    <StatCard
                        title={t('Top products')}
                        value={topProducts[0]?.name ?? '—'}
                        description={
                            topProducts[0]
                                ? t(':count sold today', {
                                      count: displayDigits(
                                          topProducts[0].quantity,
                                      ),
                                  })
                                : t('Product activity will appear here')
                        }
                        icon={Package}
                    />
                </section>

                <section className="grid gap-4 xl:grid-cols-5">
                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-3">
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('Sales overview')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {salesToday === 0 ? (
                                <EmptyState
                                    title={t('No sales today')}
                                    description={t(
                                        'Today’s sales totals will appear after the first checkout.',
                                    )}
                                    icon={ChartNoAxesCombined}
                                    className="min-h-64"
                                />
                            ) : (
                                <div className="flex min-h-64 flex-col items-center justify-center gap-2 rounded-2xl bg-muted/60 p-6 text-center">
                                    <p className="text-sm text-muted-foreground">
                                        {t('Sales today: :count', {
                                            count: displayDigits(salesToday),
                                        })}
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
                                        {t('View sales')}
                                    </a>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl border-border/70 shadow-sm xl:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">
                                {t('Top products')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {topProducts.length === 0 ? (
                                <EmptyState
                                    title={t('Nothing to rank yet')}
                                    description={t(
                                        'Products sold today will be ranked here.',
                                    )}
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
                                                    {displayDigits(index + 1)}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium">
                                                        {product.name}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {t(':count sold', {
                                                            count: displayDigits(
                                                                product.quantity,
                                                            ),
                                                        })}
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
                            {t('Recent sales')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {recentSales.length === 0 ? (
                            <EmptyState
                                title={t('Your first sale will show up here')}
                                description={t(
                                    'Recent receipts for :branch will be listed here.',
                                    { branch: scope },
                                )}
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
                                            <PrintButton
                                                variant="link"
                                                className="h-auto p-0 text-base text-foreground"
                                                url={`/pos/receipt/${sale.uuid}`}
                                                title={sale.invoice_no}
                                                description={sale.sold_at}
                                            >
                                                {sale.invoice_no}
                                            </PrintButton>
                                            <p className="text-sm text-muted-foreground">
                                                {sale.sold_at} ·{' '}
                                                {sale.items_count === 1
                                                    ? t('1 item')
                                                    : t(':count items', {
                                                          count: displayDigits(
                                                              sale.items_count,
                                                          ),
                                                      })}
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
