import { router, useForm, usePage } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import { useState } from 'react';
import { CheckRow } from '@/components/check-row';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import InputError from '@/components/input-error';
import { MoneyText } from '@/components/money-text';
import { RowActions } from '@/components/row-actions';
import {
    BranchPicker,
    useBranchChoice,
} from '@/components/settings/branch-picker';
import { CredentialField } from '@/components/settings/credential-field';
import { SettingsCard } from '@/components/settings/settings-card';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t, toAsciiDigits } from '@/lib/i18n';
import { parsePaisa } from '@/lib/money';
import {
    destroy as destroyPartner,
    update as updatePartner,
} from '@/routes/settings/delivery-partners';
import {
    destroy as destroyZone,
    store as storeZone,
    update as updateZone,
} from '@/routes/settings/delivery-zones';

type Partner = {
    driver: string;
    label: string;
    is_enabled: boolean;
    /** Each API detail with how its saved value ends, or null when it is empty. */
    saved: Record<string, string | null>;
};
type Zone = { id: number; name: string; charge: string };
type BranchDelivery = {
    id: number;
    name: string;
    partners: Partner[];
    zones: Zone[];
};

export type DeliveryData = {
    currency_code: string;
    branches: BranchDelivery[];
};

function credentialLabel(field: string): string {
    switch (field) {
        case 'api_key':
            return t('API key');
        case 'secret_key':
            return t('Secret key');
        case 'client_id':
            return t('Client ID');
        case 'client_secret':
            return t('Client secret');
        case 'username':
            return t('Account email');
        case 'password':
            return t('Account password');
        default:
            return t('Access token');
    }
}

export function DeliveryTab({ data }: { data: DeliveryData }) {
    const { branch, setBranchId } = useBranchChoice(
        data.branches,
        usePage().props.activeBranch?.id,
    );
    const partnerDialog = useRecordDialog<Partner>();
    const clearDialog = useRecordDialog<Partner>();
    const zoneDialog = useRecordDialog<Zone>();
    const deleteDialog = useRecordDialog<Zone>();
    const [deleting, setDeleting] = useState(false);

    function remove(route: ReturnType<typeof destroyZone>, close: () => void) {
        router.visit(route, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                close();
            },
        });
    }

    return (
        <>
            <BranchPicker
                branches={data.branches}
                value={branch.id}
                onChange={setBranchId}
            />
            <SettingsCard
                title={t('Delivery partners')}
                description={t('Who carries orders from this branch.')}
            >
                <ul className="divide-y">
                    <li className="flex items-center justify-between gap-3 px-5 py-4 sm:px-6">
                        <div className="space-y-1">
                            <p className="font-medium">
                                {t('Own rider or other courier')}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'You type the courier, tracking number and status yourself.',
                                )}
                            </p>
                        </div>
                        <span className="shrink-0 text-sm text-muted-foreground">
                            {t('Always available')}
                        </span>
                    </li>
                    {branch.partners.map((partner) => (
                        <li
                            key={partner.driver}
                            className="flex items-center justify-between gap-3 px-5 py-3 sm:px-6"
                        >
                            <div className="space-y-1">
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {partner.label}
                                    <StatusBadge
                                        status={
                                            partner.is_enabled
                                                ? 'active'
                                                : 'inactive'
                                        }
                                    />
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {t('API integration coming soon')}
                                </p>
                            </div>
                            <RowActions
                                name={partner.label}
                                onEdit={() => partnerDialog.show(partner)}
                                onDelete={
                                    Object.values(partner.saved).some(Boolean)
                                        ? () => clearDialog.show(partner)
                                        : undefined
                                }
                            />
                        </li>
                    ))}
                </ul>
            </SettingsCard>
            <SettingsCard
                title={t('Delivery zones')}
                description={t('The usual delivery charge for each area.')}
                action={
                    <Button onClick={() => zoneDialog.show(null)}>
                        <Plus aria-hidden="true" />
                        {t('Add zone')}
                    </Button>
                }
            >
                {branch.zones.length === 0 ? (
                    <div className="p-5">
                        <EmptyState
                            title={t('No delivery zones yet')}
                            description={t(
                                'Add the areas you deliver to and what you charge for each.',
                            )}
                            icon={MapPin}
                        />
                    </div>
                ) : (
                    <ul className="divide-y">
                        {branch.zones.map((zone) => (
                            <li
                                key={zone.id}
                                className="flex items-center justify-between gap-3 px-5 py-3 sm:px-6"
                            >
                                <p className="min-w-0 flex-1 font-medium break-words">
                                    {zone.name}
                                </p>
                                <MoneyText
                                    amountPaisa={parsePaisa(zone.charge) ?? 0}
                                    currencyCode={data.currency_code}
                                />
                                <RowActions
                                    name={zone.name}
                                    onEdit={() => zoneDialog.show(zone)}
                                    onDelete={() => deleteDialog.show(zone)}
                                />
                            </li>
                        ))}
                    </ul>
                )}
            </SettingsCard>

            {partnerDialog.record && (
                <PartnerModal
                    key={`partner-${partnerDialog.key}`}
                    open={partnerDialog.open}
                    partner={partnerDialog.record}
                    branch={branch}
                    onClose={partnerDialog.close}
                />
            )}
            <ZoneModal
                key={`zone-${zoneDialog.key}`}
                open={zoneDialog.open}
                zone={zoneDialog.record}
                branch={branch}
                currencyCode={data.currency_code}
                onClose={zoneDialog.close}
            />
            <ConfirmDialog
                open={clearDialog.open}
                title={t('Remove saved details for :name?', {
                    name: clearDialog.record?.label ?? '',
                })}
                description={t(
                    'This switches the partner off and deletes its API details from this branch.',
                )}
                confirmLabel={t('Remove details')}
                processing={deleting}
                onConfirm={() =>
                    clearDialog.record &&
                    remove(
                        destroyPartner({
                            branch: branch.id,
                            driver: clearDialog.record.driver,
                        }),
                        clearDialog.close,
                    )
                }
                onClose={clearDialog.close}
            />
            <ConfirmDialog
                open={deleteDialog.open}
                title={t('Delete :name?', {
                    name: deleteDialog.record?.name ?? '',
                })}
                description={t('This cannot be undone.')}
                confirmLabel={t('Delete zone')}
                processing={deleting}
                onConfirm={() =>
                    deleteDialog.record &&
                    remove(
                        destroyZone({
                            branch: branch.id,
                            zone: deleteDialog.record.id,
                        }),
                        deleteDialog.close,
                    )
                }
                onClose={deleteDialog.close}
            />
        </>
    );
}

function PartnerModal({
    open,
    partner,
    branch,
    onClose,
}: {
    open: boolean;
    partner: Partner;
    branch: BranchDelivery;
    onClose: () => void;
}) {
    const fields = Object.keys(partner.saved);
    const form = useForm({
        is_enabled: partner.is_enabled,
        credentials: Object.fromEntries(
            fields.map((field) => [field, '']),
        ) as Record<string, string>,
    });
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <FormModal
            open={open}
            title={partner.label}
            description={t('API integration coming soon')}
            submitLabel={t('Save changes')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(
                    updatePartner({
                        branch: branch.id,
                        driver: partner.driver,
                    }),
                    { preserveScroll: true, onSuccess: onClose },
                )
            }
            onClose={onClose}
        >
            <p className="rounded-lg bg-muted px-4 py-3 text-sm">
                {t(
                    'You can save your account details now. Booking parcels with this partner is not available yet, so use your own rider until then.',
                )}
            </p>
            <div>
                <CheckRow
                    id="partner-enabled"
                    checked={form.data.is_enabled}
                    onChange={(checked) => form.setData('is_enabled', checked)}
                >
                    {t('Use this partner at :name', { name: branch.name })}
                </CheckRow>
                <InputError message={errors.is_enabled} />
            </div>
            {fields.map((field) => (
                <CredentialField
                    key={field}
                    id={`credential-${field}`}
                    label={credentialLabel(field)}
                    saved={partner.saved[field]}
                    value={form.data.credentials[field]}
                    error={errors[`credentials.${field}`]}
                    onChange={(value) =>
                        form.setData('credentials', {
                            ...form.data.credentials,
                            [field]: value,
                        })
                    }
                />
            ))}
        </FormModal>
    );
}

function ZoneModal({
    open,
    zone,
    branch,
    currencyCode,
    onClose,
}: {
    open: boolean;
    zone: Zone | null;
    branch: BranchDelivery;
    currencyCode: string;
    onClose: () => void;
}) {
    const form = useForm({
        name: zone?.name ?? '',
        charge: zone?.charge ?? '',
    });

    return (
        <FormModal
            open={open}
            title={zone ? t('Edit zone') : t('Add zone')}
            description={branch.name}
            submitLabel={zone ? t('Save changes') : t('Add zone')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(
                    zone
                        ? updateZone({ branch: branch.id, zone: zone.id })
                        : storeZone(branch.id),
                    { preserveScroll: true, onSuccess: onClose },
                )
            }
            onClose={onClose}
        >
            <FormField
                id="zone-name"
                label={t('Name')}
                error={form.errors.name}
            >
                {(field) => (
                    <Input
                        {...field}
                        autoComplete="off"
                        maxLength={100}
                        value={form.data.name}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                        required
                    />
                )}
            </FormField>
            <FormField
                id="zone-charge"
                label={t('Delivery charge (:currency)', {
                    currency: currencyCode,
                })}
                error={form.errors.charge}
            >
                {(field) => (
                    <Input
                        {...field}
                        inputMode="decimal"
                        autoComplete="off"
                        value={form.data.charge}
                        onChange={(event) =>
                            form.setData(
                                'charge',
                                toAsciiDigits(event.target.value),
                            )
                        }
                        required
                    />
                )}
            </FormField>
        </FormModal>
    );
}
