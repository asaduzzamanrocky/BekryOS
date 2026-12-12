import { useState } from 'react';
import { toast } from 'sonner';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Input } from '@/components/ui/input';
import { requestJson } from '@/lib/http';
import { formatMoney, t, toAsciiDigits } from '@/lib/i18n';
import { parsePaisa } from '@/lib/money';
import { formErrors } from '@/pos/use-shift';
import type { ShiftState } from '@/pos/use-shift';

export type MovementType = 'cash_in' | 'cash_out';

export function CashMovementModal({
    type,
    open,
    state,
    currencyCode,
    onClose,
}: {
    type: MovementType;
    open: boolean;
    state: ShiftState;
    currencyCode: string;
    onClose: () => void;
}) {
    const [amount, setAmount] = useState('');
    const [reason, setReason] = useState('');
    const [approverId, setApproverId] = useState(state.approvers[0]?.id);
    const [pin, setPin] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    const isOut = type === 'cash_out';
    const paisa = amount.trim() === '' ? null : parsePaisa(amount);
    const limit = state.cash_out_limit_paisa;
    const needsPin = isOut && limit !== null && paisa !== null && paisa > limit;

    async function submit() {
        if (!paisa) {
            setErrors({ amount_paisa: t('Enter a valid amount.') });

            return;
        }

        setProcessing(true);
        setErrors({});

        try {
            await requestJson('POST', '/api/v1/pos/shift/movements', {
                type,
                amount_paisa: paisa,
                reason: reason.trim(),
                ...(needsPin
                    ? { approver_id: approverId, pin: toAsciiDigits(pin) }
                    : {}),
            });
            toast.success(isOut ? t('Cash out saved') : t('Cash in saved'));
            onClose();
        } catch (error) {
            setErrors(formErrors(error));
        } finally {
            setProcessing(false);
        }
    }

    return (
        <FormModal
            open={open}
            title={isOut ? t('Cash out') : t('Cash in')}
            description={
                isOut
                    ? t(
                          'Cash you take out of the drawer, for example to pay a supplier.',
                      )
                    : t(
                          'Cash you put into the drawer, for example more change.',
                      )
            }
            submitLabel={t('Save')}
            submitDisabled={needsPin && state.approvers.length === 0}
            isDirty={amount !== '' || reason !== ''}
            processing={processing}
            onSubmit={() => void submit()}
            onClose={onClose}
        >
            <FormField
                id="movement-amount"
                label={t('Amount')}
                error={errors.amount_paisa}
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="decimal"
                        autoComplete="off"
                        placeholder="0.00"
                        value={amount}
                        onChange={(event) => setAmount(event.target.value)}
                        className="h-12 text-right text-lg"
                        required
                    />
                )}
            </FormField>
            <FormField
                id="movement-reason"
                label={t('Reason')}
                error={errors.reason}
            >
                {(field) => (
                    <Input
                        {...field}
                        autoComplete="off"
                        maxLength={240}
                        value={reason}
                        onChange={(event) => setReason(event.target.value)}
                        className="h-12"
                        required
                    />
                )}
            </FormField>
            {needsPin && (
                <div className="space-y-4 rounded-xl bg-muted p-4">
                    <p className="text-sm">
                        {state.approvers.length === 0
                            ? t(
                                  'Taking out more than :amount needs a manager, but no manager of this branch has set an approval PIN yet. They can set one in Settings, under Preferences.',
                                  { amount: formatMoney(limit, currencyCode) },
                              )
                            : t(
                                  'Taking out more than :amount needs a manager. Ask them to enter their PIN.',
                                  { amount: formatMoney(limit, currencyCode) },
                              )}
                    </p>
                    {state.approvers.length > 0 && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField id="approver" label={t('Manager')}>
                                {(field) => (
                                    <NativeSelect
                                        {...field}
                                        value={approverId}
                                        onChange={(event) =>
                                            setApproverId(
                                                Number(event.target.value),
                                            )
                                        }
                                    >
                                        {state.approvers.map(({ id, name }) => (
                                            <option key={id} value={id}>
                                                {name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                )}
                            </FormField>
                            <FormField
                                id="approval-pin"
                                label={t('PIN')}
                                error={errors.pin}
                            >
                                {(field) => (
                                    <Input
                                        {...field}
                                        type="password"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        maxLength={8}
                                        value={pin}
                                        onChange={(event) =>
                                            setPin(event.target.value)
                                        }
                                        className="bg-card"
                                        required
                                    />
                                )}
                            </FormField>
                        </div>
                    )}
                </div>
            )}
            <InputError message={errors.form ?? errors.shift} />
        </FormModal>
    );
}
