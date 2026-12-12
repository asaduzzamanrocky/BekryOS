import type { CartLine } from '@/pos/cart-store';
import type { PosCatalog } from '@/pos/types';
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

export type CartTotals = {
    subtotal: number;
    vat: number;
    total: number;
};

/**
 * What the customer will be asked for. The server works it out again from its
 * own prices and tax settings, with the same rounding.
 */
export function cartTotals(
    lines: CartLine[],
    discount: number,
    tax: PosCatalog['tax'],
): CartTotals {
    const subtotal = lines.reduce(
        (sum, line) => sum + line.product.price_paisa * line.quantity,
        0,
    );
    const net = Math.max(0, subtotal - discount);
    const divisor = tax.included ? 10_000 + tax.basis_points : 10_000;
    const vat = Math.floor(
        (net * tax.basis_points + Math.floor(divisor / 2)) / divisor,
    );

    return { subtotal, vat, total: tax.included ? net : net + vat };
}
