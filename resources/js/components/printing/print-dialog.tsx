import { Printer } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { PaperPreview } from '@/components/printing/paper-preview';
import { ReceiptPrinter } from '@/components/printing/receipt-printer';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useMediaQuery } from '@/hooks/use-media-query';
import { useReturnFocus } from '@/hooks/use-return-focus';
import { HttpError, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';
import { printJob } from '@/lib/print/print';
import type { PrintJob } from '@/lib/print/types';

type PrintDialogProps = {
    open: boolean;
    title: string;
    description?: ReactNode;
    /** Where to load it from, when it is not at hand yet. */
    url: string;
    initial?: PrintJob | null;
    /** A finished sale prints for the first time. Anything opened later is a copy. */
    fresh?: boolean;
    /** Reports are not marked as a copy. */
    marksCopies?: boolean;
    /** More to do with this receipt, under the preview. */
    children?: ReactNode;
    /** Buttons beside Print. */
    actions?: ReactNode;
    onClose: () => void;
    onCloseAutoFocus?: (event: Event) => void;
};

/** Shows a receipt exactly as it will be printed. Give it a new `key` for each receipt. */
export function PrintDialog({
    open,
    title,
    description,
    url,
    initial = null,
    fresh = false,
    marksCopies = true,
    children,
    actions,
    onClose,
    onCloseAutoFocus,
}: PrintDialogProps) {
    const still = useMediaQuery('(prefers-reduced-motion: reduce)');
    const returnFocus = useReturnFocus();
    const [job, setJob] = useState(initial);
    const [error, setError] = useState<string>();
    const [arrived, setArrived] = useState(!fresh);
    const [printed, setPrinted] = useState(!fresh);
    const autoPrinted = useRef(false);
    const printing = !arrived && !still;
    const copyMark = printed && marksCopies ? t('COPY') : undefined;

    useEffect(() => {
        if (!open || job) {
            return;
        }

        const controller = new AbortController();

        requestJson('GET', url, undefined, controller.signal).then(
            (data) => setJob(data as PrintJob),
            (failure: unknown) => {
                if (!controller.signal.aborted) {
                    setError(
                        failure instanceof HttpError
                            ? failure.message
                            : t('Something went wrong. Please try again.'),
                    );
                }
            },
        );

        return () => controller.abort();
    }, [open, job, url]);

    const print = useCallback(
        (current: PrintJob) => {
            setArrived(true);
            void printJob(current, copyMark).then(() => setPrinted(true));
        },
        [copyMark],
    );

    useEffect(() => {
        if (
            open &&
            fresh &&
            job?.paper.auto_print &&
            !printing &&
            !autoPrinted.current
        ) {
            autoPrinted.current = true;
            print(job);
        }
    }, [open, fresh, job, printing, print]);

    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent
                className="flex max-h-[94dvh] flex-col gap-0 rounded-2xl bg-card p-0 sm:max-w-lg"
                {...returnFocus}
                {...(onCloseAutoFocus && { onCloseAutoFocus })}
            >
                <div className="space-y-1 border-b px-5 py-4 pr-14">
                    <DialogTitle className="text-lg">{title}</DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </div>
                <div
                    role="region"
                    tabIndex={0}
                    aria-label={t('Receipt preview')}
                    className="min-h-0 flex-1 overflow-x-hidden overflow-y-auto bg-muted p-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset"
                >
                    {error ? (
                        <p role="alert" className="py-10 text-center text-sm">
                            {error}
                        </p>
                    ) : !job ? (
                        <p
                            role="status"
                            className="flex items-center justify-center gap-2 py-16 text-sm text-muted-foreground"
                        >
                            <Spinner /> {t('Loading…')}
                        </p>
                    ) : fresh ? (
                        <ReceiptPrinter
                            job={job}
                            copyMark={copyMark}
                            printing={printing}
                            onPrinted={() => setArrived(true)}
                        />
                    ) : (
                        <PaperPreview job={job} copyMark={copyMark} />
                    )}
                </div>
                <div className="space-y-3 border-t px-5 py-4">
                    {children}
                    <div className="flex flex-wrap gap-3 *:min-h-12 *:flex-1">
                        {actions}
                        <Button
                            variant={fresh ? 'outline' : 'default'}
                            disabled={!job}
                            onClick={() => job && print(job)}
                        >
                            <Printer aria-hidden="true" />
                            {copyMark ? t('Reprint') : t('Print')}
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
