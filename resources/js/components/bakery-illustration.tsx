import type { SVGAttributes } from 'react';

/** Decorative oven-fresh loaf with wheat, drawn in the brand panel colours. */
export function BakeryIllustration(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 480 340"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            {...props}
        >
            <circle cx="240" cy="170" r="160" className="fill-secondary/20" />
            <circle cx="240" cy="170" r="122" className="fill-secondary/25" />

            <g
                className="stroke-brand-foreground/60"
                strokeWidth="6"
                strokeLinecap="round"
            >
                <path d="M190 88c-12-14 12-24 0-40" />
                <path d="M240 76c-12-14 12-24 0-40" />
                <path d="M290 88c-12-14 12-24 0-40" />
            </g>

            <Wheat transform="translate(84 252) rotate(-24)" />
            <Wheat transform="translate(396 252) rotate(24)" />

            <path
                d="M150 112h180c40 0 66 24 66 56 0 20-11 36-29 45v45c0 10-8 18-18 18H131c-10 0-18-8-18-18v-45c-18-9-29-25-29-45 0-32 26-56 66-56Z"
                className="fill-chart-5 dark:fill-chart-3"
            />
            <path
                d="M150 112h180c40 0 66 24 66 56 0 20-11 36-29 45H113c-18-9-29-25-29-45 0-32 26-56 66-56Z"
                className="fill-secondary"
            />
            <g
                className="stroke-brand-foreground"
                strokeWidth="11"
                strokeLinecap="round"
            >
                <path d="m158 140 26 44" />
                <path d="m228 140 26 44" />
                <path d="m298 140 26 44" />
            </g>

            <rect
                x="52"
                y="284"
                width="376"
                height="16"
                rx="8"
                className="fill-brand-foreground/80"
            />
        </svg>
    );
}

function Wheat({ transform }: { transform: string }) {
    return (
        <g transform={transform}>
            <path
                d="M0 30V-120"
                className="stroke-chart-5 dark:stroke-chart-3"
                strokeWidth="5"
                strokeLinecap="round"
            />
            {[-20, -48, -76, -104].map((y) => (
                <g key={y} className="fill-chart-5 dark:fill-chart-3">
                    <ellipse
                        cx="-13"
                        cy={y}
                        rx="8"
                        ry="17"
                        transform={`rotate(-32 -13 ${y})`}
                    />
                    <ellipse
                        cx="13"
                        cy={y}
                        rx="8"
                        ry="17"
                        transform={`rotate(32 13 ${y})`}
                    />
                </g>
            ))}
            <ellipse
                cx="0"
                cy="-132"
                rx="8"
                ry="18"
                className="fill-chart-5 dark:fill-chart-3"
            />
        </g>
    );
}
