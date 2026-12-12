import { useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { HttpError, requestJson } from '@/lib/http';
import { t, toAsciiDigits } from '@/lib/i18n';

/** Texts the receipt of a finished sale to a phone number. */
export function SmsForm({
    uuid,
    onSent,
}: {
    uuid: string;
    onSent: () => void;
}) {
    const [phone, setPhone] = useState('');
    const [error, setError] = useState<string>();
    const [processing, setProcessing] = useState(false);

    async function send() {
        setProcessing(true);
        setError(undefined);

        try {
            await requestJson('POST', `/api/v1/pos/sales/${uuid}/sms`, {
                phone: toAsciiDigits(phone).trim(),
            });
            toast.success(t('The SMS is on its way'));
            onSent();
        } catch (failure) {
            setError(
                failure instanceof HttpError
                    ? failure.message
                    : t('Something went wrong. Please try again.'),
            );
            setProcessing(false);
        }
    }

    return (
        <form
            className="space-y-2"
            onSubmit={(event) => {
                event.preventDefault();
                void send();
            }}
        >
            <Label htmlFor="sms-phone">{t('Customer’s phone')}</Label>
            <div className="flex gap-3">
                <Input
                    id="sms-phone"
                    type="tel"
                    autoFocus
                    autoComplete="off"
                    placeholder="01XXXXXXXXX"
                    maxLength={30}
                    value={phone}
                    onChange={(event) => setPhone(event.target.value)}
                    aria-invalid={Boolean(error)}
                    aria-describedby="sms-phone-error"
                    className="h-12"
                />
                <Button
                    type="submit"
                    disabled={processing || phone.trim() === ''}
                    className="min-h-12"
                >
                    {processing && <Spinner />}
                    {t('Send')}
                </Button>
            </div>
            <InputError id="sms-phone-error" message={error} />
        </form>
    );
}
