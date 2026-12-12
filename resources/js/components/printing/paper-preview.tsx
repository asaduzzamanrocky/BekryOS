import { useLayoutEffect, useRef, useState } from 'react';
import { ReceiptPaper } from '@/components/printing/receipt-paper';
import type { PrintJob } from '@/lib/print/types';

/** The paper at its real size, or smaller when there is no room for it. */
export function PaperPreview({
    job,
    copyMark,
}: {
    job: PrintJob;
    copyMark?: string;
}) {
    const frame = useRef<HTMLDivElement>(null);
    const content = useRef<HTMLDivElement>(null);
    const [size, setSize] = useState({ scale: 1, height: 0, width: 0 });

    useLayoutEffect(() => {
        const outer = frame.current;
        const inner = content.current;

        if (!outer || !inner) {
            return;
        }

        const measure = () => {
            const scale = Math.min(1, outer.clientWidth / inner.offsetWidth);
            setSize({
                scale,
                height: inner.offsetHeight * scale,
                width: inner.offsetWidth * scale,
            });
        };
        const observer = new ResizeObserver(measure);
        observer.observe(outer);
        observer.observe(inner);
        measure();

        return () => observer.disconnect();
    }, []);

    return (
        <div ref={frame} className="w-full">
            <div
                className="mx-auto"
                style={{
                    height: size.height || undefined,
                    width: size.width || undefined,
                }}
            >
                <div
                    ref={content}
                    className="w-max origin-top-left"
                    style={{ transform: `scale(${size.scale})` }}
                >
                    <ReceiptPaper {...job} copyMark={copyMark} />
                </div>
            </div>
        </div>
    );
}
