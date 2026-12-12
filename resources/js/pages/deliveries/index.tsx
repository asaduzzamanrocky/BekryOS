import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import type {
    DeliveryOrderSummary,
    DeliveryRiderSummary,
} from '@/types/delivery';

export default function DeliveriesIndex({
    orders,
    riders,
}: {
    orders: DeliveryOrderSummary[];
    riders: DeliveryRiderSummary[];
}) {
    return (
        <>
            <Head title={t('Deliveries')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Deliveries')}
                    description={t('Delivery board and COD settlements')}
                />
                <p className="text-sm text-muted-foreground">
                    {t('Active riders')}: {riders.length}
                </p>
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {orders.map((order) => (
                        <Card key={order.id} className="rounded-2xl">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    #{order.id} · {order.status}
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1 text-sm">
                                <p className="font-medium">
                                    {order.customer_name}
                                </p>
                                <p>{order.customer_phone}</p>
                                {order.address && (
                                    <p className="text-muted-foreground">
                                        {order.address}
                                    </p>
                                )}
                                <p>
                                    {t('COD')}: {order.cod_amount}
                                </p>
                                {order.rider && (
                                    <p>
                                        {t('Rider')}: {order.rider.name}
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </div>
                {orders.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        {t('No deliveries yet.')}
                    </p>
                )}
            </main>
        </>
    );
}
