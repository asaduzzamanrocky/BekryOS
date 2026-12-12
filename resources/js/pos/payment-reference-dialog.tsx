import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { FormField } from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { toAsciiDigits, t } from '@/lib/i18n';
import type { PosPaymentMethod } from '@/pos/types';

type Props = {
    method: PosPaymentMethod | undefined;
    open: boolean;
    reference: string;
    senderNumber: string;
    onReferenceChange: (value: string) => void;
    onSenderNumberChange: (value: string) => void;
    onClose: () => void;
};

export function PaymentReferenceDialog({
    method,
    open,
    reference,
    senderNumber,
    onReferenceChange,
    onSenderNumberChange,
    onClose,
}: Props) {
    if (!method) return null;
    const valid =
        reference.trim().length > 0 &&
        toAsciiDigits(senderNumber).replace(/\D/g, '').length >= 11;
    return (
        <Dialog open={open} onOpenChange={(next) => !next && onClose()}>
            <DialogContent className="max-w-md rounded-2xl">
                <DialogTitle>{t('Confirm mobile payment')}</DialogTitle>
                <DialogDescription>
                    {t(
                        'Send payment to this wallet, then enter the transaction ID and sender number.',
                    )}
                </DialogDescription>
                <div className="space-y-4">
                    {method.qr_url && (
                        <img
                            src={method.qr_url}
                            alt={t('Payment QR code')}
                            className="mx-auto max-h-48 rounded-lg border object-contain"
                        />
                    )}
                    <div className="rounded-lg bg-muted p-3 text-center">
                        <p className="text-xs text-muted-foreground">
                            {t('Pay to wallet')}
                        </p>
                        <p className="font-semibold">
                            {method.number ?? t('Wallet number not configured')}
                        </p>
                    </div>
                    <FormField id="payment-trx-id" label={t('TrxID')}>
                        {(field) => (
                            <Input
                                {...field}
                                value={reference}
                                onChange={(event) =>
                                    onReferenceChange(event.target.value)
                                }
                                autoComplete="off"
                            />
                        )}
                    </FormField>
                    <FormField
                        id="payment-sender-number"
                        label={t('Sender number')}
                    >
                        {(field) => (
                            <Input
                                {...field}
                                value={senderNumber}
                                inputMode="tel"
                                onChange={(event) =>
                                    onSenderNumberChange(
                                        toAsciiDigits(event.target.value),
                                    )
                                }
                                autoComplete="tel"
                            />
                        )}
                    </FormField>
                    <Button
                        className="w-full"
                        disabled={!valid}
                        onClick={onClose}
                    >
                        {t('Save payment details')}
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    );
}
