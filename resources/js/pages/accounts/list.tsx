import AccountListPage from '@/pages/accounts/account-list';
import type { AccountRecord, PaginationData } from '@/types/accounting';

type Props = {
    accounts: PaginationData<AccountRecord>;
    filters: { search?: string; type?: string };
};

export default function AccountList(props: Props) {
    return <AccountListPage {...props} />;
}
