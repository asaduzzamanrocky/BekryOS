import type { Auth } from '@/types/auth';
import type { BranchOption, TenantSummary } from '@/types/tenant';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            tenant: TenantSummary | null;
            activeBranch: BranchOption | null;
            branches: BranchOption[];
            allBranches: boolean;
            canSwitchBranch: boolean;
            bakeryName: string | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
