import { useEffect, useRef } from 'react';

/**
 * Runs `action` for one key anywhere on the page. It stays quiet while a dialog is
 * open, because that has its own keys, and letters typed into a field are just text.
 */
export function useShortcut(key: string, action: () => void): void {
    const latest = useRef(action);

    useEffect(() => {
        latest.current = action;
    });

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            const typing =
                event.target instanceof HTMLElement &&
                event.target.closest(
                    'input, textarea, select, [contenteditable]',
                ) !== null;

            if (
                event.key !== key ||
                event.repeat ||
                event.ctrlKey ||
                event.altKey ||
                event.metaKey ||
                (typing && key.length === 1) ||
                document.querySelector('[role=dialog], [role=alertdialog]')
            ) {
                return;
            }

            event.preventDefault();
            latest.current();
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, [key]);
}
