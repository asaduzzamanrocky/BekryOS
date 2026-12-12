import { MessageSquare } from 'lucide-react';
import { useState } from 'react';
import { MoneyText } from '@/components/money-text';
import { PrintDialog } from '@/components/printing/print-dialog';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';
import { SmsForm } from '@/pos/sms-form';
import type { PosReceipt } from '@/pos/types';

/** The receipt comes out of the printer. Give it a new `key` for each sale. */
export function SaleCompleted({
    receipt,
    open,
    canSms,
    onClose,
}: {
    receipt: PosReceipt;
    open: boolean;
    canSms: boolean;
    onClose: () => void;
}) {
    const [texting, setTexting] = useState(false);

    return (
        <PrintDialog
            open={open}
            fresh
            title={t('Sale completed')}
            url={`/pos/receipt/${receipt.uuid}`}
            description={
                <>
                    {receipt.invoice_no} ·{' '}
                    <MoneyText
                        amountPaisa={receipt.total_paisa}
                        currencyCode={receipt.currency_code}
                    />
                </>
            }
            onClose={onClose}
            onCloseAutoFocus={(event) => {
                event.preventDefault();
                document.getElementById('pos-search')?.focus();
            }}
            actions={
                <>
                    <Button onClick={onClose}>{t('New sale')}</Button>
                    {canSms && !texting && (
                        <Button
                            variant="outline"
                            onClick={() => setTexting(true)}
                        >
                            <MessageSquare aria-hidden="true" />
                            {t('Send SMS')}
                        </Button>
                    )}
                </>
            }
        >
            {receipt.payment_method === 'cash' && (
                <p className="flex items-baseline justify-between gap-4">
                    <span className="font-medium">{t('Change due')}</span>
                    <span className="text-2xl font-semibold">
                        <MoneyText
                            amountPaisa={receipt.change_paisa}
                            currencyCode={receipt.currency_code}
                        />
                    </span>
                </p>
            )}
            {receipt.delivery_charge_paisa > 0 && (
                <p className="flex items-baseline justify-between gap-4">
                    <span className="font-medium">{t('Delivery charge')}</span>
                    <MoneyText
                        amountPaisa={receipt.delivery_charge_paisa}
                        currencyCode={receipt.currency_code}
                    />
                </p>
            )}
            {receipt.payment_method === 'cod' && (
                <p className="flex items-baseline justify-between gap-4">
                    <span className="font-medium">
                        {t('Collect on delivery')}
                    </span>
                    <MoneyText
                        amountPaisa={receipt.amount_due_paisa}
                        currencyCode={receipt.currency_code}
                    />
                </p>
            )}
            {texting && (
                <SmsForm uuid={receipt.uuid} onSent={() => setTexting(false)} />
            )}
        </PrintDialog>
    );
}
