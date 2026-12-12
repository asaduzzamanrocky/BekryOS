import type { Preferences } from '@/lib/preferences';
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
            bakery: {
                name: string | null;
                logo: string | null;
                initials: string;
            };
            can: {
                manageBusiness: boolean;
                manageBranches: boolean;
                manageCatalog: boolean;
                viewReports: boolean;
                usePos: boolean;
            };
            preferences: Preferences | null;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
