import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Animation } from '@/components/animation';
import { CupcakeIllustration } from '@/components/cupcake-illustration';
import { cn } from '@/lib/utils';

type EmptyStateProps = {
    title: string;
    description: string;
    icon: LucideIcon;
    /** Shows the animated cupcake. Only for the main list of a page. */
    animated?: boolean;
    action?: ReactNode;
    className?: string;
};

export function EmptyState({
    title,
    description,
    icon: Icon,
    animated = false,
    action,
    className,
}: EmptyStateProps) {
    return (
        <div
            className={cn(
                'flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed border-border/80 bg-background/60 px-6 py-10 text-center',
                className,
            )}
        >
            {animated ? (
                <Animation name="empty" className="h-32 w-40">
                    <CupcakeIllustration className="size-full" />
                </Animation>
            ) : (
                <span className="flex size-11 items-center justify-center rounded-2xl bg-muted text-primary">
                    <Icon aria-hidden="true" className="size-5" />
                </span>
            )}
            <div className="max-w-sm space-y-1">
                <h3 className="font-medium">{title}</h3>
                <p className="text-sm leading-6 text-muted-foreground">
                    {description}
                </p>
            </div>
            {action}
        </div>
    );
}
