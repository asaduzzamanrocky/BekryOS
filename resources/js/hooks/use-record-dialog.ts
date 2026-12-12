import { useState } from 'react';

/**
 * State for a dialog that adds a record (`null`) or edits an existing one. The
 * key changes on every opening so that the form inside always starts fresh,
 * while the record stays in place during the closing animation.
 */
export function useRecordDialog<T>() {
    const [state, setState] = useState<{
        key: number;
        open: boolean;
        record: T | null;
    }>({ key: 0, open: false, record: null });

    return {
        ...state,
        show: (record: T | null) =>
            setState((current) => ({
                key: current.key + 1,
                open: true,
                record,
            })),
        close: () => setState((current) => ({ ...current, open: false })),
    };
}
