import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MoneyText } from '@/components/money-text';
import { t } from '@/lib/i18n';
import type { PosCatalog } from '@/pos/types';

export type DeliveryDraft = {
    customerName: string;
    customerPhone: string;
    address: string;
    zoneId: number | null;
    scheduledDate: string;
    timeSlot: string;
    note: string;
    paymentMode: 'paid' | 'cod';
};

type Props = {
    open: boolean;
    value: DeliveryDraft;
    catalog: PosCatalog;
    errors: Record<string, string>;
    onChange: (value: DeliveryDraft) => void;
    onSave: () => void;
    onOpenChange: (open: boolean) => void;
};

export function DeliveryDetailsDialog({
    open,
    value,
    catalog,
    errors,
    onChange,
    onSave,
    onOpenChange,
}: Props) {
    const zone = catalog.delivery_zones.find(
        (item) => item.id === value.zoneId,
    );
    const timeSlotValue = (slot: PosCatalog['delivery_time_slots'][number]) =>
        `${slot.name} (${slot.starts_at.slice(0, 5)}-${slot.ends_at.slice(0, 5)})`;
    const detailsValid =
        value.customerName.trim() !== '' &&
        value.customerPhone.trim() !== '' &&
        value.address.trim() !== '' &&
        zone !== undefined &&
        value.scheduledDate !== '' &&
        value.timeSlot !== '';

    function update<K extends keyof DeliveryDraft>(
        key: K,
        nextValue: DeliveryDraft[K],
    ) {
        onChange({ ...value, [key]: nextValue });
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] max-w-lg overflow-y-auto rounded-2xl">
                <DialogTitle>{t('Delivery details')}</DialogTitle>
                <DialogDescription>
                    {t('Enter the customer and delivery information.')}
                </DialogDescription>
                <div className="space-y-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="delivery-customer-name">
                                {t('Customer name')}
                            </Label>
                            <Input
                                id="delivery-customer-name"
                                value={value.customerName}
                                onChange={(event) =>
                                    update('customerName', event.target.value)
                                }
                                autoComplete="name"
                            />
                            <InputError message={errors.customer_name} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="delivery-customer-phone">
                                {t('Phone number')}
                            </Label>
                            <Input
                                id="delivery-customer-phone"
                                type="tel"
                                inputMode="tel"
                                placeholder="01XXXXXXXXX"
                                value={value.customerPhone}
                                onChange={(event) =>
                                    update('customerPhone', event.target.value)
                                }
                                autoComplete="tel"
                            />
                            <InputError message={errors.customer_phone} />
                        </div>
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor="delivery-address">{t('Address')}</Label>
                        <Input
                            id="delivery-address"
                            value={value.address}
                            onChange={(event) =>
                                update('address', event.target.value)
                            }
                            autoComplete="street-address"
                        />
                        <InputError message={errors.delivery_address} />
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-2">
                            <Label htmlFor="delivery-zone">
                                {t('Delivery zone')}
                            </Label>
                            <select
                                id="delivery-zone"
                                value={value.zoneId ?? ''}
                                onChange={(event) =>
                                    update(
                                        'zoneId',
                                        event.target.value
                                            ? Number(event.target.value)
                                            : null,
                                    )
                                }
                                className="h-12 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">{t('Choose a zone')}</option>
                                {catalog.delivery_zones.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name}
                                    </option>
                                ))}
                            </select>
                            {zone && (
                                <p className="text-sm text-muted-foreground">
                                    {t('Delivery charge')}:{' '}
                                    <MoneyText
                                        amountPaisa={zone.charge_paisa}
                                        currencyCode={
                                            catalog.tenant.currency_code
                                        }
                                    />
                                </p>
                            )}
                            <InputError message={errors.delivery_zone_id} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="delivery-date">
                                {t('Delivery date')}
                            </Label>
                            <Input
                                id="delivery-date"
                                type="date"
                                value={value.scheduledDate}
                                onChange={(event) =>
                                    update('scheduledDate', event.target.value)
                                }
                            />
                            <InputError
                                message={errors.delivery_scheduled_at}
                            />
                        </div>
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor="delivery-time-slot">
                            {t('Time slot')}
                        </Label>
                        <select
                            id="delivery-time-slot"
                            value={value.timeSlot}
                            onChange={(event) =>
                                update('timeSlot', event.target.value)
                            }
                            className="h-12 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">{t('Choose a time slot')}</option>
                            {catalog.delivery_time_slots.map((slot) => {
                                const slotValue = timeSlotValue(slot);
                                return (
                                    <option key={slot.id} value={slotValue}>
                                        {slotValue}
                                    </option>
                                );
                            })}
                            {catalog.delivery_time_slots.length === 0 && (
                                <option value={t('Any time')}>
                                    {t('Any time')}
                                </option>
                            )}
                        </select>
                        <InputError message={errors.delivery_time_slot} />
                    </div>
                    <div className="space-y-2">
                        <Label htmlFor="delivery-note">{t('Note')}</Label>
                        <Input
                            id="delivery-note"
                            value={value.note}
                            onChange={(event) =>
                                update('note', event.target.value)
                            }
                        />
                    </div>
                    <fieldset className="space-y-2">
                        <legend className="text-sm font-medium">
                            {t('Payment')}
                        </legend>
                        <div className="grid grid-cols-2 gap-2">
                            {(['paid', 'cod'] as const).map((mode) => (
                                <Button
                                    key={mode}
                                    type="button"
                                    variant={
                                        value.paymentMode === mode
                                            ? 'default'
                                            : 'outline'
                                    }
                                    className="min-h-12"
                                    onClick={() => update('paymentMode', mode)}
                                >
                                    {mode === 'paid'
                                        ? t('Paid now')
                                        : t('Cash on delivery')}
                                </Button>
                            ))}
                        </div>
                    </fieldset>
                    <Button
                        type="button"
                        className="min-h-12 w-full"
                        disabled={!detailsValid}
                        onClick={onSave}
                    >
                        {t('Save delivery details')}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
