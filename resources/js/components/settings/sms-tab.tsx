import { useForm } from '@inertiajs/react';
import { MessageSquare, Send } from 'lucide-react';
import { useState } from 'react';
import { CheckRow } from '@/components/check-row';
import { EmptyState } from '@/components/empty-state';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import { NativeSelect } from '@/components/native-select';
import { Pagination } from '@/components/pagination';
import { RowActions } from '@/components/row-actions';
import { CredentialField } from '@/components/settings/credential-field';
import { SettingsCard } from '@/components/settings/settings-card';
import { StatusBadge } from '@/components/status-badge';
import { Textarea } from '@/components/textarea';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { displayDigits, t, toAsciiDigits } from '@/lib/i18n';
import { template as saveTemplate, test, update } from '@/routes/settings/sms';

type Driver = {
    value: string;
    label: string;
    available: boolean;
    saved: Record<string, string | null>;
};
type Template = {
    key: string;
    label: string;
    hint: string;
    placeholders: string[];
    enabled: boolean;
    en: string;
    bn: string;
};
type Log = {
    id: number;
    to: string;
    message: string;
    status: 'queued' | 'sent' | 'recorded' | 'failed';
    provider_response: string | null;
    cost: string | null;
    label: string;
    sent_at: string;
};

export type SmsData = {
    is_enabled: boolean;
    driver: string;
    sender_id: string | null;
    language: 'en' | 'bn';
    owner_phone: string | null;
    summary_time: string;
    timezone: string;
    drivers: Driver[];
    templates: Template[];
    logs: {
        data: Log[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
};

export function SmsTab({ data }: { data: SmsData }) {
    const templateDialog = useRecordDialog<Template>();
    const testDialog = useRecordDialog<null>();
    const { logs } = data;

    return (
        <>
            <ProviderForm data={data} onTest={() => testDialog.show(null)} />

            <SettingsCard
                title={t('Messages')}
                description={t(
                    'What each SMS says. Switch off the ones you do not want to send.',
                )}
            >
                <ul className="divide-y">
                    {data.templates.map((template) => (
                        <li
                            key={template.key}
                            className="flex items-center justify-between gap-3 px-5 py-3 sm:px-6"
                        >
                            <div className="space-y-1">
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {template.label}
                                    <StatusBadge
                                        status={
                                            template.enabled
                                                ? 'active'
                                                : 'inactive'
                                        }
                                    />
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    {template.hint}
                                </p>
                            </div>
                            <RowActions
                                name={template.label}
                                onEdit={() => templateDialog.show(template)}
                            />
                        </li>
                    ))}
                </ul>
            </SettingsCard>

            <SettingsCard
                title={t('SMS log')}
                description={t('Every SMS from your bakery, newest first.')}
            >
                {logs.data.length === 0 ? (
                    <div className="p-5">
                        <EmptyState
                            title={t('No SMS yet')}
                            description={t(
                                'Send a test SMS to see it listed here.',
                            )}
                            icon={MessageSquare}
                        />
                    </div>
                ) : (
                    <ul className="divide-y">
                        {logs.data.map((log) => (
                            <li
                                key={log.id}
                                className="space-y-1 px-5 py-3 text-sm sm:px-6"
                            >
                                <p className="flex flex-wrap items-center gap-2 font-medium">
                                    {log.label}
                                    <StatusBadge status={log.status} />
                                </p>
                                <p className="break-words">{log.message}</p>
                                <p className="break-words text-muted-foreground">
                                    +{displayDigits(log.to)} · {log.sent_at}
                                    {log.cost !== null &&
                                        ` · ${t('Cost: :cost', { cost: displayDigits(log.cost) })}`}
                                </p>
                                {log.status === 'failed' && (
                                    <p className="break-words text-destructive">
                                        {log.provider_response}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination
                    links={logs.links}
                    currentPage={logs.current_page}
                    lastPage={logs.last_page}
                />
            </SettingsCard>

            {templateDialog.record && (
                <TemplateModal
                    key={`template-${templateDialog.key}`}
                    open={templateDialog.open}
                    template={templateDialog.record}
                    onClose={templateDialog.close}
                />
            )}
            <TestModal
                key={`test-${testDialog.key}`}
                open={testDialog.open}
                driver={data.drivers.find(
                    ({ value }) => value === data.driver,
                )!}
                defaultPhone={data.owner_phone}
                onClose={testDialog.close}
            />
        </>
    );
}

function ProviderForm({ data, onTest }: { data: SmsData; onTest: () => void }) {
    const form = useForm({
        is_enabled: data.is_enabled,
        driver: data.driver,
        credentials: { api_key: '' },
        sender_id: data.sender_id ?? '',
        language: data.language,
        owner_phone: data.owner_phone ? `+${data.owner_phone}` : '',
        summary_time: data.summary_time,
    });
    // Counts saves, so the key field goes back to "saved" after each one.
    const [saves, setSaves] = useState(0);
    const driver = data.drivers.find(({ value }) => value === form.data.driver);
    const errors = form.errors as Record<string, string | undefined>;

    return (
        <SettingsCard
            title={t('SMS provider')}
            description={t('One SMS account for the whole bakery.')}
            action={
                <Button type="button" variant="outline" onClick={onTest}>
                    <Send aria-hidden="true" />
                    {t('Send test SMS')}
                </Button>
            }
            processing={form.processing}
            onSubmit={() =>
                form.submit(update(), {
                    preserveScroll: true,
                    onSuccess: () => {
                        form.setData('credentials', { api_key: '' });
                        setSaves((count) => count + 1);
                    },
                })
            }
        >
            <CheckRow
                id="sms-enabled"
                checked={form.data.is_enabled}
                onChange={(checked) => form.setData('is_enabled', checked)}
                hint={t('When off, only test messages are sent.')}
            >
                {t('Send SMS automatically')}
            </CheckRow>
            <FormField
                id="sms-driver"
                label={t('Provider')}
                error={errors.driver}
                className="max-w-sm"
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={form.data.driver}
                        onChange={(event) =>
                            form.setData('driver', event.target.value)
                        }
                    >
                        {data.drivers.map(({ value, label, available }) => (
                            <option
                                key={value}
                                value={value}
                                disabled={!available}
                            >
                                {available
                                    ? label
                                    : t(':name (coming soon)', { name: label })}
                            </option>
                        ))}
                    </NativeSelect>
                )}
            </FormField>
            {driver && 'api_key' in driver.saved && (
                <div className="max-w-sm space-y-5">
                    <CredentialField
                        key={saves}
                        id="sms-api-key"
                        label={t('API key')}
                        saved={driver.saved.api_key}
                        value={form.data.credentials.api_key}
                        error={errors['credentials.api_key']}
                        onChange={(api_key) =>
                            form.setData('credentials', { api_key })
                        }
                    />
                    <FormField
                        id="sms-sender"
                        label={t('Sender ID')}
                        error={errors.sender_id}
                    >
                        {(field) => (
                            <Input
                                {...field}
                                autoComplete="off"
                                maxLength={20}
                                value={form.data.sender_id}
                                onChange={(event) =>
                                    form.setData(
                                        'sender_id',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                        )}
                    </FormField>
                </div>
            )}
            <FormField
                id="sms-language"
                label={t('Message language')}
                error={errors.language}
                className="max-w-sm"
            >
                {(field) => (
                    <NativeSelect
                        {...field}
                        value={form.data.language}
                        onChange={(event) =>
                            form.setData(
                                'language',
                                event.target.value as SmsData['language'],
                            )
                        }
                    >
                        <option value="en">English</option>
                        <option value="bn">বাংলা</option>
                    </NativeSelect>
                )}
            </FormField>
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id="sms-owner-phone"
                    label={t('Owner’s phone for the daily summary')}
                    error={errors.owner_phone}
                >
                    {(field) => (
                        <Input
                            {...field}
                            type="tel"
                            autoComplete="off"
                            placeholder="01XXXXXXXXX"
                            maxLength={30}
                            value={form.data.owner_phone}
                            onChange={(event) =>
                                form.setData(
                                    'owner_phone',
                                    toAsciiDigits(event.target.value),
                                )
                            }
                        />
                    )}
                </FormField>
                <FormField
                    id="sms-summary-time"
                    label={t('Send the summary at')}
                    error={errors.summary_time}
                >
                    {(field) => (
                        <Input
                            {...field}
                            type="time"
                            value={form.data.summary_time}
                            onChange={(event) =>
                                form.setData('summary_time', event.target.value)
                            }
                            required
                        />
                    )}
                </FormField>
            </div>
        </SettingsCard>
    );
}

/** How many SMS a text is charged as. One Bangla letter makes every part shorter. */
function smsParts(text: string): number {
    const [single, joined] = /[^\n\r -~]/.test(text) ? [70, 67] : [160, 153];

    return text.length <= single ? 1 : Math.ceil(text.length / joined);
}

function TemplateModal({
    open,
    template,
    onClose,
}: {
    open: boolean;
    template: Template;
    onClose: () => void;
}) {
    const form = useForm({
        enabled: template.enabled,
        en: template.en,
        bn: template.bn,
    });

    return (
        <FormModal
            open={open}
            title={template.label}
            description={template.hint}
            submitLabel={t('Save changes')}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={() =>
                form.submit(saveTemplate(template.key), {
                    preserveScroll: true,
                    onSuccess: onClose,
                })
            }
            onClose={onClose}
        >
            <CheckRow
                id="template-enabled"
                checked={form.data.enabled}
                onChange={(checked) => form.setData('enabled', checked)}
            >
                {t('Send this message')}
            </CheckRow>
            <div className="space-y-2 text-sm">
                <p>{t('These are filled in for you:')}</p>
                <ul className="flex flex-wrap gap-2">
                    {template.placeholders.map((name) => (
                        <li
                            key={name}
                            className="rounded-md bg-muted px-2 py-1 font-mono text-xs"
                        >
                            {`{${name}}`}
                        </li>
                    ))}
                </ul>
            </div>
            {(['en', 'bn'] as const).map((language) => (
                <FormField
                    key={language}
                    id={`template-${language}`}
                    label={language === 'en' ? 'English' : 'বাংলা'}
                    error={form.errors[language]}
                >
                    {(field) => (
                        <>
                            <Textarea
                                {...field}
                                lang={language}
                                rows={4}
                                maxLength={500}
                                value={form.data[language]}
                                onChange={(event) =>
                                    form.setData(language, event.target.value)
                                }
                                required
                            />
                            <p className="text-sm text-muted-foreground">
                                {t(
                                    'About :count SMS each time, depending on what is filled in.',
                                    {
                                        count: displayDigits(
                                            smsParts(form.data[language]),
                                        ),
                                    },
                                )}
                            </p>
                        </>
                    )}
                </FormField>
            ))}
        </FormModal>
    );
}

function TestModal({
    open,
    driver,
    defaultPhone,
    onClose,
}: {
    open: boolean;
    driver: Driver;
    defaultPhone: string | null;
    onClose: () => void;
}) {
    const form = useForm({ phone: defaultPhone ? `+${defaultPhone}` : '' });

    return (
        <FormModal
            open={open}
            title={t('Send test SMS')}
            description={t('Uses the saved provider: :name.', {
                name: driver.label,
            })}
            submitLabel={t('Send test SMS')}
            isDirty={false}
            processing={form.processing}
            onSubmit={() =>
                form.submit(test(), {
                    preserveScroll: true,
                    onSuccess: onClose,
                })
            }
            onClose={onClose}
        >
            <FormField
                id="test-phone"
                label={t('Phone number')}
                error={form.errors.phone}
            >
                {(field) => (
                    <Input
                        {...field}
                        type="tel"
                        autoComplete="off"
                        placeholder="01XXXXXXXXX"
                        maxLength={30}
                        value={form.data.phone}
                        onChange={(event) =>
                            form.setData(
                                'phone',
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
