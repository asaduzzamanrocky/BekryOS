export type TenantSummary = {
    id: number;
    name: string;
    currency_code: string;
};

/** A sign-in option on the login page: `admin` or `branch:{id}`. */
export type WorkspaceOption = {
    value: string;
    label: string;
    name: string;
};

export type BranchOption = {
    id: number;
    name: string;
    code: string;
};
