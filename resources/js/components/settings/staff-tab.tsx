import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { CheckRow } from '@/components/check-row';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import PasswordInput from '@/components/password-input';
import { RowActions } from '@/components/row-actions';
import { SettingsCard } from '@/components/settings/settings-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t } from '@/lib/i18n';
import { destroy, store, update } from '@/routes/settings/staff';

type Member = {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    branch_ids: number[];
    is_self: boolean;
    login_locked: boolean;
};
type Branch = { id: number; name: string };

export type StaffData = {
    roles: string[];
    branches: Branch[];
    members: Member[];
};

function roleLabel(role: string): string {
    switch (role) {
        case 'owner':
            return t('Owner');
        case 'manager':
            return t('Manager');
        case 'cashier':
            return t('Cashier');
        default:
            return role;
    }
}

export function StaffTab({ data }: { data: StaffData }) {
    const formDialog = useRecordDialog<Member>();
    const removeDialog = useRecordDialog<Member>();
    const [removing, setRemoving] = useState(false);

    function branchNames(member: Member): string {
        return member.role === 'owner'
            ? t('All branches')
            : data.branches
                  .filter(({ id }) => member.branch_ids.includes(id))
                  .map(({ name }) => name)
                  .join(', ');
    }

    function remove() {
        if (!removeDialog.record) {
            return;
        }

        router.visit(destroy(removeDialog.record.id), {
            preserveScroll: true,
            onStart: () => setRemoving(true),
            onFinish: () => {
                setRemoving(false);
                removeDialog.close();
            },
        });
    }

    return (
        <>
            <SettingsCard
                title={t('Staff')}
                description={t(
                    'Managers run their branches. Cashiers use the POS only.',
                )}
                action={
                    <Button onClick={() => formDialog.show(null)}>
                        <Plus aria-hidden="true" />
                        {t('Add staff')}
                    </Button>
                }
            >
                <ul className="divide-y">
                    {data.members.map((member) => (
                        <li
                            key={member.id}
                            className="flex items-center justify-between gap-3 px-5 py-4 sm:px-6"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {member.name}
                                    {member.is_self && (
                                        <span className="text-sm font-normal text-muted-foreground">
                                            {t('(you)')}
                                        </span>
                                    )}
                                    {!member.is_active && (
                                        <StatusBadge status="inactive" />
                                    )}
                                </p>
                                <p className="text-sm break-words text-muted-foreground">
                                    {member.email}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {roleLabel(member.role)} ·{' '}
                                    {branchNames(member)}
                                </p>
                            </div>
                            <RowActions
                                name={member.name}
                                onEdit={() => formDialog.show(member)}
                                onDelete={
                                    member.is_self
                                        ? undefined
                                        : () => removeDialog.show(member)
                                }
                            />
                        </li>
                    ))}
                </ul>
            </SettingsCard>
            <StaffFormModal
                key={formDialog.key}
                open={formDialog.open}
                member={formDialog.record}
                data={data}
                onClose={formDialog.close}
            />
            <ConfirmDialog
                open={removeDialog.open}
                title={t('Remove :name?', {
                    name: removeDialog.record?.name ?? '',
                })}
                description={t(
                    'They will be signed out and lose access to this bakery. Their past sales stay in the records.',
                )}
                confirmLabel={t('Remove')}
                processing={removing}
                onConfirm={remove}
                onClose={removeDialog.close}
            />
        </>
    );
}

function StaffFormModal({
    open,
    member,
    data,
    onClose,
}: {
    open: boolean;
    member: Member | null;
    data: StaffData;
    onClose: () => void;
}) {
    const form = useForm({
        name: member?.name ?? '',
        email: member?.email ?? '',
        role: member?.role ?? 'cashier',
        branch_ids: member?.branch_ids ?? [],
        is_active: member?.is_active ?? true,
        password: '',
    });
    const errors: Partial<Record<string, string>> = form.errors;
    const loginLocked = member?.login_locked ?? false;
    const isSelf = member?.is_self ?? false;

    function submit() {
        form.transform((values) => ({
            ...values,
            password: values.password === '' ? null : values.password,
        }));
        form.submit(member ? update(member.id) : store(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    function toggleBranch(id: number, checked: boolean) {
        const others = form.data.branch_ids.filter((other) => other !== id);
        form.setData('branch_ids', checked ? [...others, id] : others);
    }

    return (
        <FormModal
            open={open}
            title={member ? t('Edit staff member') : t('Add staff')}
            description={
                loginLocked
                    ? t(
                          'This person also works for another bakery, so only they can change their name, email and password.',
                      )
                    : t('They sign in with this email address and password.')
            }
            submitLabel={member ? t('Save changes') : t('Add staff')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id="staff-name"
                    label={t('Name')}
                    error={errors.name}
                >
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            readOnly={loginLocked}
                            autoComplete="off"
                            maxLength={255}
                            required
                        />
                    )}
                </FormField>
                <FormField
                    id="staff-email"
                    label={t('Email address')}
                    error={errors.email}
                >
                    {(field) => (
                        <Input
                            {...field}
                            type="email"
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                            readOnly={loginLocked}
                            autoComplete="off"
                            required
                        />
                    )}
                </FormField>
                <FormField
                    id="staff-role"
                    label={t('Role')}
                    error={errors.role}
                >
                    {(field) => (
                        <NativeSelect
                            {...field}
                            value={form.data.role}
                            disabled={isSelf}
                            onChange={(event) =>
                                form.setData('role', event.target.value)
                            }
                        >
                            {data.roles.map((role) => (
                                <option key={role} value={role}>
                                    {roleLabel(role)}
                                </option>
                            ))}
                        </NativeSelect>
                    )}
                </FormField>
                {!loginLocked && (
                    <FormField
                        id="staff-password"
                        label={
                            member
                                ? t('New password (optional)')
                                : t('Password')
                        }
                        error={errors.password}
                    >
                        {(field) => (
                            <PasswordInput
                                {...field}
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                autoComplete="new-password"
                                minLength={8}
                                required={!member}
                            />
                        )}
                    </FormField>
                )}
                {form.data.role !== 'owner' && (
                    <fieldset className="space-y-1 sm:col-span-2">
                        <legend className="text-sm font-medium">
                            {t('Branch access')}
                        </legend>
                        {data.branches.map((branch) => (
                            <CheckRow
                                key={branch.id}
                                id={`staff-branch-${branch.id}`}
                                checked={form.data.branch_ids.includes(
                                    branch.id,
                                )}
                                onChange={(checked) =>
                                    toggleBranch(branch.id, checked)
                                }
                            >
                                {branch.name}
                            </CheckRow>
                        ))}
                        <InputError
                            message={
                                errors.branch_ids ?? errors['branch_ids.0']
                            }
                        />
                    </fieldset>
                )}
                {!isSelf && (
                    <div className="sm:col-span-2">
                        <CheckRow
                            id="staff-active"
                            checked={form.data.is_active}
                            onChange={(checked) =>
                                form.setData('is_active', checked)
                            }
                            hint={t(
                                'Switch off to block sign-in without removing them.',
                            )}
                        >
                            {t('Active')}
                        </CheckRow>
                    </div>
                )}
            </div>
        </FormModal>
    );
}
