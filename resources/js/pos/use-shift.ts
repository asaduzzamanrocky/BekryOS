import { useCallback, useEffect, useState } from 'react';
import type { ShiftSummaryData } from '@/components/cash/shift-summary';
import { HttpError, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';

export type ShiftState = {
    /** The signed-in person's own open shift. */
    shift: {
        id: number;
        register: string;
        opened_at: string;
        summary: ShiftSummaryData;
    } | null;
    registers: { id: number; name: string; in_use_by: string | null }[];
    /** Above this a manager's PIN is needed. Null for managers. */
    cash_out_limit_paisa: number | null;
    approvers: { id: number; name: string }[];
};

export function useShift() {
    const [state, setState] = useState<ShiftState | null>(null);
    const [error, setError] = useState<string | null>(null);

    const reload = useCallback(async () => {
        try {
            setState(
                (await requestJson('GET', '/api/v1/pos/shift')) as ShiftState,
            );
        } catch (failure) {
            setError(
                failure instanceof HttpError
                    ? failure.message
                    : t('Something went wrong. Please try again.'),
            );
        }
    }, []);

    useEffect(() => {
        // eslint-disable-next-line react-hooks/set-state-in-effect -- set after the request
        void reload();
    }, [reload]);

    return { state, error, reload };
}

/** Field errors of a rejected request, with anything else under `form`. */
export function formErrors(error: unknown): Record<string, string> {
    if (!(error instanceof HttpError)) {
        return { form: String(error) };
    }

    const fields = error.fieldErrors();

    return Object.keys(fields).length > 0 ? fields : { form: error.message };
}
