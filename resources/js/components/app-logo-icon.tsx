import type { SVGAttributes } from 'react';

/** A scored loaf of bread. Colour comes from `fill-current` on the caller. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            aria-hidden="true"
            {...props}
            viewBox="0 0 40 40"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M11 8h18c5.5 0 9 3.4 9 7.6 0 2.8-1.5 5-4 6.2V30a3 3 0 0 1-3 3H9a3 3 0 0 1-3-3v-8.200c-2.500-1.200-4-3.400-4-6.200C2 11.400 5.500 8 11 8Zm1.300 4.300a1.500 1.500 0 0 0-2.600 1.500l3 5.200a1.500 1.500 0 0 0 2.600-1.500l-3-5.200Zm7.500 0a1.500 1.500 0 0 0-2.600 1.500l3 5.200a1.500 1.500 0 0 0 2.600-1.500l-3-5.200Zm7.500 0a1.500 1.500 0 0 0-2.600 1.500l3 5.200a1.500 1.500 0 0 0 2.600-1.500l-3-5.200Z"
            />
        </svg>
    );
}
