import { cn } from '@/lib/utils';

type BrandMarkProps = {
    logo: string | null;
    initials: string;
    className?: string;
};

/** The bakery's logo, or its initials until one is uploaded. Decorative: the
 *  bakery name is always written next to it. */
export function BrandMark({ logo, initials, className }: BrandMarkProps) {
    if (logo) {
        return (
            <img
                src={logo}
                alt=""
                className={cn(
                    'shrink-0 rounded-md bg-white object-contain p-0.5',
                    className,
                )}
            />
        );
    }

    return (
        <span
            aria-hidden="true"
            className={cn(
                'flex shrink-0 items-center justify-center rounded-md bg-primary font-semibold text-primary-foreground',
                className,
            )}
        >
            {initials}
        </span>
    );
}
