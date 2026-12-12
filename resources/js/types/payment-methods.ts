import type { PaginationData } from '@/types/accounting';

export type PaymentType = 'cash' | 'card' | 'mobile_wallet' | 'bank' | 'credit';
export type AccountKind = 'personal' | 'agent' | 'merchant' | '';

export type PaymentMethodRecord = {
    id: number;
    code: string;
    name_en: string;
    name_bn: string;
    type: PaymentType;
    icon_path: string | null;
    qr_path: string | null;
    wallet_number: string | null;
    account_kind: Exclude<AccountKind, ''> | null;
    fee_percent: string;
    customer_pays_fee: boolean;
    requires_trx_id: boolean;
    accounting_account_id: number | null;
    is_system: boolean;
    is_active: boolean;
    branches: {
        id: number;
        pivot: { is_active: boolean; wallet_number_override: string | null };
    }[];
};

export type PaymentMethodPageProps = {
    methods: PaginationData<PaymentMethodRecord>;
    branches: { id: number; name: string }[];
    selectedBranchId: number;
    filters: { search?: string };
    accounts: { id: number; code: string; name: string }[];
};
