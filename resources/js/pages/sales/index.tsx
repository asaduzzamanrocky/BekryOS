import { Head } from '@inertiajs/react';
import { ReceiptText } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { PrintButton } from '@/components/printing/print-button';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { displayDigits, t } from '@/lib/i18n';

type SaleRow = {
    uuid: string;
    invoice_no: string;
    sold_at: string;
    branch: string;
    items_count: number;
    total_paisa: number;
    status: 'completed';
};

type Props = {
    /** Null while viewing all branches. */
    branchName: string | null;
    currencyCode: string;
    sales: {
        data: SaleRow[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
};

export default function SalesIndex({ branchName, currencyCode, sales }: Props) {
    return (
        <>
            <Head title={t('Sales')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Sales')}
                    description={
                        branchName
                            ? t('Completed sales for :branch.', {
                                  branch: branchName,
                              })
                            : t('Completed sales for all branches.')
                    }
                    action={
                        branchName && (
                            <Button asChild className="min-h-12">
                                <a href="/pos">{t('Open POS')}</a>
                            </Button>
                        )
                    }
                />

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {sales.data.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title={t('No sales yet')}
                                    description={t(
                                        'Completed checkout receipts will appear here.',
                                    )}
                                    icon={ReceiptText}
                                    animated
                                    action={
                                        branchName && (
                                            <Button
                                                asChild
                                                className="min-h-12"
                                            >
                                                <a href="/pos">
                                                    {t('Start a sale')}
                                                </a>
                                            </Button>
                                        )
                                    }
                                />
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b bg-muted/50 text-muted-foreground">
                                        <tr>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Invoice')}
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Date')}
                                            </th>
                                            {!branchName && (
                                                <th className="px-5 py-3 font-medium">
                                                    {t('Shop')}
                                                </th>
                                            )}
                                            <th className="px-5 py-3 font-medium">
                                                {t('Items')}
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Total')}
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Status')}
                                            </th>
                                            <th className="px-5 py-3 text-right font-medium">
                                                {t('Receipt')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {sales.data.map((sale) => (
                                            <tr
                                                key={sale.uuid}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-5 py-4 font-medium">
                                                    {sale.invoice_no}
                                                </td>
                                                <td className="px-5 py-4 text-muted-foreground">
                                                    {sale.sold_at}
                                                </td>
                                                {!branchName && (
                                                    <td className="px-5 py-4">
                                                        {sale.branch}
                                                    </td>
                                                )}
                                                <td className="px-5 py-4">
                                                    {displayDigits(
                                                        sale.items_count,
                                                    )}
                                                </td>
                                                <td className="px-5 py-4 font-medium">
                                                    <MoneyText
                                                        amountPaisa={
                                                            sale.total_paisa
                                                        }
                                                        currencyCode={
                                                            currencyCode
                                                        }
                                                    />
                                                </td>
                                                <td className="px-5 py-4">
                                                    <StatusBadge
                                                        status={sale.status}
                                                    />
                                                </td>
                                                <td className="px-5 py-4 text-right">
                                                    <PrintButton
                                                        variant="outline"
                                                        size="sm"
                                                        url={`/pos/receipt/${sale.uuid}`}
                                                        title={sale.invoice_no}
                                                        description={
                                                            sale.sold_at
                                                        }
                                                    >
                                                        {t('View receipt')}
                                                    </PrintButton>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {sales.data.length > 0 && (
                            <Pagination
                                links={sales.links}
                                currentPage={sales.current_page}
                                lastPage={sales.last_page}
                            />
                        )}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}

SalesIndex.layout = {
    breadcrumbs: [{ title: 'Sales', href: '/sales' }],
};
