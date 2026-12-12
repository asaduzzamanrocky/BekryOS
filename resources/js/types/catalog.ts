export type PriceBranch = {
    id: number;
    name: string;
};

export type Product = {
    id: number;
    name: string;
    sku: string;
    image_url: string | null;
    is_active: boolean;
    category_id: number;
    category: string;
    /** Price by branch id. A missing branch has no price set. */
    prices: Record<string, string | undefined>;
};
