export type PosProduct = {
    id: number;
    name: string;
    sku: string;
    image_url: string | null;
    category_id: number;
    category: string;
    price_paisa: number;
};

export type PosCategory = {
    id: number;
    name: string;
};

export type PosCatalog = {
    tenant: {
        name: string;
        currency_code: string;
    };
    branch: {
        id: number;
        name: string;
        code: string;
    };
    categories: PosCategory[];
    products: PosProduct[];
};

export type PosReceipt = {
    uuid: string;
    invoice_no: string;
    bakery_name: string;
    branch_name: string;
    currency_code: string;
    sold_at: string;
    items: {
        name: string;
        sku: string;
        quantity: number;
        unit_price_paisa: number;
        line_total_paisa: number;
    }[];
    subtotal_paisa: number;
    discount_paisa: number;
    total_paisa: number;
    cash_tendered_paisa: number;
    change_paisa: number;
};
