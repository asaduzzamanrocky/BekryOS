import type { CartLine } from '@/pos/cart-store';
import type { PosCatalog } from '@/pos/types';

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
