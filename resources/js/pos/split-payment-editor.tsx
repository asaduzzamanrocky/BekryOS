import { Plus, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/native-select';
import { MoneyText } from '@/components/money-text';
import { parsePaisa } from '@/lib/money';
import { t } from '@/lib/i18n';
import { PaymentReferenceDialog } from '@/pos/payment-reference-dialog';
import type { PosPaymentMethod } from '@/pos/types';

export type SplitPaymentDraft = {
    id: number;
    method: string;
    amount: string;
    reference: string;
    senderNumber: string;
};

type Props = {
    methods: PosPaymentMethod[];
    rows: SplitPaymentDraft[];
    totalPaisa: number;
    currencyCode: string;
    onChange: (rows: SplitPaymentDraft[]) => void;
};

export function SplitPaymentEditor({
    methods,
    rows,
    totalPaisa,
    currencyCode,
    onChange,
}: Props) {
    const [detailsId, setDetailsId] = useState<number | null>(null);
    const selectedRow = rows.find((row) => row.id === detailsId);
    const selectedMethod = methods.find(
        (method) => method.value === selectedRow?.method,
    );
    const parsedAmounts = rows.map((row) => parsePaisa(row.amount));
    const baseTotal = parsedAmounts.every((amount) => amount !== null)
        ? parsedAmounts.reduce((sum, amount) => sum + (amount ?? 0), 0)
        : 0;
    const remaining = totalPaisa - baseTotal;
    const fee = rows.reduce((sum, row) => {
        const method = methods.find((item) => item.value === row.method);
        const amount = parsePaisa(row.amount) ?? 0;
        return (
            sum +
            (method?.customer_pays_fee
                ? Math.round((amount * method.fee_percent) / 100)
                : 0)
        );
    }, 0);
    const invalid =
        remaining !== 0 ||
        rows.length < 2 ||
        parsedAmounts.some((amount) => amount === null || amount <= 0);

    function update(id: number, patch: Partial<SplitPaymentDraft>) {
        onChange(
            rows.map((row) => (row.id === id ? { ...row, ...patch } : row)),
        );
    }

    return (
        <section className="space-y-3 rounded-xl border p-3">
            <div className="flex items-center justify-between gap-3">
                <h3 className="font-medium">{t('Split payment')}</h3>
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    disabled={rows.length >= 10}
                    onClick={() =>
                        onChange([
                            ...rows,
                            {
                                id: Date.now(),
                                method: methods[0]?.value ?? '',
                                amount: '',
                                reference: '',
                                senderNumber: '',
                            },
                        ])
                    }
                >
                    <Plus />
                    {t('Add payment row')}
                </Button>
            </div>
            {rows.map((row, index) => {
                const method = methods.find(
                    (item) => item.value === row.method,
                );
                return (
                    <div
                        key={row.id}
                        className="grid gap-2 rounded-lg bg-muted/40 p-3 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <NativeSelect
                            aria-label={t('Payment method')}
                            value={row.method}
                            onChange={(event) =>
                                update(row.id, {
                                    method: event.target.value,
                                    reference: '',
                                    senderNumber: '',
                                })
                            }
                        >
                            {methods.map((item) => (
                                <option key={item.value} value={item.value}>
                                    {item.label}
                                </option>
                            ))}
                        </NativeSelect>
                        <Input
                            aria-label={t('Amount')}
                            inputMode="decimal"
                            placeholder="0.00"
                            value={row.amount}
                            onChange={(event) =>
                                update(row.id, { amount: event.target.value })
                            }
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={t('Remove payment row')}
                            disabled={rows.length <= 2}
                            onClick={() =>
                                onChange(
                                    rows.filter((item) => item.id !== row.id),
                                )
                            }
                        >
                            <X />
                        </Button>
                        {method?.requires_trx_id && (
                            <Button
                                className="sm:col-span-3"
                                type="button"
                                variant="outline"
                                onClick={() => setDetailsId(row.id)}
                            >
                                {row.reference && row.senderNumber
                                    ? t('Payment details entered')
                                    : t('Enter TrxID and sender number')}
                            </Button>
                        )}
                        {method?.requires_trx_id &&
                            (!row.reference || !row.senderNumber) && (
                                <p className="text-xs text-destructive sm:col-span-3">
                                    {t(
                                        'Payment details are required for this method.',
                                    )}
                                </p>
                            )}
                        <span className="text-xs text-muted-foreground sm:col-span-3">
                            {t('Payment row :number', { number: index + 1 })}
                        </span>
                    </div>
                );
            })}
            <div className="flex justify-between text-sm">
                <span>{t('Remaining amount')}</span>
                <MoneyText
                    amountPaisa={remaining}
                    currencyCode={currencyCode}
                />
            </div>
            {fee > 0 && (
                <div className="flex justify-between text-sm">
                    <span>{t('Payment fees')}</span>
                    <MoneyText amountPaisa={fee} currencyCode={currencyCode} />
                </div>
            )}
            <InputError
                message={
                    invalid
                        ? t(
                              'Split payment amounts must equal the total exactly.',
                          )
                        : undefined
                }
            />
            <PaymentReferenceDialog
                method={selectedMethod}
                open={detailsId !== null}
                reference={selectedRow?.reference ?? ''}
                senderNumber={selectedRow?.senderNumber ?? ''}
                onReferenceChange={(value) =>
                    selectedRow && update(selectedRow.id, { reference: value })
                }
                onSenderNumberChange={(value) =>
                    selectedRow &&
                    update(selectedRow.id, { senderNumber: value })
                }
                onClose={() => setDetailsId(null)}
            />
        </section>
    );
}
