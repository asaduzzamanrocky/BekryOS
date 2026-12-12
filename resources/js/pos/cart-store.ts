import { create } from 'zustand';
import type { PosProduct } from '@/pos/types';

export type CartLine = {
    product: PosProduct;
    quantity: number;
};

type CartState = {
    items: CartLine[];
    addProduct: (product: PosProduct) => void;
    decreaseQuantity: (productId: number) => void;
    removeProduct: (productId: number) => void;
    clearCart: () => void;
};

export const usePosCart = create<CartState>((set) => ({
    items: [],
    addProduct: (product) =>
        set((state) => {
            const existing = state.items.find(
                (item) => item.product.id === product.id,
            );

            if (existing) {
                return {
                    items: state.items.map((item) =>
                        item.product.id === product.id
                            ? {
                                  ...item,
                                  quantity: Math.min(item.quantity + 1, 999),
                              }
                            : item,
                    ),
                };
            }

            return { items: [...state.items, { product, quantity: 1 }] };
        }),
    decreaseQuantity: (productId) =>
        set((state) => ({
            items: state.items.map((item) =>
                item.product.id === productId
                    ? { ...item, quantity: Math.max(item.quantity - 1, 1) }
                    : item,
            ),
        })),
    removeProduct: (productId) =>
        set((state) => ({
            items: state.items.filter((item) => item.product.id !== productId),
        })),
    clearCart: () => set({ items: [] }),
}));
