import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import type { StockBatchSummary, StockProductSummary } from '@/types/stock';

export default function DailyStock({
    products,
    today,
}: {
    products: StockProductSummary[];
    today: StockBatchSummary[];
}) {
    return (
        <>
            <Head title={t('Daily stock')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Daily stock')}
                    description={t('Add production and review today’s batches')}
                />
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {products.map((product) => (
                        <Card key={product.id} className="rounded-2xl">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    {product.name}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <p className="text-3xl font-semibold">
                                    {product.stock}{' '}
                                    <span className="text-sm font-normal">
                                        {product.unit}
                                    </span>
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {t('Produced today')}:{' '}
                                    {product.today_produced}
                                </p>
                                {product.nearest_expiry && (
                                    <p className="mt-2 text-xs">
                                        {t('Nearest expiry')}:{' '}
                                        {product.nearest_expiry}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </section>
                <Card className="rounded-2xl">
                    <CardHeader>
                        <CardTitle>{t('Today’s production')}</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {today.map((batch) => (
                            <div
                                key={batch.id}
                                className="flex justify-between border-b py-3 last:border-0"
                            >
                                <span>
                                    {batch.product?.name} · {batch.batch_no}
                                </span>
                                <span>{batch.quantity_remaining}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
