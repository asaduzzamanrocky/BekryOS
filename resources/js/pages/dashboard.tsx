import { Head, router, usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    AlertTriangle,
    Banknote,
    Package,
    ReceiptText,
    Truck,
} from 'lucide-react';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { PrintButton } from '@/components/printing/print-button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { displayDigits, t } from '@/lib/i18n';

type DashboardProps = {
    currencyCode: string;
    todaySalesPaisa: number;
    salesToday: number;
    yesterdaySalesPaisa: number;
    hourlySalesPaisa: number[];
    topProducts: { name: string; quantity: number; revenue_paisa: number }[];
    recentSales: {
        uuid: string;
        invoice_no: string;
        total_paisa: number;
        sold_at: string;
        items_count: number;
    }[];
    expiry: { expired: number; today: number; tomorrow: number };
    openShift: { cashier: string; opened_at: string } | null;
    deliveriesToday: { count: number; outstanding_cod_paisa: number };
};

export default function Dashboard(props: DashboardProps) {
    const { activeBranch } = usePage().props;
    const scope = activeBranch?.name ?? t('all branches');
    const yesterdayChange = props.yesterdaySalesPaisa
        ? ((props.todaySalesPaisa - props.yesterdaySalesPaisa) /
              props.yesterdaySalesPaisa) *
          100
        : null;
    const maxHourly = Math.max(1, ...props.hourlySalesPaisa);

    useEffect(() => {
        const interval = window.setInterval(() => {
            if (!document.hidden) {
                router.reload({
                    only: [
                        'todaySalesPaisa',
                        'salesToday',
                        'topProducts',
                        'recentSales',
                        'yesterdaySalesPaisa',
                        'hourlySalesPaisa',
                        'expiry',
                        'openShift',
                        'deliveriesToday',
                    ],
                });
            }
        }, 60_000);
        return () => window.clearInterval(interval);
    }, []);

    return (
        <>
            <Head title={t('Dashboard')} />
            <main className="max-h-[calc(100dvh-4rem)] overflow-hidden p-4 md:p-6">
                <PageHeader
                    title={t('Dashboard')}
                    description={t('Today’s activity for :branch.', {
                        branch: scope,
                    })}
                />
                <section
                    className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4"
                    aria-label={t('Today’s performance')}
                >
                    <Card className="rounded-2xl md:col-span-2 xl:row-span-2">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ReceiptText className="size-5" />
                                {t('Today’s sales')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <p className="text-4xl font-semibold">
                                <MoneyText
                                    amountPaisa={props.todaySalesPaisa}
                                    currencyCode={props.currencyCode}
                                />
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {displayDigits(props.salesToday)} {t('sales')}
                                {yesterdayChange !== null
                                    ? ` · ${yesterdayChange >= 0 ? '+' : ''}${displayDigits(Math.round(yesterdayChange))}%`
                                    : ''}
                            </p>
                            <div
                                className="flex h-24 items-end gap-1"
                                aria-label={t('Sales by hour')}
                            >
                                {props.hourlySalesPaisa.map((amount, hour) => (
                                    <span
                                        key={hour}
                                        title={`${hour}:00`}
                                        className="min-w-1 flex-1 rounded-t bg-primary/70"
                                        style={{
                                            height: `${Math.max(4, (amount / maxHourly) * 100)}%`,
                                        }}
                                    />
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl border-red-500/30">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-red-600">
                                <AlertTriangle className="size-5" />
                                {t('Expiry alert')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            <p className="text-3xl font-semibold">
                                {displayDigits(props.expiry.expired)}
                            </p>
                            <p className="text-sm">
                                {t('Expired')} ·{' '}
                                {displayDigits(props.expiry.today)} {t('today')}{' '}
                                · {displayDigits(props.expiry.tomorrow)}{' '}
                                {t('tomorrow')}
                            </p>
                            <a
                                href="/expiry"
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                {t('View all')}
                            </a>
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Banknote className="size-5" />
                                {t('Cash in drawer')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            {props.openShift ? (
                                <>
                                    <p className="font-medium">
                                        {props.openShift.cashier}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {props.openShift.opened_at}
                                    </p>
                                </>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    {t('No open shift')}
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Truck className="size-5" />
                                {t('Deliveries today')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-semibold">
                                {displayDigits(props.deliveriesToday.count)}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {t('Outstanding COD')}{' '}
                                <MoneyText
                                    amountPaisa={
                                        props.deliveriesToday
                                            .outstanding_cod_paisa
                                    }
                                    currencyCode={props.currencyCode}
                                />
                            </p>
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl">
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <Package className="size-5" />
                                {t('Top products')}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {props.topProducts.slice(0, 5).map((product) => (
                                <div
                                    key={product.name}
                                    className="flex items-center justify-between gap-3 text-sm"
                                >
                                    <span className="truncate">
                                        {product.name}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {displayDigits(product.quantity)}
                                    </span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card className="rounded-2xl md:col-span-2">
                        <CardHeader>
                            <CardTitle>{t('Recent sales')}</CardTitle>
                        </CardHeader>
                        <CardContent className="divide-y">
                            {props.recentSales.slice(0, 4).map((sale) => (
                                <div
                                    key={sale.uuid}
                                    className="flex items-center justify-between gap-3 py-2"
                                >
                                    <div>
                                        <PrintButton
                                            variant="link"
                                            className="h-auto p-0"
                                            url={`/pos/receipt/${sale.uuid}`}
                                            title={sale.invoice_no}
                                        >
                                            {sale.invoice_no}
                                        </PrintButton>
                                        <p className="text-xs text-muted-foreground">
                                            {sale.sold_at}
                                        </p>
                                    </div>
                                    <MoneyText
                                        amountPaisa={sale.total_paisa}
                                        currencyCode={props.currencyCode}
                                    />
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </section>
            </main>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};
