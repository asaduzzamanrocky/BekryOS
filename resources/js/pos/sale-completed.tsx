import { CircleCheck } from 'lucide-react';
import { Animation } from '@/components/animation';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { t } from '@/lib/i18n';
import type { PosReceipt } from '@/pos/types';

export function SaleCompleted({
    receipt,
    onClose,
}: {
    receipt: PosReceipt | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={receipt !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {receipt && (
                <DialogContent
                    className="rounded-2xl bg-card text-center sm:max-w-md"
                    onCloseAutoFocus={(event) => {
                        event.preventDefault();
                        document.getElementById('pos-search')?.focus();
                    }}
                >
                    <Animation
                        name="success"
                        loop={false}
                        className="mx-auto size-28"
                    >
                        <CircleCheck className="size-16 text-emerald-600 dark:text-emerald-400" />
                    </Animation>
                    <DialogTitle className="text-xl">
                        {t('Sale completed')}
                    </DialogTitle>
                    <DialogDescription>
                        {receipt.invoice_no} ·{' '}
                        <MoneyText
                            amountPaisa={receipt.total_paisa}
                            currencyCode={receipt.currency_code}
                        />
                    </DialogDescription>
                    {receipt.payment_method === 'cash' && (
                        <div className="rounded-xl bg-muted p-4">
                            <p className="text-sm font-medium">
                                {t('Change due')}
                            </p>
                            <p className="text-3xl font-semibold">
                                <MoneyText
                                    amountPaisa={receipt.change_paisa}
                                    currencyCode={receipt.currency_code}
                                />
                            </p>
                        </div>
                    )}
                    <div className="flex flex-col gap-3 sm:flex-row">
                        <Button onClick={onClose} className="min-h-12 flex-1">
                            {t('New sale')}
                        </Button>
                        <Button
                            variant="outline"
                            asChild
                            className="min-h-12 flex-1"
                        >
                            <a href={`/pos/receipt/${receipt.uuid}`}>
                                {t('View / print receipt')}
                            </a>
                        </Button>
                    </div>
                </DialogContent>
            )}
        </Dialog>
    );
}
