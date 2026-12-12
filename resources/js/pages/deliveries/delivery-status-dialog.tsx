import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import type { DeliveryOrderSummary } from '@/types/delivery';

type Props = {
    order: DeliveryOrderSummary;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

const statuses = [
    'pending',
    'preparing',
    'ready',
    'out_for_delivery',
    'delivered',
    'returned',
    'cancelled',
] as const;

export function DeliveryStatusDialog({ order, open, onOpenChange }: Props) {
    const form = useForm({ status: order.status, note: '' });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md rounded-2xl">
                <DialogTitle>{t('Change delivery status')}</DialogTitle>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.patch(`/deliveries/${order.id}/status`, {
                            onSuccess: () => {
                                onOpenChange(false);
                                toast.success(t('Delivery status updated.'));
                            },
                        });
                    }}
                >
                    <div className="space-y-2">
                        <Label htmlFor={`status-${order.id}`}>
                            {t('Status')}
                        </Label>
                        <select
                            id={`status-${order.id}`}
                            value={form.data.status}
                            onChange={(event) =>
                                form.setData('status', event.target.value)
                            }
                            className="h-12 w-full rounded-md border border-input bg-background px-3"
                        >
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {t(status)}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.status} />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor={`status-note-${order.id}`}>
                            {t('Note')}
                        </Label>
                        <Input
                            id={`status-note-${order.id}`}
                            value={form.data.note}
                            onChange={(event) =>
                                form.setData('note', event.target.value)
                            }
                        />
                        <InputError message={form.errors.note} />
                    </div>
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="min-h-12 w-full"
                    >
                        {t('Save status')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
