import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import type {
    DeliveryOrderSummary,
    DeliveryRiderSummary,
} from '@/types/delivery';

type Props = {
    order: DeliveryOrderSummary;
    riders: DeliveryRiderSummary[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function DeliveryAssignmentDialog({
    order,
    riders,
    open,
    onOpenChange,
}: Props) {
    const form = useForm({
        assignment_type: order.rider ? 'rider' : 'courier',
        rider_id: order.rider?.id.toString() ?? '',
        courier_name: order.courier_name ?? '',
        tracking_id: order.tracking_id ?? '',
    });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md rounded-2xl">
                <DialogTitle>{t('Assign delivery')}</DialogTitle>
                <DialogDescription>
                    {t('Choose a rider or enter courier details.')}
                </DialogDescription>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.patch(`/deliveries/${order.id}/assignment`, {
                            onSuccess: () => {
                                onOpenChange(false);
                                toast.success(
                                    t('Delivery assignment updated.'),
                                );
                            },
                        });
                    }}
                >
                    <div className="space-y-2">
                        <Label htmlFor={`assignment-type-${order.id}`}>
                            {t('Assignment type')}
                        </Label>
                        <select
                            id={`assignment-type-${order.id}`}
                            value={form.data.assignment_type}
                            onChange={(event) =>
                                form.setData(
                                    'assignment_type',
                                    event.target.value,
                                )
                            }
                            className="h-12 w-full rounded-md border border-input bg-background px-3"
                        >
                            <option value="rider">{t('Rider')}</option>
                            <option value="courier">{t('Courier')}</option>
                        </select>
                    </div>
                    {form.data.assignment_type === 'rider' ? (
                        <div className="space-y-2">
                            <Label htmlFor={`rider-${order.id}`}>
                                {t('Rider')}
                            </Label>
                            <select
                                id={`rider-${order.id}`}
                                value={form.data.rider_id}
                                onChange={(event) =>
                                    form.setData('rider_id', event.target.value)
                                }
                                className="h-12 w-full rounded-md border border-input bg-background px-3"
                            >
                                <option value="">{t('Choose a rider')}</option>
                                {riders.map((rider) => (
                                    <option key={rider.id} value={rider.id}>
                                        {rider.name} · {rider.phone}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.rider_id} />
                        </div>
                    ) : (
                        <>
                            <div className="space-y-2">
                                <Label htmlFor={`courier-${order.id}`}>
                                    {t('Courier name')}
                                </Label>
                                <Input
                                    id={`courier-${order.id}`}
                                    value={form.data.courier_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'courier_name',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.courier_name}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor={`tracking-${order.id}`}>
                                    {t('Tracking number')}
                                </Label>
                                <Input
                                    id={`tracking-${order.id}`}
                                    value={form.data.tracking_id}
                                    onChange={(event) =>
                                        form.setData(
                                            'tracking_id',
                                            event.target.value,
                                        )
                                    }
                                />
                            </div>
                        </>
                    )}
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="min-h-12 w-full"
                    >
                        {t('Save assignment')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
