import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import type { StockBatchSummary } from '@/types/stock';

export default function ExpiryPage({
    batches,
    now,
}: {
    batches: StockBatchSummary[];
    now: string;
}) {
    return (
        <>
            <Head title={t('Expiry tracker')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Expiry tracker')}
                    description={t('Expired and soon-to-expire batches')}
                />
                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {batches.map((batch) => {
                        const expired =
                            new Date(batch.expires_at).getTime() <=
                            new Date(now).getTime();
                        return (
                            <Card
                                key={batch.id}
                                className={
                                    expired
                                        ? 'rounded-2xl border-red-500/50'
                                        : 'rounded-2xl'
                                }
                            >
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        {batch.product?.name}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-sm">
                                    <p>{batch.batch_no}</p>
                                    <p>
                                        {t('Remaining')}:{' '}
                                        {batch.quantity_remaining}
                                    </p>
                                    <p
                                        className={
                                            expired
                                                ? 'text-red-600'
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        {t('Expires')}: {batch.expires_at}
                                    </p>
                                </CardContent>
                            </Card>
                        );
                    })}
                </section>
            </main>
        </>
    );
}
