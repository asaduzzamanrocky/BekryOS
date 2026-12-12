import { Head } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { t } from '@/lib/i18n';
import { DeliveryCard } from '@/pages/deliveries/delivery-card';
import type {
    DeliveryOrderSummary,
    DeliveryRiderSummary,
    DeliverySettlementAccount,
} from '@/types/delivery';

type Props = {
    orders: DeliveryOrderSummary[];
    riders: DeliveryRiderSummary[];
    settlementAccounts: DeliverySettlementAccount[];
    currencyCode: string;
};

export default function DeliveriesIndex({
    orders,
    riders,
    settlementAccounts,
    currencyCode,
}: Props) {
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
                {orders.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                        {t('No deliveries yet.')}
                    </p>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {orders.map((order) => (
                            <DeliveryCard
                                key={order.id}
                                order={order}
                                riders={riders}
                                settlementAccounts={settlementAccounts}
                                currencyCode={currencyCode}
                            />
                        ))}
                    </div>
                )}
            </main>
        </>
    );
}
