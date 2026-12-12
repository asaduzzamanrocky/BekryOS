import { useRef } from 'react';

/**
 * Radix only returns focus to its own `Trigger`. These dialogs are opened from
 * state instead, so remember what was focused and go back to it on close.
 */
export function useReturnFocus() {
    const opener = useRef<Element | null>(null);

    return {
        onOpenAutoFocus: () => {
            opener.current = document.activeElement;
        },
        onCloseAutoFocus: (event: Event) => {
            event.preventDefault();

            if (
                opener.current instanceof HTMLElement &&
                opener.current.isConnected
            ) {
                opener.current.focus();
            } else if (document.activeElement === document.body) {
                // The opener can be gone, for example after deleting its row.
                document.querySelector<HTMLElement>('main h1')?.focus();
            }
        },
    };
}
