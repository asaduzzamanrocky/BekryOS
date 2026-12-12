import { toAsciiDigits } from '@/lib/i18n';

export const MAX_AMOUNT_PAISA = 999_999_999_999;

/** Typed taka to whole paisa, or null when it is not an amount. */
export function parsePaisa(input: string): number | null {
    const value = toAsciiDigits(input).trim();

    if (value === '') {
        return 0;
    }

    if (!/^\d{1,10}(?:\.\d{0,2})?$/.test(value)) {
        return null;
    }

    const [whole, fraction = ''] = value.split('.');

    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
}
