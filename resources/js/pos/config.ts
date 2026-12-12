import { configureI18n } from '@/lib/i18n';
import type { Locale } from '@/lib/i18n';
import type { Preferences } from '@/lib/preferences';
import { configureSound } from '@/lib/sound';

type PosConfig = {
    locale: Locale;
    banglaDigits: boolean;
    translations: Record<string, string>;
    user: { id: number; name: string };
    bakery: { name: string | null; logo: string | null; initials: string };
    /** Whether this person may leave the POS for the office pages. */
    canOpenOffice: boolean;
    preferences: Preferences;
};

/** Written into the page by the server, see `pos.blade.php`. */
export const posConfig = JSON.parse(
    document.getElementById('pos-config')?.textContent ?? '{}',
) as PosConfig;

configureSound({
    enabled: posConfig.preferences.sound_enabled,
    volume: posConfig.preferences.sound_volume,
});

configureI18n({
    locale: posConfig.locale,
    messages: posConfig.translations,
    banglaDigits: posConfig.banglaDigits,
});
