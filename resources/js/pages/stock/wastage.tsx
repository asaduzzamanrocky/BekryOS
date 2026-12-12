import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/native-select';
import { t } from '@/lib/i18n';
import type { StockBatchSummary, StockMovementSummary } from '@/types/stock';

export default function Wastage({
    batches,
    movements,
}: {
    batches: StockBatchSummary[];
    movements: StockMovementSummary[];
}) {
    const [open, setOpen] = useState(false);
    const [batchId, setBatchId] = useState(batches[0]?.id?.toString() ?? '');
    const [quantity, setQuantity] = useState('');
    const [reason, setReason] = useState('expired');
    function submit() {
        router.post('/stock/wastage', {
            batch_id: Number(batchId),
            quantity: Number(quantity),
            reason,
        });
    }
    return (
        <>
            <Head title={t('Wastage')} />
            <main className="space-y-5 p-4 md:p-8">
                <div className="flex items-center justify-between">
                    <PageHeader title={t('Wastage')} />
                    <Button onClick={() => setOpen(true)}>
                        {t('Record wastage')}
                    </Button>
                </div>
                <Card className="rounded-2xl">
                    <CardContent className="divide-y p-0 md:p-4">
                        {movements.map((m) => (
                            <div
                                key={m.id}
                                className="grid gap-1 px-4 py-3 text-sm md:grid-cols-4"
                            >
                                <span>{m.batch?.product?.name}</span>
                                <span>{m.reason}</span>
                                <span>{m.quantity}</span>
                                <span>{m.created_at}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </main>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="rounded-2xl">
                    <DialogTitle>{t('Record wastage')}</DialogTitle>
                    <div className="grid gap-3">
                        <NativeSelect
                            value={batchId}
                            onChange={(e) => setBatchId(e.target.value)}
                        >
                            {batches.map((b) => (
                                <option key={b.id} value={b.id}>
                                    {b.product?.name} · {b.batch_no}
                                </option>
                            ))}
                        </NativeSelect>
                        <Input
                            type="number"
                            min="0.001"
                            step="0.001"
                            value={quantity}
                            onChange={(e) => setQuantity(e.target.value)}
                        />
                        <NativeSelect
                            value={reason}
                            onChange={(e) => setReason(e.target.value)}
                        >
                            <option value="expired">Expired</option>
                            <option value="damaged">Damaged</option>
                            <option value="other">Other</option>
                        </NativeSelect>
                        <Button onClick={submit}>{t('Record wastage')}</Button>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
