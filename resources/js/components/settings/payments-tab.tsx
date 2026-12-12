import { useForm, usePage } from '@inertiajs/react';
import { CheckRow } from '@/components/check-row';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import {
    BranchPicker,
    useBranchChoice,
} from '@/components/settings/branch-picker';
import { SettingsCard } from '@/components/settings/settings-card';
import { Input } from '@/components/ui/input';
import { t, toAsciiDigits } from '@/lib/i18n';
import { update } from '@/routes/settings/payments';

type Method = { value: string; label: string; is_wallet: boolean };
type MethodOptions = {
    enabled: boolean;
    number: string | null;
    account_type: string;
};
type BranchPayments = {
    id: number;
    name: string;
    payment_methods: Record<string, MethodOptions>;
};

export type PaymentsData = { methods: Method[]; branches: BranchPayments[] };

export function PaymentsTab({ data }: { data: PaymentsData }) {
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
            <PaymentsForm
                key={branch.id}
                branch={branch}
                methods={data.methods}
            />
        </>
    );
}

function PaymentsForm({
    branch,
    methods,
}: {
    branch: BranchPayments;
    methods: Method[];
}) {
    const form = useForm({ methods: branch.payment_methods });
    const errors: Partial<Record<string, string>> = form.errors;

    function change(method: string, changes: Partial<MethodOptions>) {
        form.setData('methods', {
            ...form.data.methods,
            [method]: { ...form.data.methods[method], ...changes },
        });
    }

    return (
        <SettingsCard
            title={t('Payment methods')}
            description={t(
                'What :branch accepts at the POS. Card and mobile payments are confirmed by hand.',
                { branch: branch.name },
            )}
            processing={form.processing}
            onSubmit={() =>
                form.submit(update(branch.id), { preserveScroll: true })
            }
        >
            <ul className="divide-y">
                {methods.map((method) => {
                    const options = form.data.methods[method.value];

                    return (
                        <li
                            key={method.value}
                            className="space-y-3 py-3 first:pt-0 last:pb-0"
                        >
                            <CheckRow
                                id={`method-${method.value}`}
                                checked={options.enabled}
                                onChange={(enabled) =>
                                    change(method.value, { enabled })
                                }
                            >
                                {method.label}
                            </CheckRow>
                            {method.is_wallet && options.enabled && (
                                <div className="grid gap-4 pl-7 sm:grid-cols-2">
                                    <FormField
                                        id={`number-${method.value}`}
                                        label={t(':method number', {
                                            method: method.label,
                                        })}
                                        error={
                                            errors[
                                                `methods.${method.value}.number`
                                            ]
                                        }
                                    >
                                        {(field) => (
                                            <Input
                                                {...field}
                                                type="tel"
                                                inputMode="numeric"
                                                placeholder="01712345678"
                                                maxLength={11}
                                                value={options.number ?? ''}
                                                onChange={(event) =>
                                                    change(method.value, {
                                                        number: toAsciiDigits(
                                                            event.target.value,
                                                        ),
                                                    })
                                                }
                                            />
                                        )}
                                    </FormField>
                                    <FormField
                                        id={`type-${method.value}`}
                                        label={t('Account type')}
                                        error={
                                            errors[
                                                `methods.${method.value}.account_type`
                                            ]
                                        }
                                    >
                                        {(field) => (
                                            <NativeSelect
                                                {...field}
                                                value={options.account_type}
                                                onChange={(event) =>
                                                    change(method.value, {
                                                        account_type:
                                                            event.target.value,
                                                    })
                                                }
                                            >
                                                <option value="merchant">
                                                    {t('Merchant')}
                                                </option>
                                                <option value="personal">
                                                    {t('Personal')}
                                                </option>
                                            </NativeSelect>
                                        )}
                                    </FormField>
                                </div>
                            )}
                        </li>
                    );
                })}
            </ul>
            <InputError message={errors.methods} />
        </SettingsCard>
    );
}
