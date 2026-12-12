import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

export function NativeSelect({
    className,
    ...props
}: ComponentProps<'select'>) {
    return (
        <select
            {...props}
            className={cn(
                'h-11 w-full min-w-0 rounded-md border border-input bg-card px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-60 aria-invalid:border-destructive md:text-sm',
                className,
            )}
        />
    );
}
