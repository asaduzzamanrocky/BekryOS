import { Head } from '@inertiajs/react';
import { ArrowLeft, Printer } from 'lucide-react';
import { PaperPreview } from '@/components/printing/paper-preview';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { printJob } from '@/lib/print/print';
import type { PrintJob } from '@/lib/print/types';

/** One receipt or report on a page of its own. */
export default function Print({
    document,
    paper,
    back,
}: PrintJob & { back: string }) {
    return (
        <main className="min-h-screen bg-muted p-4">
            <Head title={document.title} />
            <h1 className="sr-only">{document.title}</h1>
            <div className="flex justify-center gap-3 pb-5">
                <Button asChild variant="outline" className="min-h-12">
                    <a href={back}>
                        <ArrowLeft aria-hidden="true" />
                        {t('Back')}
                    </a>
                </Button>
                <Button
                    className="min-h-12"
                    onClick={() => void printJob({ document, paper })}
                >
                    <Printer aria-hidden="true" />
                    {t('Print')}
                </Button>
            </div>
            <PaperPreview job={{ document, paper }} />
        </main>
    );
}
