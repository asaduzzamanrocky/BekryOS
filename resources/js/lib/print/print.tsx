import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { ReceiptPaper } from '@/components/printing/receipt-paper';
import { isSheet } from '@/lib/print/types';
import type { Paper, PrintJob } from '@/lib/print/types';

const PX_PER_MM = 96 / 25.4;

/**
 * The page the browser is asked for. CSS has no "80mm wide and as long as needed", so
 * for a roll the length is measured from the finished receipt.
 */
export function pageRule(paper: Paper, heightPx: number): string {
    if (isSheet(paper)) {
        return `@page { size: ${paper.size} portrait; margin: ${paper.margin}mm; }`;
    }

    // A millimetre to spare, so rounding never starts a second, empty page.
    const height = paper.height ?? Math.ceil(heightPx / PX_PER_MM) + 1;

    return `@page { size: ${paper.width}mm ${height}mm; margin: 0; }`;
}

/** Opens the browser's print window with nothing on the page but these receipts. */
export async function printJob(
    { document: content, paper }: PrintJob,
    copyMark?: string,
): Promise<void> {
    document.getElementById('print-root')?.remove();

    const container = document.createElement('div');
    container.id = 'print-root';
    document.body.append(container);

    const root = createRoot(container);
    flushSync(() =>
        root.render(
            Array.from({ length: paper.copies }, (_, index) => (
                <ReceiptPaper
                    key={index}
                    document={content}
                    paper={paper}
                    copyMark={copyMark}
                />
            )),
        ),
    );

    await Promise.all([
        document.fonts.ready,
        ...[...container.querySelectorAll('img')].map((image) =>
            image.decode().catch(() => undefined),
        ),
    ]);

    const style = document.createElement('style');
    style.textContent = pageRule(
        paper,
        container.firstElementChild?.getBoundingClientRect().height ?? 0,
    );
    document.head.append(style);

    const title = document.title;
    const first = content.sections[0];
    const number = first?.type === 'rows' ? first.rows[0]?.value : '';
    // Becomes the file name when someone saves it as a PDF.
    document.title = [content.title, number].filter(Boolean).join(' ');
    document.documentElement.dataset.printing = '';

    await new Promise<void>((resolve) => {
        window.addEventListener('afterprint', () => resolve(), { once: true });
        window.print();
    });

    delete document.documentElement.dataset.printing;
    document.title = title;
    style.remove();
    root.unmount();
    container.remove();
}
