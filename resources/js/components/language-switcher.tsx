import { useState } from 'react';
import { toast } from 'sonner';
import { HttpError, requestJson } from '@/lib/http';
import { currentLocale, t } from '@/lib/i18n';
import type { Locale } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const LANGUAGES: { value: Locale; label: string; short: string }[] = [
    { value: 'en', label: 'English', short: 'EN' },
    { value: 'bn', label: 'বাংলা', short: 'বাং' },
];

/** Every text on the page changes, so the page starts again in the new language. */
export function LanguageSwitcher({ compact = false }: { compact?: boolean }) {
    const [saving, setSaving] = useState(false);
    const active = currentLocale();

    async function choose(locale: Locale) {
        if (locale === active) {
            return;
        }

        setSaving(true);

        try {
            await requestJson('PUT', '/language', { locale });
            window.location.reload();
        } catch (error) {
            setSaving(false);
            toast.error(
                error instanceof HttpError ? error.message : String(error),
            );
        }
    }

    const other = LANGUAGES.find(({ value }) => value !== active)!;

    return (
        <>
            {compact && (
                <button
                    type="button"
                    lang={other.value}
                    aria-label={other.label}
                    disabled={saving}
                    onClick={() => void choose(other.value)}
                    className="size-11 shrink-0 rounded-md text-sm font-semibold hover:bg-accent hover:text-accent-foreground focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none xl:hidden"
                >
                    {other.short}
                </button>
            )}
            <div
                role="group"
                aria-label={t('Language')}
                className={cn(
                    'inline-flex shrink-0 gap-1 rounded-lg bg-muted p-1',
                    compact && 'max-xl:hidden',
                )}
            >
                {LANGUAGES.map(({ value, label, short }) => (
                    <button
                        key={value}
                        type="button"
                        lang={value}
                        aria-label={label}
                        aria-pressed={value === active}
                        disabled={saving}
                        onClick={() => void choose(value)}
                        className={cn(
                            'min-h-11 min-w-11 rounded-md text-sm font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:outline-none',
                            compact ? 'px-2' : 'px-4',
                            value === active
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {compact ? short : label}
                    </button>
                ))}
            </div>
        </>
    );
}
