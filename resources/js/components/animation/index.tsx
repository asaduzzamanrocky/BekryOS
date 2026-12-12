import { lazy, Suspense, useState } from 'react';
import type { ReactNode } from 'react';
import { useMediaQuery } from '@/hooks/use-media-query';
import { cn } from '@/lib/utils';

// When the player cannot be downloaded, the still picture simply stays.
const LottiePlayer = lazy(() =>
    import('@/components/animation/lottie-player').catch(() => ({
        default: () => null,
    })),
);

type AnimationProps = {
    name: 'empty' | 'loading' | 'success' | 'login';
    loop?: boolean;
    className?: string;
    /** The still picture: shown while loading and to people who prefer less motion. */
    children: ReactNode;
};

/** A decorative animation from `public/lottie`. Never the only way to tell something. */
export function Animation({
    name,
    loop = true,
    className,
    children,
}: AnimationProps) {
    const reducedMotion = useMediaQuery('(prefers-reduced-motion: reduce)');
    const [ready, setReady] = useState(false);
    const moving = ready && !reducedMotion;

    return (
        <div aria-hidden="true" className={cn('lottie grid', className)}>
            <div
                className={cn(
                    'col-start-1 row-start-1 flex items-center justify-center',
                    moving && 'invisible',
                )}
            >
                {children}
            </div>
            {!reducedMotion && (
                <div className="col-start-1 row-start-1 min-h-0 min-w-0">
                    <Suspense fallback={null}>
                        <LottiePlayer
                            name={name}
                            loop={loop}
                            onReady={() => setReady(true)}
                        />
                    </Suspense>
                </div>
            )}
        </div>
    );
}
