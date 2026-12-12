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

export type PosPaymentMethod = {
    value: string;
    label: string;
    type: 'cash' | 'card' | 'mobile_wallet' | 'bank' | 'credit';
    is_wallet: boolean;
    requires_trx_id: boolean;
    fee_percent: number;
    customer_pays_fee: boolean;
    qr_url: string | null;
    number: string | null;
    account_type: string;
};

export type PosDeliveryZone = {
    id: number;
    name: string;
    charge_paisa: number;
};

export type PosDeliveryTimeSlot = {
    id: number;
    name: string;
    starts_at: string;
    ends_at: string;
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
    /** Basis points: 7.5% is 750. */
    tax: { basis_points: number; included: boolean };
    payment_methods: PosPaymentMethod[];
    delivery_zones: PosDeliveryZone[];
    delivery_time_slots: PosDeliveryTimeSlot[];
    sms_receipts: boolean;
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
    vat_paisa: number;
    total_paisa: number;
    delivery_charge_paisa: number;
    payment_fee_paisa: number;
    amount_due_paisa: number;
    payment_method: string;
    cash_tendered_paisa: number;
    change_paisa: number;
};
