import { useEffect, useState } from 'react';
import { CashDifference, CashField } from '@/components/cash/cash-field';
import { ExpectedCash } from '@/components/cash/shift-summary';
import type { ShiftSummaryData } from '@/components/cash/shift-summary';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { Textarea } from '@/components/textarea';
import { Spinner } from '@/components/ui/spinner';
import { HttpError, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import { parsePaisa } from '@/lib/money';

export type ClosedShift = { id: number; difference_paisa: number };

type CloseShiftModalProps = {
    open: boolean;
    shiftId: number;
    currencyCode: string;
    onClose: () => void;
    onClosed: (result: ClosedShift) => void;
};

/** Used at the till for your own shift and in the office for anyone's. */
export function CloseShiftModal({
    open,
    shiftId,
    currencyCode,
    onClose,
    onClosed,
}: CloseShiftModalProps) {
    const [summary, setSummary] = useState<ShiftSummaryData | null>(null);
    const [counted, setCounted] = useState('');
    const [notes, setNotes] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    // Sales may have been added since the page loaded, so always ask again.
    useEffect(() => {
        if (!open) {
            return;
        }

        const controller = new AbortController();

        requestJson(
            'GET',
            `/cash-shifts/${shiftId}`,
            undefined,
            controller.signal,
        ).then(
            (data) =>
                setSummary((data as { summary: ShiftSummaryData }).summary),
            (error: unknown) => {
                if (!controller.signal.aborted) {
                    setErrors({
                        shift:
                            error instanceof HttpError
                                ? error.message
                                : t('Something went wrong. Please try again.'),
                    });
                }
            },
        );

        return () => controller.abort();
    }, [open, shiftId]);

    const countedPaisa = counted.trim() === '' ? null : parsePaisa(counted);
    const difference =
        summary && countedPaisa !== null
            ? countedPaisa - summary.expected_paisa
            : null;

    async function submit() {
        if (countedPaisa === null || difference === null) {
            setErrors({ counted_cash_paisa: t('Enter a valid amount.') });

            return;
        }

        if (difference !== 0 && notes.trim() === '') {
            setErrors({
                notes: t('Write a note that explains the difference.'),
            });

            return;
        }

        setProcessing(true);
        setErrors({});

        try {
            const result = await requestJson(
                'POST',
                `/cash-shifts/${shiftId}/close`,
                {
                    counted_cash_paisa: countedPaisa,
                    notes: notes.trim() || null,
                },
            );

            onClosed(result as ClosedShift);
        } catch (error) {
            const fields =
                error instanceof HttpError ? error.fieldErrors() : {};

            setErrors(
                Object.keys(fields).length > 0
                    ? fields
                    : {
                          shift:
                              error instanceof HttpError
                                  ? error.message
                                  : String(error),
                      },
            );
        } finally {
            setProcessing(false);
        }
    }

    return (
        <FormModal
            open={open}
            title={t('Close cash')}
            description={t('Count the cash in the drawer and end the shift.')}
            submitLabel={t('Close cash')}
            submitDisabled={summary === null}
            isDirty={counted !== '' || notes !== ''}
            processing={processing}
            onSubmit={() => void submit()}
            onClose={onClose}
        >
            {summary ? (
                <ExpectedCash summary={summary} currencyCode={currencyCode} />
            ) : (
                !errors.shift && <Spinner className="mx-auto size-6" />
            )}
            <CashField
                id="counted-cash"
                label={t('Counted cash')}
                value={counted}
                onChange={setCounted}
                error={errors.counted_cash_paisa}
                currencyCode={currencyCode}
            />
            <p
                role="status"
                className="flex justify-between gap-4 rounded-xl bg-muted px-4 py-3"
            >
                <span className="font-medium">{t('Difference')}</span>
                {difference === null ? (
                    '—'
                ) : (
                    <CashDifference
                        paisa={difference}
                        currencyCode={currencyCode}
                    />
                )}
            </p>
            <FormField
                id="close-notes"
                label={
                    difference
                        ? t('Why is there a difference?')
                        : t('Note (optional)')
                }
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
            <InputError message={errors.shift} />
        </FormModal>
    );
}
