import { useForm, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { CheckRow } from '@/components/check-row';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { RowActions } from '@/components/row-actions';
import {
    BranchPicker,
    useBranchChoice,
} from '@/components/settings/branch-picker';
import { SettingsCard } from '@/components/settings/settings-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t, toAsciiDigits } from '@/lib/i18n';
import { update as updateLimit } from '@/routes/settings/cash-limit';
import { store, update } from '@/routes/settings/registers';

type Register = { id: number; name: string; is_active: boolean };
type BranchCash = {
    id: number;
    name: string;
    cash_out_limit: string;
    registers: Register[];
};

export type CashData = { currency_code: string; branches: BranchCash[] };

export function CashTab({ data }: { data: CashData }) {
    const { branch, setBranchId } = useBranchChoice(
        data.branches,
        usePage().props.activeBranch?.id,
    );
    const dialog = useRecordDialog<Register>();

    return (
        <>
            <BranchPicker
                branches={data.branches}
                value={branch.id}
                onChange={setBranchId}
            />
            <SettingsCard
                title={t('Registers')}
                description={t(
                    'Each cashier needs their own register to open cash at the same time.',
                )}
                action={
                    <Button onClick={() => dialog.show(null)}>
                        <Plus aria-hidden="true" />
                        {t('Add register')}
                    </Button>
                }
            >
                <ul className="divide-y">
                    {branch.registers.map((register) => (
                        <li
                            key={register.id}
                            className="flex items-center justify-between gap-3 px-5 py-3 sm:px-6"
                        >
                            <p className="flex flex-wrap items-center gap-2 font-medium">
                                {register.name}
                                {!register.is_active && (
                                    <StatusBadge status="inactive" />
                                )}
                            </p>
                            <RowActions
                                name={register.name}
                                onEdit={() => dialog.show(register)}
                            />
                        </li>
                    ))}
                </ul>
            </SettingsCard>
            <LimitForm
                key={branch.id}
                branch={branch}
                currencyCode={data.currency_code}
            />
            <RegisterModal
                key={`register-${dialog.key}`}
                open={dialog.open}
                register={dialog.record}
                branch={branch}
                onClose={dialog.close}
            />
        </>
    );
}

function LimitForm({
    branch,
    currencyCode,
}: {
    branch: BranchCash;
    currencyCode: string;
}) {
    const form = useForm({ cash_out_limit: branch.cash_out_limit });

    return (
        <SettingsCard
            title={t('Cash out limit')}
            description={t(
                'A cashier who takes out more than this needs a manager’s PIN.',
            )}
            processing={form.processing}
            onSubmit={() =>
                form.submit(updateLimit(branch.id), { preserveScroll: true })
            }
        >
            <FormField
                id="cash-out-limit"
                label={t('Limit (:currency)', { currency: currencyCode })}
                error={form.errors.cash_out_limit}
                className="max-w-xs"
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="decimal"
                        value={form.data.cash_out_limit}
                        onChange={(event) =>
                            form.setData(
                                'cash_out_limit',
                                toAsciiDigits(event.target.value),
                            )
                        }
                        required
                    />
                )}
            </FormField>
        </SettingsCard>
    );
}

function RegisterModal({
    open,
    register,
    branch,
    onClose,
}: {
    open: boolean;
    register: Register | null;
    branch: BranchCash;
    onClose: () => void;
}) {
    const form = useForm({
        name: register?.name ?? '',
        is_active: register?.is_active ?? true,
    });

    return (
        <FormModal
            open={open}
            title={register ? t('Edit register') : t('Add register')}
            description={branch.name}
            submitLabel={register ? t('Save changes') : t('Add register')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(
                    register
                        ? update({ branch: branch.id, register: register.id })
                        : store(branch.id),
                    { preserveScroll: true, onSuccess: onClose },
                )
            }
            onClose={onClose}
        >
            <FormField
                id="register-name"
                label={t('Name')}
                error={form.errors.name}
            >
                {(field) => (
                    <Input
                        {...field}
                        autoComplete="off"
                        maxLength={50}
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
            {register && (
                <div>
                    <CheckRow
                        id="register-active"
                        checked={form.data.is_active}
                        onChange={(checked) =>
                            form.setData('is_active', checked)
                        }
                        hint={t('Switch off a register you no longer use.')}
                    >
                        {t('Active')}
                    </CheckRow>
                    <InputError message={form.errors.is_active} />
                </div>
            )}
        </FormModal>
    );
}
