import { useState } from 'react';
import { FormField } from '@/components/form-field';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/i18n';

type CredentialFieldProps = {
    id: string;
    label: string;
    /** How the saved value ends, such as "••••1234". The value itself never leaves the server. */
    saved: string | null;
    value: string;
    error?: string;
    onChange: (value: string) => void;
};

/** A secret that can be replaced but never read back. */
export function CredentialField({
    id,
    label,
    saved,
    value,
    error,
    onChange,
}: CredentialFieldProps) {
    const [replacing, setReplacing] = useState(false);

    if (saved !== null && !replacing) {
        return (
            <div className="flex min-h-11 flex-wrap items-center justify-between gap-x-3 gap-y-1">
                <p className="text-sm">
                    <span className="block font-medium">{label}</span>
                    <span className="text-muted-foreground">
                        {t(':hint saved', { hint: saved })}
                    </span>
                </p>
                <Button
                    type="button"
                    variant="outline"
                    aria-label={t('Replace :name', { name: label })}
                    onClick={() => setReplacing(true)}
                >
                    {t('Replace')}
                </Button>
            </div>
        );
    }

    return (
        <FormField id={id} label={label} error={error}>
            {(field) => (
                <PasswordInput
                    {...field}
                    autoComplete="off"
                    data-1p-ignore
                    data-lpignore="true"
                    autoFocus={replacing}
                    spellCheck={false}
                    maxLength={2000}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                />
            )}
        </FormField>
    );
}
