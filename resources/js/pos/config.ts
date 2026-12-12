import type { Preferences } from '@/lib/preferences';

type PosConfig = {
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
