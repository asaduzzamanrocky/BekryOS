import { router, useForm, usePage } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { useRef, useState } from 'react';
import { BrandMark } from '@/components/brand-mark';
import { FormField } from '@/components/form-field';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { SettingsCard } from '@/components/settings/settings-card';
import { Textarea } from '@/components/textarea';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/i18n';
import { update } from '@/routes/settings/business';
import { destroy, store } from '@/routes/settings/logo';

export type BusinessData = {
    name: string;
    phone: string | null;
    email: string | null;
    address: string | null;
    bin_number: string | null;
    currency_code: string;
    timezone: string;
    logo_url: string | null;
    currencies: string[];
    currency_locked: boolean;
    timezones: string[];
};

export function BusinessTab({ data }: { data: BusinessData }) {
    const form = useForm({
        name: data.name,
        phone: data.phone ?? '',
        email: data.email ?? '',
        address: data.address ?? '',
        bin_number: data.bin_number ?? '',
        currency_code: data.currency_code,
        timezone: data.timezone,
    });

    return (
        <>
            <LogoCard logoUrl={data.logo_url} />
            <SettingsCard
                title={t('Business')}
                description={t(
                    'Your bakery’s details, shown on receipts and the login page.',
                )}
                processing={form.processing}
                onSubmit={() => form.submit(update(), { preserveScroll: true })}
            >
                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="business-name"
                        label={t('Bakery name')}
                        error={form.errors.name}
                        className="sm:col-span-2"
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
                        id="business-phone"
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
                        id="business-email"
                        label={t('Email address')}
                        error={form.errors.email}
                    >
                        {(field) => (
                            <Input
                                {...field}
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                            />
                        )}
                    </FormField>
                    <FormField
                        id="business-address"
                        label={t('Address')}
                        error={form.errors.address}
                        className="sm:col-span-2"
                    >
                        {(field) => (
                            <Textarea
                                {...field}
                                value={form.data.address}
                                onChange={(event) =>
                                    form.setData('address', event.target.value)
                                }
                                maxLength={500}
                            />
                        )}
                    </FormField>
                    <FormField
                        id="business-bin"
                        label={t('BIN / VAT registration number')}
                        error={form.errors.bin_number}
                    >
                        {(field) => (
                            <Input
                                {...field}
                                value={form.data.bin_number}
                                onChange={(event) =>
                                    form.setData(
                                        'bin_number',
                                        event.target.value,
                                    )
                                }
                                maxLength={50}
                            />
                        )}
                    </FormField>
                    <FormField
                        id="business-currency"
                        label={t('Currency')}
                        error={form.errors.currency_code}
                    >
                        {(field) => (
                            <>
                                <NativeSelect
                                    {...field}
                                    value={form.data.currency_code}
                                    disabled={data.currency_locked}
                                    onChange={(event) =>
                                        form.setData(
                                            'currency_code',
                                            event.target.value,
                                        )
                                    }
                                >
                                    {data.currencies.map((code) => (
                                        <option key={code}>{code}</option>
                                    ))}
                                </NativeSelect>
                                {data.currency_locked && (
                                    <p className="text-sm text-muted-foreground">
                                        {t('Fixed once sales have been made.')}
                                    </p>
                                )}
                            </>
                        )}
                    </FormField>
                    <FormField
                        id="business-timezone"
                        label={t('Timezone')}
                        error={form.errors.timezone}
                    >
                        {(field) => (
                            <NativeSelect
                                {...field}
                                value={form.data.timezone}
                                onChange={(event) =>
                                    form.setData('timezone', event.target.value)
                                }
                            >
                                {data.timezones.map((zone) => (
                                    <option key={zone}>{zone}</option>
                                ))}
                            </NativeSelect>
                        )}
                    </FormField>
                </div>
            </SettingsCard>
        </>
    );
}

/** Saved as soon as a file is chosen, separately from the form. */
function LogoCard({ logoUrl }: { logoUrl: string | null }) {
    const { bakery } = usePage().props;
    const input = useRef<HTMLInputElement>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string>();
    const options = {
        preserveScroll: true,
        onStart: () => {
            setBusy(true);
            setError(undefined);
        },
        onError: (errors: Record<string, string>) => setError(errors.logo),
        onFinish: () => setBusy(false),
    };

    return (
        <SettingsCard
            title={t('Logo')}
            description={t(
                'Shown in the sidebar, on the login page, on receipts and in the browser tab.',
            )}
        >
            <div className="flex flex-wrap items-center gap-5 p-5 sm:p-6">
                <BrandMark
                    logo={logoUrl}
                    initials={bakery.initials}
                    className="size-20 text-2xl"
                />
                <div className="space-y-2">
                    <div className="flex flex-wrap gap-3">
                        <input
                            ref={input}
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.svg"
                            className="hidden"
                            tabIndex={-1}
                            aria-hidden="true"
                            onChange={(event) => {
                                const file = event.target.files?.[0];
                                event.target.value = '';

                                if (file) {
                                    router.post(
                                        store().url,
                                        { logo: file },
                                        options,
                                    );
                                }
                            }}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy}
                            onClick={() => input.current?.click()}
                        >
                            {busy ? <Spinner /> : <Upload aria-hidden="true" />}
                            {logoUrl ? t('Replace logo') : t('Upload logo')}
                        </Button>
                        {logoUrl && (
                            <Button
                                type="button"
                                variant="ghost"
                                disabled={busy}
                                onClick={() =>
                                    router.delete(destroy().url, options)
                                }
                            >
                                {t('Remove logo')}
                            </Button>
                        )}
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {t('PNG, JPG, WebP or SVG, up to 2 MB.')}
                    </p>
                    <InputError message={error} />
                </div>
            </div>
        </SettingsCard>
    );
}
