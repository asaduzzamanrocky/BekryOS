import type { ReactNode } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

type CheckRowProps = {
    id: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    disabled?: boolean;
    children: ReactNode;
    hint?: string;
};

/** A checkbox whose whole row, label included, is the touch target. */
export function CheckRow({
    id,
    checked,
    onChange,
    disabled,
    children,
    hint,
}: CheckRowProps) {
    return (
        <Label
            htmlFor={id}
            className="flex min-h-11 cursor-pointer items-center gap-3 has-disabled:cursor-default has-disabled:opacity-60"
        >
            <Checkbox
                id={id}
                checked={checked}
                disabled={disabled}
                onCheckedChange={(next) => onChange(next === true)}
            />
            <span className="space-y-1">
                <span className="block">{children}</span>
                {hint && (
                    <span className="block text-sm font-normal text-muted-foreground">
                        {hint}
                    </span>
                )}
            </span>
        </Label>
    );
}
