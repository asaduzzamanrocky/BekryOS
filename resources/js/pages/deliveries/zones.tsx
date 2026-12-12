import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import type { DeliveryTimeSlotRecord, DeliveryZoneRecord } from '@/types/stock';

export default function Zones({
    zones,
    slots,
}: {
    zones: DeliveryZoneRecord[];
    slots: DeliveryTimeSlotRecord[];
}) {
    const [zoneOpen, setZoneOpen] = useState(false);
    const [slotOpen, setSlotOpen] = useState(false);
    const [name, setName] = useState('');
    const [charge, setCharge] = useState('');
    const [slotName, setSlotName] = useState('');
    const [start, setStart] = useState('09:00');
    const [end, setEnd] = useState('12:00');
    return (
        <>
            <Head title={t('Zones & time slots')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader title={t('Zones & time slots')} />
                <section>
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="font-semibold">{t('Zones')}</h2>
                        <Button onClick={() => setZoneOpen(true)}>
                            {t('Add zone')}
                        </Button>
                    </div>
                    <div className="grid gap-3 md:grid-cols-2">
                        {zones.map((z) => (
                            <Card key={z.id} className="rounded-2xl">
                                <CardContent className="p-4">
                                    <p className="font-semibold">{z.name}</p>
                                    <p>{z.charge}</p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </section>
                <section>
                    <div className="mb-3 flex items-center justify-between">
                        <h2 className="font-semibold">{t('Time slots')}</h2>
                        <Button onClick={() => setSlotOpen(true)}>
                            {t('Add time slot')}
                        </Button>
                    </div>
                    <div className="grid gap-3 md:grid-cols-2">
                        {slots.map((s) => (
                            <Card key={s.id} className="rounded-2xl">
                                <CardContent className="p-4">
                                    <p className="font-semibold">{s.name}</p>
                                    <p>
                                        {s.starts_at}–{s.ends_at}
                                    </p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </section>
            </main>
            <Dialog open={zoneOpen} onOpenChange={setZoneOpen}>
                <DialogContent className="rounded-2xl">
                    <DialogTitle>{t('Add zone')}</DialogTitle>
                    <div className="grid gap-3">
                        <Input
                            value={name}
                            onChange={(e) => setName(e.target.value)}
                            placeholder={t('Zone name')}
                        />
                        <Input
                            type="number"
                            value={charge}
                            onChange={(e) => setCharge(e.target.value)}
                            placeholder={t('Charge')}
                        />
                        <Button
                            onClick={() =>
                                router.post('/delivery-zones', { name, charge })
                            }
                        >
                            {t('Save')}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
            <Dialog open={slotOpen} onOpenChange={setSlotOpen}>
                <DialogContent className="rounded-2xl">
                    <DialogTitle>{t('Add time slot')}</DialogTitle>
                    <div className="grid gap-3">
                        <Input
                            value={slotName}
                            onChange={(e) => setSlotName(e.target.value)}
                            placeholder={t('Name')}
                        />
                        <Input
                            type="time"
                            value={start}
                            onChange={(e) => setStart(e.target.value)}
                        />
                        <Input
                            type="time"
                            value={end}
                            onChange={(e) => setEnd(e.target.value)}
                        />
                        <Button
                            onClick={() =>
                                router.post('/delivery-time-slots', {
                                    name: slotName,
                                    starts_at: start,
                                    ends_at: end,
                                })
                            }
                        >
                            {t('Save')}
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}
