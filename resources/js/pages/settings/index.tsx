import { Head } from '@inertiajs/react';
import { AuditTab } from '@/components/settings/audit-tab';
import type { AuditData } from '@/components/settings/audit-tab';
import { BranchesTab } from '@/components/settings/branches-tab';
import type { BranchesData } from '@/components/settings/branches-tab';
import { BusinessTab } from '@/components/settings/business-tab';
import type { BusinessData } from '@/components/settings/business-tab';
import { CashTab } from '@/components/settings/cash-tab';
import type { CashData } from '@/components/settings/cash-tab';
import { DeliveryTab } from '@/components/settings/delivery-tab';
import type { DeliveryData } from '@/components/settings/delivery-tab';
import { PaymentsTab } from '@/components/settings/payments-tab';
import type { PaymentsData } from '@/components/settings/payments-tab';
import { PreferencesTab } from '@/components/settings/preferences-tab';
import type { PreferencesData } from '@/components/settings/preferences-tab';
import { ReceiptTab } from '@/components/settings/receipt-tab';
import type { ReceiptData } from '@/components/settings/receipt-tab';
import { SmsTab } from '@/components/settings/sms-tab';
import type { SmsData } from '@/components/settings/sms-tab';
import { StaffTab } from '@/components/settings/staff-tab';
import type { StaffData } from '@/components/settings/staff-tab';
import { TaxTab } from '@/components/settings/tax-tab';
import type { TaxData } from '@/components/settings/tax-tab';
import { t } from '@/lib/i18n';

type Props =
    | { tab: 'business'; data: BusinessData }
    | { tab: 'branches'; data: BranchesData }
    | { tab: 'receipt'; data: ReceiptData }
    | { tab: 'tax'; data: TaxData }
    | { tab: 'payments'; data: PaymentsData }
    | { tab: 'cash'; data: CashData }
    | { tab: 'delivery'; data: DeliveryData }
    | { tab: 'sms'; data: SmsData }
    | { tab: 'staff'; data: StaffData }
    | { tab: 'audit'; data: AuditData }
    | { tab: 'preferences'; data: PreferencesData };

export default function Settings(props: Props) {
    return (
        <>
            <Head title={t('Settings')} />
            <Tab {...props} />
        </>
    );
}

function Tab({ tab, data }: Props) {
    switch (tab) {
        case 'business':
            return <BusinessTab data={data} />;
        case 'branches':
            return <BranchesTab data={data} />;
        case 'receipt':
            return <ReceiptTab data={data} />;
        case 'tax':
            return <TaxTab data={data} />;
        case 'payments':
            return <PaymentsTab data={data} />;
        case 'cash':
            return <CashTab data={data} />;
        case 'delivery':
            return <DeliveryTab data={data} />;
        case 'sms':
            return <SmsTab data={data} />;
        case 'staff':
            return <StaffTab data={data} />;
        case 'audit':
            return <AuditTab data={data} />;
        case 'preferences':
            return <PreferencesTab data={data} />;
    }
}

Settings.layout = {
    breadcrumbs: [{ title: 'Settings', href: '/settings' }],
};
