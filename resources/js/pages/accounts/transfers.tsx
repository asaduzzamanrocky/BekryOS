import TransactionListPage from '@/pages/accounts/transaction-list';
import type {
    AccountOption,
    AccountingTransactionRecord,
    PaginationData,
} from '@/types/accounting';

type Props = {
    transactions: PaginationData<AccountingTransactionRecord>;
    accounts: AccountOption[];
    filters: { search?: string; from?: string; to?: string };
};

export default function TransfersPage(props: Props) {
    return <TransactionListPage {...props} kind="transfer" />;
}
