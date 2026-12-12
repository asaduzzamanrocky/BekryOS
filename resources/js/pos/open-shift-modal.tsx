import { useState } from 'react';
import { CashField } from '@/components/cash/cash-field';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Textarea } from '@/components/textarea';
import { requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import { parsePaisa } from '@/lib/money';
import { posConfig } from '@/pos/config';
import { formErrors } from '@/pos/use-shift';
import type { ShiftState } from '@/pos/use-shift';

/** Stays in front of the POS until the cash is open: nothing can be sold before. */
export function OpenShiftModal({
    open,
    registers,
    currencyCode,
    onLeave,
    onOpened,
}: {
    open: boolean;
    registers: ShiftState['registers'];
    currencyCode: string;
    onLeave: () => void;
    onOpened: () => Promise<void>;
}) {
    const free = registers.filter(({ in_use_by }) => in_use_by === null);
    const [registerId, setRegisterId] = useState<number | null>(null);
    const [opening, setOpening] = useState('');
    const [notes, setNotes] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const chosen = registerId ?? free[0]?.id;

    async function submit() {
        const paisa = opening.trim() === '' ? null : parsePaisa(opening);

        if (paisa === null) {
            setErrors({ opening_cash_paisa: t('Enter a valid amount.') });

            return;
        }

        setProcessing(true);
        setErrors({});

        try {
            await requestJson('POST', '/api/v1/pos/shift', {
                register_id: chosen,
                opening_cash_paisa: paisa,
                notes: notes.trim() || null,
            });
            await onOpened();
        } catch (error) {
            setErrors(formErrors(error));
        } finally {
            setProcessing(false);
        }
    }

    return (
        <FormModal
            open={open}
            dismissible={false}
            title={t('Open cash')}
            description={t('Count the cash in the drawer before you sell.')}
            submitLabel={t('Open cash')}
            cancelLabel={posConfig.canOpenOffice ? t('Exit POS') : t('Log out')}
            submitDisabled={free.length === 0}
            isDirty={false}
            processing={processing}
            onSubmit={() => void submit()}
            onClose={onLeave}
        >
            {free.length === 0 ? (
                <p role="alert" className="rounded-xl bg-muted p-4 text-sm">
                    {t(
                        'Every register is in use. Close a shift first, or ask a manager to add a register in Settings.',
                    )}
                </p>
            ) : (
                <CashField
                    id="opening-cash"
                    label={t('Opening cash')}
                    value={opening}
                    onChange={setOpening}
                    error={errors.opening_cash_paisa}
                    currencyCode={currencyCode}
                />
            )}
            {registers.length > 1 && (
                <FormField
                    id="register"
                    label={t('Register')}
                    error={errors.register_id}
                >
                    {(field) => (
                        <NativeSelect
                            {...field}
                            value={chosen}
                            onChange={(event) =>
                                setRegisterId(Number(event.target.value))
                            }
                        >
                            {registers.map(({ id, name, in_use_by }) => (
                                <option
                                    key={id}
                                    value={id}
                                    disabled={in_use_by !== null}
                                >
                                    {in_use_by === null
                                        ? name
                                        : t(':register — in use by :name', {
                                              register: name,
                                              name: in_use_by,
                                          })}
                                </option>
                            ))}
                        </NativeSelect>
                    )}
                </FormField>
            )}
            {registers.length === 1 && free.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {t(':register — in use by :name', {
                        register: registers[0].name,
                        name: registers[0].in_use_by ?? '',
                    })}
                </p>
            )}
            {free.length > 0 && (
                <FormField
                    id="open-notes"
                    label={t('Note (optional)')}
                    error={errors.notes}
                >
                    {(field) => (
                        <Textarea
                            {...field}
                            maxLength={240}
                            value={notes}
                            onChange={(event) => setNotes(event.target.value)}
                        />
                    )}
                </FormField>
            )}
            <InputError
                message={
                    errors.form ??
                    (registers.length > 1 ? undefined : errors.register_id)
                }
            />
        </FormModal>
    );
}
