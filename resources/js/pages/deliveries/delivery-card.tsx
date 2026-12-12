import { useState } from 'react';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import { parsePaisa } from '@/lib/money';
import { DeliveryAssignmentDialog } from '@/pages/deliveries/delivery-assignment-dialog';
import { DeliverySettlementDialog } from '@/pages/deliveries/delivery-settlement-dialog';
import { DeliveryStatusDialog } from '@/pages/deliveries/delivery-status-dialog';
import type {
    DeliveryOrderSummary,
    DeliveryRiderSummary,
    DeliverySettlementAccount,
} from '@/types/delivery';

type Props = {
    order: DeliveryOrderSummary;
    riders: DeliveryRiderSummary[];
    settlementAccounts: DeliverySettlementAccount[];
    currencyCode: string;
};

export function DeliveryCard({
    order,
    riders,
    settlementAccounts,
    currencyCode,
}: Props) {
    const [assignOpen, setAssignOpen] = useState(false);
    const [statusOpen, setStatusOpen] = useState(false);
    const [settleOpen, setSettleOpen] = useState(false);

    return (
        <>
            <Card className="rounded-2xl">
                <CardHeader>
                    <CardTitle className="flex items-center justify-between gap-2 text-base">
                        <span>#{order.id}</span>
                        <span className="rounded-full bg-muted px-3 py-1 text-xs">
                            {t(order.status)}
                        </span>
                    </CardTitle>
                </CardHeader>
                <CardContent className="space-y-3 text-sm">
                    <div>
                        <p className="font-medium">{order.customer_name}</p>
                        <p>{order.customer_phone}</p>
                        {order.address && (
                            <p className="text-muted-foreground">
                                {order.address}
                            </p>
                        )}
                    </div>
                    <p>
                        {t('COD')}:{' '}
                        <MoneyText
                            amountPaisa={parsePaisa(order.cod_amount) ?? 0}
                            currencyCode={currencyCode}
                        />
                        {order.cod_settled_at && (
                            <span className="ml-2 text-green-700">
                                {t('Settled')}
                            </span>
                        )}
                    </p>
                    <p>
                        {t('Rider')}:{' '}
                        {order.rider?.name ??
                            order.courier_name ??
                            t('Unassigned')}
                    </p>
                    {order.history.length > 0 && (
                        <details className="rounded-lg border p-3">
                            <summary className="cursor-pointer font-medium">
                                {t('Status history')}
                            </summary>
                            <ul className="mt-2 space-y-2">
                                {order.history.map((entry) => (
                                    <li key={entry.id}>
                                        <span className="font-medium">
                                            {t(entry.status)}
                                        </span>
                                        <span className="ml-2 text-xs text-muted-foreground">
                                            {new Date(
                                                entry.created_at,
                                            ).toLocaleString()}
                                        </span>
                                        {entry.note && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                · {entry.note}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </details>
                    )}
                    <div className="grid grid-cols-2 gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            className="min-h-11"
                            onClick={() => setAssignOpen(true)}
                        >
                            {t('Assign')}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            className="min-h-11"
                            onClick={() => setStatusOpen(true)}
                        >
                            {t('Change status')}
                        </Button>
                        {order.payment_mode === 'cod' &&
                            !order.cod_settled_at && (
                                <Button
                                    type="button"
                                    className="col-span-2 min-h-11"
                                    onClick={() => setSettleOpen(true)}
                                >
                                    {t('Settle COD')}
                                </Button>
                            )}
                    </div>
                </CardContent>
            </Card>
            <DeliveryAssignmentDialog
                order={order}
                riders={riders}
                open={assignOpen}
                onOpenChange={setAssignOpen}
            />
            <DeliveryStatusDialog
                order={order}
                open={statusOpen}
                onOpenChange={setStatusOpen}
            />
            <DeliverySettlementDialog
                order={order}
                accounts={settlementAccounts}
                open={settleOpen}
                onOpenChange={setSettleOpen}
            />
        </>
    );
}
