import { Banknote, ChevronDown } from 'lucide-react';
import { CashDifference } from '@/components/cash/cash-field';
import { CloseShiftModal } from '@/components/cash/close-shift-modal';
import type { ClosedShift } from '@/components/cash/close-shift-modal';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t } from '@/lib/i18n';
import { CashMovementModal } from '@/pos/cash-movement-modal';
import type { MovementType } from '@/pos/cash-movement-modal';
import type { ShiftState } from '@/pos/use-shift';

type CashMenuProps = {
    state: ShiftState;
    shift: NonNullable<ShiftState['shift']>;
    currencyCode: string;
    onClosed: (result: ClosedShift) => void;
};

/** What a cashier can do with the drawer during a shift. */
export function CashMenu({
    state,
    shift,
    currencyCode,
    onClosed,
}: CashMenuProps) {
    const movement = useRecordDialog<MovementType>();
    const closing = useRecordDialog<null>();

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button variant="outline" className="min-h-12 max-sm:px-3">
                        <Banknote aria-hidden="true" />
                        <span className="max-sm:sr-only">{shift.register}</span>
                        <ChevronDown aria-hidden="true" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" className="min-w-48">
                    <DropdownMenuItem
                        className="min-h-11"
                        onSelect={() => movement.show('cash_in')}
                    >
                        {t('Cash in')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        className="min-h-11"
                        onSelect={() => movement.show('cash_out')}
                    >
                        {t('Cash out')}
                    </DropdownMenuItem>
                    <DropdownMenuItem className="min-h-11" asChild>
                        <a href={`/cash-shifts/${shift.id}/report`}>
                            {t('Shift report')}
                        </a>
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        className="min-h-11 font-semibold"
                        onSelect={() => closing.show(null)}
                    >
                        {t('Close cash')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
            <CashMovementModal
                key={`movement-${movement.key}`}
                type={movement.record ?? 'cash_in'}
                open={movement.open}
                state={state}
                currencyCode={currencyCode}
                onClose={movement.close}
            />
            <CloseShiftModal
                key={`close-${closing.key}`}
                open={closing.open}
                shiftId={shift.id}
                currencyCode={currencyCode}
                onClose={closing.close}
                onClosed={(result) => {
                    closing.close();
                    onClosed(result);
                }}
            />
        </>
    );
}

export function ShiftClosedDialog({
    result,
    currencyCode,
    onClose,
}: {
    result: ClosedShift | null;
    currencyCode: string;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={result !== null}
            onOpenChange={(next) => !next && onClose()}
        >
            {result && (
                <DialogContent className="rounded-2xl bg-card text-center sm:max-w-md">
                    <DialogTitle className="text-xl">
                        {t('Cash closed')}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'The shift is finished and can no longer be changed.',
                        )}
                    </DialogDescription>
                    <p className="rounded-xl bg-muted p-4 text-lg">
                        <CashDifference
                            paisa={result.difference_paisa}
                            currencyCode={currencyCode}
                        />
                    </p>
                    <div className="flex flex-col gap-3 sm:flex-row">
                        <Button asChild className="min-h-12 flex-1">
                            <a href={`/cash-shifts/${result.id}/report`}>
                                {t('Print Z-report')}
                            </a>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={onClose}
                            className="min-h-12 flex-1"
                        >
                            {t('Done')}
                        </Button>
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}
