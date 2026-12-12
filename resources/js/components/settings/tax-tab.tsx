import { useForm } from '@inertiajs/react';
import { CheckRow } from '@/components/check-row';
import { FormField } from '@/components/form-field';
import { SettingsCard } from '@/components/settings/settings-card';
import { Input } from '@/components/ui/input';
import { t, toAsciiDigits } from '@/lib/i18n';
import { update } from '@/routes/settings/tax';

export type TaxData = { vat_rate: string; prices_include_vat: boolean };

export function TaxTab({ data }: { data: TaxData }) {
    const form = useForm(data);

    return (
        <SettingsCard
            title={t('Tax')}
            description={t(
                'VAT is worked out on the total after any discount.',
            )}
            processing={form.processing}
            onSubmit={() => form.submit(update(), { preserveScroll: true })}
        >
            <FormField
                id="vat-rate"
                label={t('VAT rate (%)')}
                error={form.errors.vat_rate}
                className="max-w-xs"
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="decimal"
                        value={form.data.vat_rate}
                        onChange={(event) =>
                            form.setData(
                                'vat_rate',
                                toAsciiDigits(event.target.value),
                            )
                        }
                        required
                    />
                )}
            </FormField>
            <CheckRow
                id="prices-include-vat"
                checked={form.data.prices_include_vat}
                onChange={(checked) =>
                    form.setData('prices_include_vat', checked)
                }
                hint={t('When off, VAT is added on top at checkout.')}
            >
                {t('Product prices already include VAT')}
            </CheckRow>
        </SettingsCard>
    );
}
