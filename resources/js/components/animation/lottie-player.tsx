import { LottieLight } from 'lottie-react';
import type { ReactNode } from 'react';

/** In its own file so the player is only downloaded when an animation is shown. */
export default function LottiePlayer({
    name,
    loop,
    onReady,
}: {
    name: string;
    loop: boolean;
    onReady: () => void;
}): ReactNode {
    return (
        <LottieLight
            src={`/lottie/${name}.json`}
            autoplay
            loop={loop}
            subscriptions={{ ready: onReady }}
            className="size-full"
        />
    );
}
