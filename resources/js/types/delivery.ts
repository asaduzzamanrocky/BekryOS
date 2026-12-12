export type DeliveryRiderSummary = {
    id: number;
    name: string;
    phone: string;
};

export type DeliveryOrderSummary = {
    id: number;
    status: string;
    customer_name: string;
    customer_phone: string;
    address: string | null;
    cod_amount: string;
    rider: DeliveryRiderSummary | null;
};

export type DeliveryRiderRecord = DeliveryRiderSummary & {
    is_active: boolean;
    deliveries_count: number;
};

export type DeliveryTodayOrder = {
    cod_settled_at: string | null;
    cod_amount: string;
};
