import { Keyboard } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useReturnFocus } from '@/hooks/use-return-focus';
import { useShortcut } from '@/hooks/use-shortcut';
import { t } from '@/lib/i18n';

/** The button is for screens with a keyboard, so phones do not get it. */
export function ShortcutsHelp() {
    const [open, setOpen] = useState(false);
    const returnFocus = useReturnFocus();

    useShortcut('?', () => setOpen(true));
    useShortcut('/', () => document.getElementById('pos-search')?.focus());
    // Already here. Without this the browser would use F2 for something else.
    useShortcut('F2', () => undefined);

    const shortcuts = [
        ['F2', t('Open the POS from any page')],
        ['/', t('Search products')],
        ['F9', t('Pay')],
        ['Esc', t('Close the open window')],
        ['?', t('Show this help')],
    ];

    return (
        <>
            <Tooltip>
                <TooltipTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={t('Keyboard shortcuts')}
                        onClick={() => setOpen(true)}
                        className="size-11 max-lg:hidden"
                    >
                        <Keyboard aria-hidden="true" />
                    </Button>
                </TooltipTrigger>
                <TooltipContent>{t('Keyboard shortcuts')} (?)</TooltipContent>
            </Tooltip>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    className="rounded-2xl bg-card sm:max-w-md"
                    {...returnFocus}
                >
                    <DialogTitle>{t('Keyboard shortcuts')}</DialogTitle>
                    <DialogDescription>
                        {t('Work faster at the counter without the mouse.')}
                    </DialogDescription>
                    <dl className="divide-y">
                        {shortcuts.map(([key, label]) => (
                            <div
                                key={key}
                                className="flex items-center justify-between gap-4 py-2.5"
                            >
                                <dt>{label}</dt>
                                <dd>
                                    <kbd className="inline-block min-w-10 rounded-md border bg-muted px-2 py-1 text-center font-sans text-sm font-semibold">
                                        {key}
                                    </kbd>
                                </dd>
                            </div>
                        ))}
                    </dl>
                </DialogContent>
            </Dialog>
        </>
    );
}
