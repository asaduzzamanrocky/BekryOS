import { History, ReceiptText, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PrintDialog } from '@/components/printing/print-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { useReturnFocus } from '@/hooks/use-return-focus';
import { HttpError, requestJson } from '@/lib/http';
import { displayDigits, t, toAsciiDigits } from '@/lib/i18n';

type RecentSale = {
    uuid: string;
    invoice_no: string;
    sold_at: string;
    items_count: number;
    total_paisa: number;
    method: string | null;
};

export function RecentSales({ currencyCode }: { currencyCode: string }) {
    const [open, setOpen] = useState(false);
    const receipt = useRecordDialog<RecentSale>();
    const returnFocus = useReturnFocus();

    return (
        <>
            <Button
                variant="outline"
                className="min-h-12 max-xl:px-3"
                title={t('Recent sales')}
                onClick={() => setOpen(true)}
            >
                <History aria-hidden="true" />
                <span className="max-xl:sr-only">{t('Recent sales')}</span>
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    className="flex max-h-[90dvh] flex-col gap-0 rounded-2xl bg-card p-0 sm:max-w-xl"
                    {...returnFocus}
                >
                    <div className="space-y-1 border-b px-5 py-4 pr-14">
                        <DialogTitle className="text-lg">
                            {t('Recent sales')}
                        </DialogTitle>
                        <DialogDescription>
                            {t('Open a sale to see or reprint its receipt.')}
                        </DialogDescription>
                    </div>
                    <SalesList
                        currencyCode={currencyCode}
                        onChoose={receipt.show}
                    />
                </DialogContent>
            </Dialog>
            {receipt.record && (
                <PrintDialog
                    key={receipt.key}
                    open={receipt.open}
                    title={receipt.record.invoice_no}
                    description={receipt.record.sold_at}
                    url={`/pos/receipt/${receipt.record.uuid}`}
                    onClose={receipt.close}
                />
            )}
        </>
    );
}

function SalesList({
    currencyCode,
    onChoose,
}: {
    currencyCode: string;
    onChoose: (sale: RecentSale) => void;
}) {
    const [search, setSearch] = useState('');
    const [sales, setSales] = useState<RecentSale[] | null>(null);
    const [error, setError] = useState<string>();

    useEffect(() => {
        const controller = new AbortController();
        const timer = setTimeout(
            () => {
                const query = new URLSearchParams({
                    search: toAsciiDigits(search).trim(),
                });

                requestJson(
                    'GET',
                    `/api/v1/pos/sales?${query}`,
                    undefined,
                    controller.signal,
                ).then(
                    (data) => {
                        setSales((data as { sales: RecentSale[] }).sales);
                        setError(undefined);
                    },
                    (failure: unknown) => {
                        if (!controller.signal.aborted) {
                            setError(
                                failure instanceof HttpError
                                    ? failure.message
                                    : t(
                                          'Something went wrong. Please try again.',
                                      ),
                            );
                        }
                    },
                );
            },
            search === '' ? 0 : 250,
        );

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [search]);

    return (
        <>
            <div className="relative border-b p-4">
                <Search
                    aria-hidden="true"
                    className="absolute top-1/2 left-7 size-5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    type="search"
                    aria-label={t('Search by invoice number')}
                    placeholder={t('Search by invoice number')}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    className="h-12 pl-11"
                />
            </div>
            <div className="min-h-40 flex-1 overflow-y-auto">
                {error ? (
                    <p role="alert" className="p-8 text-center text-sm">
                        {error}
                    </p>
                ) : sales === null ? (
                    <p
                        role="status"
                        className="flex items-center justify-center gap-2 p-10 text-sm text-muted-foreground"
                    >
                        <Spinner /> {t('Loading…')}
                    </p>
                ) : sales.length === 0 ? (
                    <div className="p-4">
                        <EmptyState
                            title={t('No sales found')}
                            description={t(
                                'Finished sales appear here right away.',
                            )}
                            icon={ReceiptText}
                        />
                    </div>
                ) : (
                    <ul className="divide-y">
                        {sales.map((sale) => (
                            <li key={sale.uuid}>
                                <button
                                    type="button"
                                    onClick={() => onChoose(sale)}
                                    className="flex min-h-16 w-full items-center justify-between gap-4 px-5 py-3 text-left outline-none hover:bg-accent hover:text-accent-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset"
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate font-medium">
                                            {sale.invoice_no}
                                        </span>
                                        <span className="block text-sm text-muted-foreground">
                                            {[
                                                sale.sold_at,
                                                sale.items_count === 1
                                                    ? t('1 item')
                                                    : t(':count items', {
                                                          count: displayDigits(
                                                              sale.items_count,
                                                          ),
                                                      }),
                                                sale.method,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </span>
                                    <span className="font-semibold">
                                        <MoneyText
                                            amountPaisa={sale.total_paisa}
                                            currencyCode={currencyCode}
                                        />
                                    </span>
                                </button>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}
