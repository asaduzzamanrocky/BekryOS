import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { DeliveryRiderRecord, DeliveryTodayOrder } from '@/types/delivery';

export default function Riders({
    riders,
    today,
}: {
    riders: DeliveryRiderRecord[];
    today: Record<string, DeliveryTodayOrder[]>;
}) {
    const [open, setOpen] = useState(false);
    const [name, setName] = useState('');
    const [phone, setPhone] = useState('');
    function submit() {
        router.post('/riders', { name, phone, is_active: true });
        setOpen(false);
    }
    return (
        <>
            <Head title={t('Riders')} />
            <main className="space-y-5 p-4 md:p-8">
                <div className="flex items-center justify-between">
                    <PageHeader title={t('Riders')} />
                    <Button onClick={() => setOpen(true)}>
                        {t('Add rider')}
                    </Button>
                </div>
                <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                    {riders.map((rider) => (
                        <Card key={rider.id} className="rounded-2xl">
                            <CardContent className="p-4">
                                <p className="font-semibold">{rider.name}</p>
                                <p className="text-sm">{rider.phone}</p>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {t('Today')}: {today[rider.id]?.length ?? 0}{' '}
                                    · COD:{' '}
                                    {(
                                        today[rider.id]?.reduce(
                                            (sum, o) =>
                                                sum +
                                                (o.cod_settled_at
                                                    ? 0
                                                    : Number(o.cod_amount)),
                                            0,
                                        ) ?? 0
                                    ).toFixed(2)}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </main>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="rounded-2xl">
                    <DialogTitle>{t('Add rider')}</DialogTitle>
                    <div className="grid gap-3">
                        <Input
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder={t('Name')}
                        />
                        <Input
                            value={phone}
                            onChange={(e) => setPhone(e.target.value)}
                            placeholder={t('Phone')}
                        />
                        <Button onClick={submit}>{t('Save')}</Button>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
