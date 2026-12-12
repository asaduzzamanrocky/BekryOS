import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import type { StockBatchSummary } from '@/types/stock';

export default function Batches({ batches }: { batches: StockBatchSummary[] }) {
    return (
        <>
            <Head title={t('Production batches')} />
            <main className="space-y-5 p-4 md:p-8">
                <div className="flex items-center justify-between gap-3">
                    <PageHeader title={t('Production batches')} />
                    <Button asChild>
                        <a href="/daily-stock">{t('Add stock')}</a>
                    </Button>
                </div>
                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    {batches.map((batch) => (
                        <Card key={batch.id} className="rounded-2xl">
                            <CardContent className="p-4">
                                <p className="font-semibold">
                                    {batch.product?.name}
                                </p>
                                <p className="text-sm">{batch.batch_no}</p>
                                <div className="mt-3 grid grid-cols-2 text-sm">
                                    <span>
                                        {t('Remaining')}:{' '}
                                        {batch.quantity_remaining}
                                    </span>
                                    <span>
                                        {t('Expires')}: {batch.expires_at}
                                    </span>
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </main>
        </>
    );
}
