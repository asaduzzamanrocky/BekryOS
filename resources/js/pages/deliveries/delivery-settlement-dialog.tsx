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
import { Label } from '@/components/ui/label';
import { t } from '@/lib/i18n';
import type {
    DeliveryOrderSummary,
    DeliverySettlementAccount,
} from '@/types/delivery';

type Props = {
    order: DeliveryOrderSummary;
    accounts: DeliverySettlementAccount[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function DeliverySettlementDialog({
    order,
    accounts,
    open,
    onOpenChange,
}: Props) {
    const form = useForm({
        account_id: accounts[0]?.id.toString() ?? '',
    });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md rounded-2xl">
                <DialogTitle>{t('Settle COD')}</DialogTitle>
                <DialogDescription>
                    {t(
                        'Choose where the collected COD amount will be deposited.',
                    )}
                </DialogDescription>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.post(`/deliveries/${order.id}/settle-cod`, {
                            onSuccess: () => {
                                onOpenChange(false);
                                toast.success(t('COD settled.'));
                            },
                        });
                    }}
                >
                    <div className="space-y-2">
                        <Label htmlFor={`settlement-account-${order.id}`}>
                            {t('Deposit account')}
                        </Label>
                        <select
                            id={`settlement-account-${order.id}`}
                            value={form.data.account_id}
                            onChange={(event) =>
                                form.setData('account_id', event.target.value)
                            }
                            className="h-12 w-full rounded-md border border-input bg-background px-3"
                        >
                            <option value="">{t('Choose an account')}</option>
                            {accounts.map((account) => (
                                <option key={account.id} value={account.id}>
                                    {account.code} · {account.name}
                                </option>
                            ))}
                        </select>
                        <InputError message={form.errors.account_id} />
                    </div>
                    <Button
                        type="submit"
                        disabled={form.processing || accounts.length === 0}
                        className="min-h-12 w-full"
                    >
                        {t('Confirm COD settlement')}
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}
