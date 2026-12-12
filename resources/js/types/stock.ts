export type StockProductOption = {
    id: number;
    name: string;
};

export type StockProductSummary = StockProductOption & {
    stock: number;
    today_produced: number;
    nearest_expiry: string | null;
    unit: string;
};

export type StockBatchSummary = {
    id: number;
    batch_no: string;
    quantity_remaining: number | string;
    expires_at: string;
    product: StockProductOption | null;
};

export type StockMovementSummary = {
    id: number;
    type: string;
    reason?: string | null;
    quantity: number | string;
    created_at: string;
    batch: Pick<StockBatchSummary, 'batch_no' | 'product'> | null;
};

export type StockLedgerFilters = {
    type?: string | null;
    product?: string | number | null;
    from?: string | null;
    to?: string | null;
};

export type DeliveryZoneRecord = {
    id: number;
    name: string;
    charge: number | string;
};

export type DeliveryTimeSlotRecord = {
    id: number;
    name: string;
    starts_at: string;
    ends_at: string;
};
