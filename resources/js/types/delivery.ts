export type DeliveryRiderSummary = {
    id: number;
    name: string;
    phone: string;
};

export type DeliveryOrderSummary = {
    id: number;
    status: string;
    payment_mode: 'paid' | 'cod';
    customer_name: string;
    customer_phone: string;
    address: string | null;
    cod_amount: string;
    cod_settled_at: string | null;
    courier_name: string | null;
    tracking_id: string | null;
    rider: DeliveryRiderSummary | null;
    history: {
        id: number;
        status: string;
        note: string | null;
        created_at: string;
    }[];
};

export type DeliverySettlementAccount = {
    id: number;
    name: string;
    code: string;
    subtype: 'cash' | 'bank';
};

export type DeliveryRiderRecord = DeliveryRiderSummary & {
    is_active: boolean;
    deliveries_count: number;
};

export type DeliveryTodayOrder = {
    cod_settled_at: string | null;
    cod_amount: string;
};
