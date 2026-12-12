import { Printer } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { CashDifference } from '@/components/cash/cash-field';
import { ExpectedCash, SalesByMethod } from '@/components/cash/shift-summary';
import type { ShiftSummaryData } from '@/components/cash/shift-summary';
import { MoneyText } from '@/components/money-text';
import { PrintButton } from '@/components/printing/print-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useReturnFocus } from '@/hooks/use-return-focus';
import { HttpError, requestJson } from '@/lib/http';
import { t } from '@/lib/i18n';

type ShiftDetails = {
    id: number;
    branch: string;
    register: string;
    cashier: string;
    opened_at: string;
    closed_at: string | null;
    closed_by: string | null;
    approved_by: string | null;
    notes: string | null;
    status: 'open' | 'closed';
    counted_paisa: number | null;
    difference_paisa: number | null;
    can_approve: boolean;
    summary: ShiftSummaryData;
    movements: {
        id: number;
        time: string;
        type: string;
        amount_paisa: number;
        reason: string | null;
        by: string;
        approved_by: string | null;
    }[];
};

type ShiftDetailsModalProps = {
    open: boolean;
    shiftId: number;
    currencyCode: string;
    onClose: () => void;
    onCloseShift: () => void;
    onApproved: () => void;
};

const message = (error: unknown) =>
    error instanceof HttpError ? error.message : String(error);

export function ShiftDetailsModal({
    open,
    shiftId,
    currencyCode,
    onClose,
    onCloseShift,
    onApproved,
}: ShiftDetailsModalProps) {
    const returnFocus = useReturnFocus();
    const [details, setDetails] = useState<ShiftDetails | null>(null);
    const [approving, setApproving] = useState(false);

    useEffect(() => {
        if (!open) {
            return;
        }

        const controller = new AbortController();

        requestJson(
            'GET',
            `/cash-shifts/${shiftId}`,
            undefined,
            controller.signal,
        ).then(
            (data) => setDetails(data as ShiftDetails),
            (error: unknown) => {
                if (!controller.signal.aborted) {
                    toast.error(message(error));
                    onClose();
                }
            },
        );

        return () => controller.abort();
        // onClose changes on every render of the page and must not refetch.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, shiftId]);

    async function approve() {
        setApproving(true);

        try {
            await requestJson('POST', `/cash-shifts/${shiftId}/approve`);
            toast.success(t('Difference approved'));
            onApproved();
        } catch (error) {
            toast.error(message(error));
        } finally {
            setApproving(false);
        }
    }

    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent
                className="flex max-h-[90dvh] flex-col gap-0 rounded-2xl bg-card p-0 sm:max-w-2xl"
                {...returnFocus}
            >
                <div className="space-y-1 border-b px-5 py-4 pr-14 sm:px-6">
                    <DialogTitle className="text-lg leading-tight font-semibold">
                        {t('Cash shift')}
                    </DialogTitle>
                    <DialogDescription>
                        {details
                            ? [
                                  details.cashier,
                                  details.register,
                                  details.branch,
                              ].join(' · ')
                            : t('Loading')}
                    </DialogDescription>
                </div>
                {details ? (
                    <>
                        <div className="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-6">
                            <p className="text-sm text-muted-foreground">
                                {details.opened_at} –{' '}
                                {details.closed_at ?? t('still open')}
                                {details.closed_by &&
                                    details.closed_by !== details.cashier &&
                                    ` (${t('closed by :name', { name: details.closed_by })})`}
                            </p>
                            <div className="grid gap-6 sm:grid-cols-2">
                                <section className="space-y-2">
                                    <h3 className="font-semibold">
                                        {t('Sales')}
                                    </h3>
                                    <SalesByMethod
                                        summary={details.summary}
                                        currencyCode={currencyCode}
                                    />
                                </section>
                                <section className="space-y-2">
                                    <h3 className="font-semibold">
                                        {t('Cash in the drawer')}
                                    </h3>
                                    <ExpectedCash
                                        summary={details.summary}
                                        currencyCode={currencyCode}
                                    />
                                </section>
                            </div>
                            {details.counted_paisa !== null &&
                                details.difference_paisa !== null && (
                                    <div className="space-y-1.5 rounded-xl bg-muted p-4">
                                        <p className="flex justify-between gap-4">
                                            <span>{t('Counted cash')}</span>
                                            <MoneyText
                                                amountPaisa={
                                                    details.counted_paisa
                                                }
                                                currencyCode={currencyCode}
                                            />
                                        </p>
                                        <p className="flex justify-between gap-4">
                                            <span>{t('Difference')}</span>
                                            <CashDifference
                                                paisa={details.difference_paisa}
                                                currencyCode={currencyCode}
                                            />
                                        </p>
                                        {details.approved_by && (
                                            <p className="text-sm text-muted-foreground">
                                                {t(
                                                    'Difference approved by :name',
                                                    {
                                                        name: details.approved_by,
                                                    },
                                                )}
                                            </p>
                                        )}
                                    </div>
                                )}
                            {details.notes && (
                                <p className="text-sm whitespace-pre-line">
                                    <strong>{t('Note')}:</strong>{' '}
                                    {details.notes}
                                </p>
                            )}
                            <section className="space-y-2">
                                <h3 className="font-semibold">
                                    {t('Cash movements')}
                                </h3>
                                <ul className="divide-y text-sm">
                                    {details.movements.map((movement) => (
                                        <li
                                            key={movement.id}
                                            className="flex justify-between gap-4 py-2"
                                        >
                                            <div className="min-w-0 break-words">
                                                <p className="font-medium">
                                                    {movement.type}
                                                    {movement.reason &&
                                                        `: ${movement.reason}`}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {movement.time} ·{' '}
                                                    {movement.by}
                                                    {movement.approved_by &&
                                                        ` · ${t('approved by :name', { name: movement.approved_by })}`}
                                                </p>
                                            </div>
                                            <MoneyText
                                                amountPaisa={
                                                    movement.amount_paisa
                                                }
                                                currencyCode={currencyCode}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        </div>
                        <div className="flex flex-wrap justify-end gap-3 border-t px-5 py-4 sm:px-6">
                            <PrintButton
                                variant="outline"
                                marksCopies={false}
                                url={`/cash-shifts/${details.id}/report`}
                                title={
                                    details.status === 'open'
                                        ? t('Shift report')
                                        : t('Z-report')
                                }
                            >
                                <Printer aria-hidden="true" />
                                {details.status === 'open'
                                    ? t('Shift report')
                                    : t('Print Z-report')}
                            </PrintButton>
                            {details.status === 'open' && (
                                <Button onClick={onCloseShift}>
                                    {t('Close cash')}
                                </Button>
                            )}
                            {details.can_approve && (
                                <Button
                                    onClick={() => void approve()}
                                    disabled={approving}
                                >
                                    {approving && <Spinner />}
                                    {t('Approve difference')}
                                </Button>
                            )}
                        </div>
                    </>
                ) : (
                    <div className="flex justify-center p-10">
                        <Spinner className="size-6" />
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
