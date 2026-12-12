import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/native-select';
import { t } from '@/lib/i18n';
import type {
    AccountKind,
    PaymentMethodRecord,
    PaymentType,
} from '@/types/payment-methods';

type Props = {
    method: PaymentMethodRecord | null;
    branches: { id: number; name: string }[];
    accounts: { id: number; code: string; name: string }[];
    branchId: number;
    open: boolean;
    onClose: () => void;
};

type FormData = {
    code: string;
    name_en: string;
    name_bn: string;
    type: PaymentType;
    wallet_number: string;
    wallet_number_override: string;
    account_kind: AccountKind;
    fee_percent: string;
    customer_pays_fee: boolean;
    requires_trx_id: boolean;
    accounting_account_id: number | '';
    branch_id: number;
    is_active: boolean;
    icon: File | null;
    qr: File | null;
};

export function PaymentMethodModal({
    method,
    branches,
    accounts,
    branchId,
    open,
    onClose,
}: Props) {
    const activeBranch = method?.branches.find(
        (branch) => branch.id === branchId,
    );
    const form = useForm<FormData>({
        code: method?.code ?? '',
        name_en: method?.name_en ?? '',
        name_bn: method?.name_bn ?? '',
        type: method?.type ?? 'cash',
        wallet_number: method?.wallet_number ?? '',
        wallet_number_override:
            activeBranch?.pivot.wallet_number_override ?? '',
        account_kind: method?.account_kind ?? '',
        fee_percent: method?.fee_percent ?? '0',
        customer_pays_fee: method?.customer_pays_fee ?? false,
        requires_trx_id: method?.requires_trx_id ?? false,
        accounting_account_id: method?.accounting_account_id ?? '',
        branch_id: branchId,
        is_active: activeBranch?.pivot.is_active ?? true,
        icon: null,
        qr: null,
    });

    function submit() {
        const options = {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    t(
                        method
                            ? 'Payment method updated'
                            : 'Payment method created',
                    ),
                );
                onClose();
            },
        };
        if (method) form.put(`/payment-methods/${method.id}`, options);
        else form.post('/payment-methods', options);
    }

    return (
        <FormModal
            open={open}
            title={method ? t('Edit payment method') : t('Add payment method')}
            description={
                branches.find((branch) => branch.id === branchId)?.name ?? ''
            }
            submitLabel={method ? t('Save changes') : t('Add payment method')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <FormField
                id="method-code"
                label={t('Code')}
                error={form.errors.code}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.code}
                        disabled={Boolean(method)}
                        onChange={(event) =>
                            form.setData(
                                'code',
                                event.target.value.toLowerCase(),
                            )
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-name-en"
                label={t('Name (English)')}
                error={form.errors.name_en}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.name_en}
                        onChange={(event) =>
                            form.setData('name_en', event.target.value)
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-name-bn"
                label={t('Name (Bangla)')}
                error={form.errors.name_bn}
            >
                {(field) => (
                    <Input
                        {...field}
                        value={form.data.name_bn}
                        onChange={(event) =>
                            form.setData('name_bn', event.target.value)
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-type"
                label={t('Type')}
                error={form.errors.type}
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={form.data.type}
                        onChange={(event) =>
                            form.setData(
                                'type',
                                event.target.value as PaymentType,
                            )
                        }
                    >
                        {(
                            [
                                'cash',
                                'card',
                                'mobile_wallet',
                                'bank',
                                'credit',
                            ] as const
                        ).map((type) => (
                            <option key={type} value={type}>
                                {t(type)}
                            </option>
                        ))}
                    </NativeSelect>
                )}
            </FormField>
            {form.data.type === 'mobile_wallet' && (
                <>
                    <FormField
                        id="method-wallet-number"
                        label={t('Wallet number')}
                        error={form.errors.wallet_number}
                    >
                        {(field) => (
                            <Input
                                {...field}
                                inputMode="tel"
                                value={form.data.wallet_number}
                                onChange={(event) =>
                                    form.setData(
                                        'wallet_number',
                                        event.target.value,
                                    )
                                }
                            />
                        )}
                    </FormField>
                    <FormField
                        id="method-account-kind"
                        label={t('Account kind')}
                        error={form.errors.account_kind}
                    >
                        {(field) => (
                            <NativeSelect
                                {...field}
                                value={form.data.account_kind}
                                onChange={(event) =>
                                    form.setData(
                                        'account_kind',
                                        event.target.value as AccountKind,
                                    )
                                }
                            >
                                <option value="">
                                    {t('Choose account kind')}
                                </option>
                                {(
                                    ['personal', 'agent', 'merchant'] as const
                                ).map((kind) => (
                                    <option key={kind} value={kind}>
                                        {t(kind)}
                                    </option>
                                ))}
                            </NativeSelect>
                        )}
                    </FormField>
                </>
            )}
            <FormField
                id="method-wallet-override"
                label={t('Branch wallet number override')}
                error={form.errors.wallet_number_override}
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="tel"
                        value={form.data.wallet_number_override}
                        onChange={(event) =>
                            form.setData(
                                'wallet_number_override',
                                event.target.value,
                            )
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-fee"
                label={t('Fee percent')}
                error={form.errors.fee_percent}
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="decimal"
                        value={form.data.fee_percent}
                        onChange={(event) =>
                            form.setData('fee_percent', event.target.value)
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-account"
                label={t('Accounting account')}
                error={form.errors.accounting_account_id}
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={String(form.data.accounting_account_id)}
                        onChange={(event) =>
                            form.setData(
                                'accounting_account_id',
                                event.target.value
                                    ? Number(event.target.value)
                                    : '',
                            )
                        }
                    >
                        <option value="">{t('Choose account')}</option>
                        {accounts.map((account) => (
                            <option key={account.id} value={account.id}>
                                {account.code} · {account.name}
                            </option>
                        ))}
                    </NativeSelect>
                )}
            </FormField>
            <CheckField
                id="method-requires-trx"
                label={t('Requires transaction ID')}
                checked={form.data.requires_trx_id}
                error={form.errors.requires_trx_id}
                onChange={(checked) => form.setData('requires_trx_id', checked)}
            />
            <CheckField
                id="method-customer-fee"
                label={t('Customer pays fee')}
                checked={form.data.customer_pays_fee}
                error={form.errors.customer_pays_fee}
                onChange={(checked) =>
                    form.setData('customer_pays_fee', checked)
                }
            />
            <CheckField
                id="method-active"
                label={t('Active in this branch')}
                checked={form.data.is_active}
                error={form.errors.is_active}
                onChange={(checked) => form.setData('is_active', checked)}
            />
            <FormField
                id="method-icon"
                label={t('Icon image')}
                error={form.errors.icon}
            >
                {(field) => (
                    <Input
                        {...field}
                        type="file"
                        accept="image/*"
                        onChange={(event) =>
                            form.setData(
                                'icon',
                                event.target.files?.[0] ?? null,
                            )
                        }
                    />
                )}
            </FormField>
            <FormField
                id="method-qr"
                label={t('QR image')}
                error={form.errors.qr}
            >
                {(field) => (
                    <Input
                        {...field}
                        type="file"
                        accept="image/*"
                        onChange={(event) =>
                            form.setData('qr', event.target.files?.[0] ?? null)
                        }
                    />
                )}
            </FormField>
        </FormModal>
    );
}

function CheckField({
    id,
    label,
    checked,
    error,
    onChange,
}: {
    id: string;
    label: string;
    checked: boolean;
    error?: string;
    onChange: (checked: boolean) => void;
}) {
    return (
        <div className="space-y-1">
            <div className="flex items-center gap-2">
                <input
                    id={id}
                    type="checkbox"
                    checked={checked}
                    onChange={(event) => onChange(event.target.checked)}
                />
                <Label htmlFor={id}>{label}</Label>
            </div>
            <InputError message={error} />
        </div>
    );
}
