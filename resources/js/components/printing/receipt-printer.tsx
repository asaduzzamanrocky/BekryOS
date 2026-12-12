import { useEffect, useLayoutEffect, useRef } from 'react';
import type { CSSProperties } from 'react';
import { PaperPreview } from '@/components/printing/paper-preview';
import { t } from '@/lib/i18n';
import { isSheet } from '@/lib/print/types';
import type { PrintJob } from '@/lib/print/types';
import { cn } from '@/lib/utils';

const FEED_MS = 1500;

/** A small till printer. While `printing`, the paper comes out of its slot line by line. */
export function ReceiptPrinter({
    job,
    copyMark,
    printing,
    onPrinted,
}: {
    job: PrintJob;
    copyMark?: string;
    printing: boolean;
    onPrinted: () => void;
}) {
    const paper = useRef<HTMLDivElement>(null);
    const finished = useRef(onPrinted);

    useEffect(() => {
        finished.current = onPrinted;
    });

    useLayoutEffect(() => {
        if (!printing) {
            return;
        }

        const lines = [
            ...(paper.current?.querySelectorAll<HTMLElement>('.paper-line') ??
                []),
        ];
        // The end of the receipt leaves the printer first, so it appears first.
        lines.forEach((line, index) =>
            line.style.setProperty(
                '--line',
                String((lines.length - 1 - index) / lines.length),
            ),
        );

        const timer = setTimeout(() => finished.current(), FEED_MS + 100);

        return () => clearTimeout(timer);
    }, [printing]);

    return (
        // A click anywhere skips the animation; the buttons below work meanwhile too.
        <div onClick={() => printing && onPrinted()}>
            <div
                aria-hidden="true"
                className={cn(
                    'relative z-10 mx-auto h-16 max-w-[380px] rounded-t-2xl rounded-b-lg bg-linear-to-b from-[#6b4532] to-[#3f271a] shadow-lg',
                    isSheet(job.paper) && 'max-w-none',
                    printing && 'printer-busy',
                )}
            >
                <span className="absolute inset-x-6 top-2 h-1 rounded-full bg-white/15" />
                <span className="absolute top-5 left-5 h-1.5 w-12 rounded-full bg-white/20" />
                <span
                    className={cn(
                        'absolute top-5 right-5 size-2 rounded-full',
                        printing
                            ? 'animate-pulse bg-amber-300'
                            : 'bg-emerald-400',
                    )}
                />
                <span className="absolute inset-x-3 bottom-2 h-2.5 rounded-full bg-black/75 shadow-[inset_0_2px_3px_rgb(0_0_0/0.9)]" />
            </div>
            <div className="-mt-3 overflow-hidden px-5 pb-3">
                <div
                    ref={paper}
                    className={cn(printing && 'receipt-feed')}
                    style={{ '--feed': `${FEED_MS}ms` } as CSSProperties}
                >
                    <div className="relative mx-auto w-full pt-3 drop-shadow-md">
                        <PaperPreview job={job} copyMark={copyMark} />
                    </div>
                </div>
            </div>
            {printing && (
                <p className="sr-only" role="status">
                    {t('Printing the receipt…')}
                </p>
            )}
        </div>
    );
}
