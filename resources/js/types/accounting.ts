export type PaginationData<T> = {
    data: T[];
    links: { url: string | null }[];
    current_page: number;
    last_page: number;
    total: number;
};

export type AccountOption = {
    id: number;
    code: string;
    name: string;
    is_cash?: boolean;
};

export type AccountRecord = AccountOption & {
    type: 'Asset' | 'Liability' | 'Income' | 'Expense' | 'Equity';
    subtype: string | null;
    is_active: boolean;
    is_system: boolean;
    balance_paisa: number;
};

export type AccountingTransactionRecord = {
    id: number;
    kind: 'expense' | 'income' | 'transfer';
    category: string | null;
    amount: string;
    occurred_on: string;
    note: string | null;
    reversed_at: string | null;
    account: AccountOption | null;
    entry: {
        entry_no: string;
        description: string;
        lines: { account: AccountOption; debit: string; credit: string }[];
    };
};
