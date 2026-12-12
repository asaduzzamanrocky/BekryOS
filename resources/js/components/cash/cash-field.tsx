import { Calculator } from 'lucide-react';
import { useState } from 'react';
import { FormField } from '@/components/form-field';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { displayDigits, t, toAsciiDigits } from '@/lib/i18n';

const NOTES = [1000, 500, 200, 100, 50, 20, 10, 5, 2, 1];

type CashFieldProps = {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    currencyCode: string;
};

/** An amount of cash, typed in or added up note by note. */
export function CashField({
    id,
    label,
    value,
    onChange,
    error,
    currencyCode,
}: CashFieldProps) {
    const [counting, setCounting] = useState(false);
    const [counts, setCounts] = useState<Record<number, string>>({});

    function count(note: number, typed: string) {
        const digits = toAsciiDigits(typed).replace(/\D/g, '').slice(0, 5);
        const next = { ...counts, [note]: digits };
        const total = NOTES.reduce(
            (sum, each) => sum + each * Number(next[each] ?? 0),
            0,
        );

        setCounts(next);
        onChange(`${total}.00`);
    }

    return (
        <div className="space-y-3">
            <FormField id={id} label={label} error={error}>
                {(field) => (
                    <div className="flex gap-2">
                        <Input
                            {...field}
                            inputMode="decimal"
                            autoComplete="off"
                            placeholder="0.00"
                            value={value}
                            onChange={(event) => {
                                setCounts({});
                                onChange(event.target.value);
                            }}
                            className="h-12 text-right text-lg"
                        />
                        {currencyCode === 'BDT' && (
                            <Button
                                type="button"
                                variant="outline"
                                aria-expanded={counting}
                                onClick={() => setCounting(!counting)}
                                className="min-h-12 shrink-0"
                            >
                                <Calculator aria-hidden="true" />
                                {t('Count notes')}
                            </Button>
                        )}
                    </div>
                )}
            </FormField>
            {counting && (
                <div className="grid grid-cols-2 gap-x-4 gap-y-2 rounded-xl bg-muted p-3 sm:grid-cols-3">
                    {NOTES.map((note) => (
                        <label
                            key={note}
                            className="flex items-center justify-end gap-2 text-sm whitespace-nowrap tabular-nums"
                        >
                            ৳ {displayDigits(note)} ×
                            <Input
                                inputMode="numeric"
                                autoComplete="off"
                                value={counts[note] ?? ''}
                                onChange={(event) =>
                                    count(note, event.target.value)
                                }
                                className="h-11 w-16 bg-card px-2 text-right"
                            />
                        </label>
                    ))}
                </div>
            )}
        </div>
    );
}

/** Never colour alone: the words say whether cash is missing or extra. */
export function CashDifference({
    paisa,
    currencyCode,
}: {
    paisa: number;
    currencyCode: string;
}) {
    if (paisa === 0) {
        return (
            <span className="font-semibold text-emerald-800 dark:text-emerald-300">
                {t('Matches')}
            </span>
        );
    }

    return (
        <span
            className={`font-semibold whitespace-nowrap ${
                paisa < 0
                    ? 'text-red-700 dark:text-red-300'
                    : 'text-amber-800 dark:text-amber-300'
            }`}
        >
            {paisa < 0 ? t('Short') : t('Over')}{' '}
            <MoneyText
                amountPaisa={Math.abs(paisa)}
                currencyCode={currencyCode}
            />
        </span>
    );
}
