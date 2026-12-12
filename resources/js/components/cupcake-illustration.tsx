import type { SVGAttributes } from 'react';

/** The still version of `public/lottie/empty.json`. */
export function CupcakeIllustration(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 160 130"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            {...props}
        >
            <ellipse cx="80" cy="116" rx="34" ry="5" className="fill-border" />
            <path
                d="M80 28c12 0 20 8 20 18 12 2 16 10 16 16 0 8-6 13-14 13H58c-8 0-14-5-14-13 0-6 4-14 16-16 0-10 8-18 20-18Z"
                className="fill-chart-5 dark:fill-chart-3"
            />
            <path d="M52 72h56l-8 40H60Z" className="fill-primary" />
            <path
                d="m66 80 3 26M80 80v26M94 80l-3 26"
                className="stroke-brand-foreground"
                strokeWidth="3"
                strokeLinecap="round"
            />
            <circle cx="80" cy="24" r="7" className="fill-secondary" />
        </svg>
    );
}
