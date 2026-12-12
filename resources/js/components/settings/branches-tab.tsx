import { useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import { SettingsCard } from '@/components/settings/settings-card';
import { Textarea } from '@/components/textarea';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t } from '@/lib/i18n';
import { store, update } from '@/routes/settings/branches';

type Branch = {
    id: number;
    name: string;
    code: string;
    address: string | null;
    phone: string | null;
    opening_hours: string | null;
    receipt_header: string | null;
    receipt_footer: string | null;
    code_locked: boolean;
};

export type BranchesData = { can_add: boolean; branches: Branch[] };

export function BranchesTab({ data }: { data: BranchesData }) {
    const dialog = useRecordDialog<Branch>();

    return (
        <>
            <SettingsCard
                title={t('Branches')}
                description={t('Your shops and what their receipts say.')}
                action={
                    data.can_add && (
                        <Button onClick={() => dialog.show(null)}>
                            <Plus aria-hidden="true" />
                            {t('Add branch')}
                        </Button>
                    )
                }
            >
                <ul className="divide-y">
                    {data.branches.map((branch) => (
                        <li
                            key={branch.id}
                            className="flex items-center justify-between gap-4 px-5 py-4 sm:px-6"
                        >
                            <div className="min-w-0 space-y-1">
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {branch.name}
                                    <Badge variant="outline">
                                        {branch.code}
                                    </Badge>
                                </p>
                                <p className="text-sm break-words text-muted-foreground">
                                    {[
                                        branch.address,
                                        branch.phone,
                                        branch.opening_hours,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ') ||
                                        t('No address or phone yet')}
                                </p>
                            </div>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label={t('Edit :name', {
                                    name: branch.name,
                                })}
                                onClick={() => dialog.show(branch)}
                            >
                                <Pencil aria-hidden="true" />
                            </Button>
                        </li>
                    ))}
                </ul>
            </SettingsCard>
            <BranchFormModal
                key={dialog.key}
                open={dialog.open}
                branch={dialog.record}
                onClose={dialog.close}
            />
        </>
    );
}

function BranchFormModal({
    open,
    branch,
    onClose,
}: {
    open: boolean;
    branch: Branch | null;
    onClose: () => void;
}) {
    const form = useForm({
        name: branch?.name ?? '',
        code: branch?.code ?? '',
        address: branch?.address ?? '',
        phone: branch?.phone ?? '',
        opening_hours: branch?.opening_hours ?? '',
        receipt_header: branch?.receipt_header ?? '',
        receipt_footer: branch?.receipt_footer ?? '',
    });

    return (
        <FormModal
            open={open}
            title={branch ? t('Edit branch') : t('Add branch')}
            description={t('These details appear on the branch’s receipts.')}
            submitLabel={branch ? t('Save changes') : t('Add branch')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(branch ? update(branch.id) : store(), {
                    preserveScroll: true,
                    onSuccess: onClose,
                })
            }
            onClose={onClose}
        >
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id="branch-name"
                    label={t('Branch name')}
                    error={form.errors.name}
                >
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            maxLength={255}
                            required
                        />
                    )}
                </FormField>
                <FormField
                    id="branch-code"
                    label={t('Code')}
                    error={form.errors.code}
                >
                    {(field) => (
                        <>
                            <Input
                                {...field}
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData(
                                        'code',
                                        event.target.value.toUpperCase(),
                                    )
                                }
                                placeholder={t('BR01')}
                                maxLength={10}
                                readOnly={branch?.code_locked}
                                className="read-only:opacity-60"
                                required
                            />
                            {branch?.code_locked && (
                                <p className="text-sm text-muted-foreground">
                                    {t('Fixed once sales have been made.')}
                                </p>
                            )}
                        </>
                    )}
                </FormField>
                <FormField
                    id="branch-phone"
                    label={t('Phone')}
                    error={form.errors.phone}
                >
                    {(field) => (
                        <Input
                            {...field}
                            type="tel"
                            value={form.data.phone}
                            onChange={(event) =>
                                form.setData('phone', event.target.value)
                            }
                            maxLength={30}
                        />
                    )}
                </FormField>
                <FormField
                    id="branch-hours"
                    label={t('Opening hours')}
                    error={form.errors.opening_hours}
                >
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.opening_hours}
                            onChange={(event) =>
                                form.setData(
                                    'opening_hours',
                                    event.target.value,
                                )
                            }
                            placeholder={t('8 am – 10 pm')}
                            maxLength={255}
                        />
                    )}
                </FormField>
                {(
                    [
                        ['address', t('Address')],
                        ['receipt_header', t('Receipt header')],
                        ['receipt_footer', t('Receipt footer')],
                    ] as const
                ).map(([name, label]) => (
                    <FormField
                        key={name}
                        id={`branch-${name}`}
                        label={label}
                        error={form.errors[name]}
                        className="sm:col-span-2"
                    >
                        {(field) => (
                            <Textarea
                                {...field}
                                rows={2}
                                value={form.data[name]}
                                onChange={(event) =>
                                    form.setData(name, event.target.value)
                                }
                                maxLength={500}
                            />
                        )}
                    </FormField>
                ))}
            </div>
        </FormModal>
    );
}
