import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type FieldProps = {
    id: string;
    'aria-invalid': boolean;
    'aria-describedby': string | undefined;
};

type FormFieldProps = {
    id: string;
    label: string;
    error?: string;
    className?: string;
    /** Receives the attributes that tie the control to its label and error. */
    children: (field: FieldProps) => ReactNode;
};

export function FormField({
    id,
    label,
    error,
    className = '',
    children,
}: FormFieldProps) {
    const errorId = `${id}-error`;

    return (
        <div className={`grid content-start gap-2 ${className}`}>
            <Label htmlFor={id}>{label}</Label>
            {children({
                id,
                'aria-invalid': Boolean(error),
                'aria-describedby': error ? errorId : undefined,
            })}
            <InputError id={errorId} message={error} />
        </div>
    );
}
