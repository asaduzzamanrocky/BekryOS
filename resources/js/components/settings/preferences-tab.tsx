import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AppearanceTabs from '@/components/appearance-tabs';
import { CheckRow } from '@/components/check-row';
import { LanguageSwitcher } from '@/components/language-switcher';
import { ApprovalPinCard } from '@/components/settings/approval-pin-card';
import { SettingsCard } from '@/components/settings/settings-card';
import { Label } from '@/components/ui/label';
import { displayDigits, t } from '@/lib/i18n';
import { savePreferences } from '@/lib/preferences';
import type { Preferences } from '@/lib/preferences';

/** Null for people who never approve anything. */
export type PreferencesData = { has_approval_pin: boolean | null };

/** Each change saves straight away, so there is no save button. */
export function PreferencesTab({ data }: { data: PreferencesData }) {
    const saved = usePage().props.preferences;
    const [values, setValues] = useState({
        sound_enabled: saved?.sound_enabled ?? true,
        sound_volume: saved?.sound_volume ?? 40,
        bangla_digits: saved?.bangla_digits ?? false,
    });

    async function save(changes: Partial<Preferences>) {
        const previous = values;
        setValues((current) => ({ ...current, ...changes }));

        if (await savePreferences(changes)) {
            router.reload({ only: ['preferences'] });
        } else {
            setValues(previous);
        }
    }

    async function saveDigits(bangla_digits: boolean) {
        setValues((current) => ({ ...current, bangla_digits }));

        // Numbers everywhere change with this, so start the page again.
        if (await savePreferences({ bangla_digits })) {
            window.location.reload();
        } else {
            setValues((current) => ({
                ...current,
                bangla_digits: !bangla_digits,
            }));
        }
    }

    const saveVolume = () => void save({ sound_volume: values.sound_volume });

    return (
        <>
            <SettingsCard
                title={t('Preferences')}
                description={t('These apply to you only, on every device.')}
            >
                <div className="space-y-6 p-5 sm:p-6">
                    <div className="space-y-2">
                        <p className="text-sm font-medium">{t('Language')}</p>
                        <LanguageSwitcher />
                    </div>
                    <div className="space-y-2">
                        <p className="text-sm font-medium">{t('Theme')}</p>
                        <AppearanceTabs />
                    </div>
                    <div className="space-y-2">
                        <CheckRow
                            id="sound-enabled"
                            checked={values.sound_enabled}
                            onChange={(sound_enabled) =>
                                void save({ sound_enabled })
                            }
                            hint={t('Menu clicks and completed sales.')}
                        >
                            {t('Play sounds')}
                        </CheckRow>
                        {values.sound_enabled && (
                            <div className="flex max-w-sm items-center gap-3 pl-7">
                                <Label htmlFor="sound-volume">
                                    {t('Volume')}
                                </Label>
                                <input
                                    id="sound-volume"
                                    type="range"
                                    min={0}
                                    max={100}
                                    step={5}
                                    value={values.sound_volume}
                                    onChange={(event) =>
                                        setValues({
                                            ...values,
                                            sound_volume: Number(
                                                event.target.value,
                                            ),
                                        })
                                    }
                                    onPointerUp={saveVolume}
                                    onKeyUp={saveVolume}
                                    className="h-11 min-w-0 flex-1 accent-primary"
                                />
                                <span className="w-12 text-right text-sm tabular-nums">
                                    {displayDigits(values.sound_volume)}%
                                </span>
                            </div>
                        )}
                    </div>
                    <CheckRow
                        id="bangla-digits"
                        checked={values.bangla_digits}
                        onChange={(checked) => void saveDigits(checked)}
                        hint={t('Used when the language is Bangla.')}
                    >
                        {t('Show numbers in Bangla digits (০১২৩)')}
                    </CheckRow>
                </div>
            </SettingsCard>
            {data.has_approval_pin !== null && (
                <ApprovalPinCard hasPin={data.has_approval_pin} />
            )}
        </>
    );
}
