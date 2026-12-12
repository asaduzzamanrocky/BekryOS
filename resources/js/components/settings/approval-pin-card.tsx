import { useForm } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import PasswordInput from '@/components/password-input';
import { SettingsCard } from '@/components/settings/settings-card';
import { Button } from '@/components/ui/button';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t, toAsciiDigits } from '@/lib/i18n';
import { update } from '@/routes/settings/approval-pin';

/** The saved PIN never comes back from the server, so it can only be replaced. */
export function ApprovalPinCard({ hasPin }: { hasPin: boolean }) {
    const dialog = useRecordDialog<null>();

    return (
        <>
            <SettingsCard
                title={t('Approval PIN')}
                description={t(
                    'Type this on a cashier’s screen to approve a large cash out.',
                )}
                action={
                    <Button variant="outline" onClick={() => dialog.show(null)}>
                        {hasPin ? t('Replace PIN') : t('Set PIN')}
                    </Button>
                }
            >
                <p className="px-5 py-4 text-sm sm:px-6">
                    {hasPin
                        ? t('A PIN is saved.')
                        : t(
                              'No PIN yet. Cashiers cannot ask you for approval until you set one.',
                          )}
                </p>
            </SettingsCard>
            <PinModal
                key={dialog.key}
                open={dialog.open}
                onClose={dialog.close}
            />
        </>
    );
}

function PinModal({ open, onClose }: { open: boolean; onClose: () => void }) {
    const form = useForm({
        current_password: '',
        pin: '',
        pin_confirmation: '',
    });
    const pinField = (name: 'pin' | 'pin_confirmation', label: string) => (
        <FormField
            id={name}
            label={label}
            error={name === 'pin' ? form.errors.pin : undefined}
        >
            {(field) => (
                <PasswordInput
                    {...field}
                    inputMode="numeric"
                    autoComplete="off"
                    maxLength={8}
                    value={form.data[name]}
                    onChange={(event) =>
                        form.setData(name, toAsciiDigits(event.target.value))
                    }
                    required
                />
            )}
        </FormField>
    );

    return (
        <FormModal
            open={open}
            title={t('Approval PIN')}
            description={t('Use 4 to 8 digits.')}
            submitLabel={t('Save')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(update(), {
                    preserveScroll: true,
                    onSuccess: onClose,
                })
            }
            onClose={onClose}
        >
            {pinField('pin', t('New PIN'))}
            {pinField('pin_confirmation', t('Repeat the new PIN'))}
            <FormField
                id="pin-password"
                label={t('Your account password')}
                error={form.errors.current_password}
            >
                {(field) => (
                    <PasswordInput
                        {...field}
                        autoComplete="current-password"
                        value={form.data.current_password}
                        onChange={(event) =>
                            form.setData('current_password', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
        </FormModal>
    );
}
