import { toast } from 'sonner';
import { HttpError, requestJson } from '@/lib/http';

export type Preferences = {
    theme: 'light' | 'dark' | 'system' | null;
    sound_enabled: boolean;
    sound_volume: number;
    bangla_digits: boolean;
};

/** Returns whether it was saved; a failure is shown as a toast. */
export async function savePreferences(
    changes: Partial<Preferences> & { locale?: string },
): Promise<boolean> {
    try {
        await requestJson('PATCH', '/settings/preferences', changes);

        return true;
    } catch (error) {
        toast.error(error instanceof HttpError ? error.message : String(error));

        return false;
    }
}
