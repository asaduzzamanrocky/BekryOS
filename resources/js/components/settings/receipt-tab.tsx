import { useForm, usePage } from '@inertiajs/react';
import { CheckRow } from '@/components/check-row';
import { FormField } from '@/components/form-field';
import { NativeSelect } from '@/components/native-select';
import {
    BranchPicker,
    useBranchChoice,
} from '@/components/settings/branch-picker';
import { SettingsCard } from '@/components/settings/settings-card';
import { Textarea } from '@/components/textarea';
import { t } from '@/lib/i18n';
import { update } from '@/routes/settings/receipt';

type BranchReceipt = {
    id: number;
    name: string;
    paper_width: number;
    receipt_language: 'en' | 'bn' | 'both';
    show_logo: boolean;
    show_vat: boolean;
    receipt_footer: string | null;
};

export type ReceiptData = { branches: BranchReceipt[] };

export function ReceiptTab({ data }: { data: ReceiptData }) {
    const { branch, setBranchId } = useBranchChoice(
        data.branches,
        usePage().props.activeBranch?.id,
    );

    return (
        <>
            <BranchPicker
                branches={data.branches}
                value={branch.id}
                onChange={setBranchId}
            />
            <ReceiptForm key={branch.id} branch={branch} />
        </>
    );
}

function ReceiptForm({ branch }: { branch: BranchReceipt }) {
    const form = useForm({
        paper_width: branch.paper_width,
        receipt_language: branch.receipt_language,
        show_logo: branch.show_logo,
        show_vat: branch.show_vat,
        receipt_footer: branch.receipt_footer ?? '',
    });

    return (
        <SettingsCard
            title={t('Receipt & printer')}
            description={t('How receipts from :branch are printed.', {
                branch: branch.name,
            })}
            processing={form.processing}
            onSubmit={() =>
                form.submit(update(branch.id), { preserveScroll: true })
            }
        >
            <FormField
                id="paper-width"
                label={t('Paper width')}
                error={form.errors.paper_width}
                className="max-w-xs"
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={form.data.paper_width}
                        onChange={(event) =>
                            form.setData(
                                'paper_width',
                                Number(event.target.value),
                            )
                        }
                    >
                        <option value={80}>{t('80 mm')}</option>
                        <option value={58}>{t('58 mm')}</option>
                    </NativeSelect>
                )}
            </FormField>
            <FormField
                id="receipt-language"
                label={t('Receipt language')}
                error={form.errors.receipt_language}
                className="max-w-xs"
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={form.data.receipt_language}
                        onChange={(event) =>
                            form.setData(
                                'receipt_language',
                                event.target
                                    .value as BranchReceipt['receipt_language'],
                            )
                        }
                    >
                        <option value="en">English</option>
                        <option value="bn">বাংলা</option>
                        <option value="both">{t('Both languages')}</option>
                    </NativeSelect>
                )}
            </FormField>
            <FormField
                id="receipt-footer"
                label={t('Footer message')}
                error={form.errors.receipt_footer}
            >
                {(field) => (
                    <Textarea
                        {...field}
                        maxLength={500}
                        placeholder={t('Thank you for choosing us!')}
                        value={form.data.receipt_footer}
                        onChange={(event) =>
                            form.setData('receipt_footer', event.target.value)
                        }
                    />
                )}
            </FormField>
            <div>
                <CheckRow
                    id="show-logo"
                    checked={form.data.show_logo}
                    onChange={(checked) => form.setData('show_logo', checked)}
                >
                    {t('Show the logo')}
                </CheckRow>
                <CheckRow
                    id="show-vat"
                    checked={form.data.show_vat}
                    onChange={(checked) => form.setData('show_vat', checked)}
                    hint={t('VAT added on top of prices is always shown.')}
                >
                    {t('Show the VAT line')}
                </CheckRow>
            </div>
        </SettingsCard>
    );
}
