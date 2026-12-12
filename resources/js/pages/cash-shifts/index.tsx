import { Head, router } from '@inertiajs/react';
import { Banknote } from 'lucide-react';
import { toast } from 'sonner';
import { CashDifference } from '@/components/cash/cash-field';
import { CloseShiftModal } from '@/components/cash/close-shift-modal';
import { ShiftDetailsModal } from '@/components/cash/shift-details-modal';
import { EmptyState } from '@/components/empty-state';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { t } from '@/lib/i18n';

type ShiftRow = {
    id: number;
    branch: string;
    register: string;
    cashier: string;
    opened_at: string;
    closed_at: string | null;
    status: 'open' | 'closed';
    difference_paisa: number | null;
    needs_review: boolean;
};

type Named = { id: number; name: string };
type Filters = Partial<
    Record<'branch' | 'cashier' | 'status' | 'from' | 'to', string | number>
>;

type Props = {
    currencyCode: string;
    filters: Filters;
    shifts: {
        data: ShiftRow[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
    filterBranches: Named[];
    cashiers: Named[];
};

export default function CashShiftsIndex({
    currencyCode,
    filters,
    shifts,
    filterBranches,
    cashiers,
}: Props) {
    const details = useRecordDialog<number>();
    const closing = useRecordDialog<number>();
    const filtered = Object.keys(filters).length > 0;

    function filter(name: keyof Filters, value: string) {
        const next: Filters = { ...filters, [name]: value };

        if (value === '') {
            delete next[name];
        }

        router.get('/cash-shifts', next, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }

    return (
        <>
            <Head title={t('Cash shifts')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Cash shifts')}
                    description={t(
                        'Who had which register, and whether the cash matched.',
                    )}
                />

                <div className="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap">
                    {filterBranches.length > 1 && (
                        <FilterSelect
                            id="filter-branch"
                            label={t('Branch')}
                            all={t('All branches')}
                            value={filters.branch}
                            options={filterBranches}
                            onChange={(value) => filter('branch', value)}
                        />
                    )}
                    <FilterSelect
                        id="filter-cashier"
                        label={t('Cashier')}
                        all={t('Everyone')}
                        value={filters.cashier}
                        options={cashiers}
                        onChange={(value) => filter('cashier', value)}
                    />
                    <FilterSelect
                        id="filter-status"
                        label={t('Status')}
                        all={t('All shifts')}
                        value={filters.status}
                        options={[
                            { id: 'open', name: t('Open') },
                            { id: 'closed', name: t('Closed') },
                            { id: 'review', name: t('Needs approval') },
                        ]}
                        onChange={(value) => filter('status', value)}
                    />
                    <FilterDate
                        id="filter-from"
                        label={t('From')}
                        value={filters.from}
                        onChange={(value) => filter('from', value)}
                    />
                    <FilterDate
                        id="filter-to"
                        label={t('To')}
                        value={filters.to}
                        onChange={(value) => filter('to', value)}
                    />
                </div>

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {shifts.data.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title={
                                        filtered
                                            ? t('No shifts match these filters')
                                            : t('No cash shifts yet')
                                    }
                                    description={t(
                                        'A shift starts when someone opens cash in the POS.',
                                    )}
                                    icon={Banknote}
                                />
                            </div>
                        ) : (
                            <ul className="divide-y">
                                {shifts.data.map((shift) => (
                                    <li
                                        key={shift.id}
                                        className="flex flex-wrap items-center justify-between gap-x-6 gap-y-3 px-5 py-4"
                                    >
                                        <div className="min-w-0 flex-1 basis-60 space-y-1">
                                            <p className="flex flex-wrap items-center gap-2 font-medium">
                                                {shift.cashier}
                                                {shift.status === 'open' && (
                                                    <StatusBadge status="open" />
                                                )}
                                                {shift.needs_review && (
                                                    <StatusBadge status="review" />
                                                )}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {shift.register} ·{' '}
                                                {shift.branch}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {shift.opened_at} –{' '}
                                                {shift.closed_at ??
                                                    t('still open')}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-4 text-sm">
                                            {shift.difference_paisa !==
                                                null && (
                                                <CashDifference
                                                    paisa={
                                                        shift.difference_paisa
                                                    }
                                                    currencyCode={currencyCode}
                                                />
                                            )}
                                            <Button
                                                variant="outline"
                                                aria-label={t(
                                                    'Details of :name’s shift, :time',
                                                    {
                                                        name: shift.cashier,
                                                        time: shift.opened_at,
                                                    },
                                                )}
                                                onClick={() =>
                                                    details.show(shift.id)
                                                }
                                            >
                                                {t('Details')}
                                            </Button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {shifts.data.length > 0 && (
                            <Pagination
                                links={shifts.links}
                                currentPage={shifts.current_page}
                                lastPage={shifts.last_page}
                            />
                        )}
                    </CardContent>
                </Card>
            </main>
            {details.record !== null && (
                <ShiftDetailsModal
                    key={`details-${details.key}`}
                    open={details.open}
                    shiftId={details.record}
                    currencyCode={currencyCode}
                    onClose={details.close}
                    onCloseShift={() => {
                        const id = details.record;
                        details.close();
                        closing.show(id);
                    }}
                    onApproved={() => {
                        details.close();
                        router.reload();
                    }}
                />
            )}
            {closing.record !== null && (
                <CloseShiftModal
                    key={`closing-${closing.key}`}
                    open={closing.open}
                    shiftId={closing.record}
                    currencyCode={currencyCode}
                    onClose={closing.close}
                    onClosed={() => {
                        closing.close();
                        toast.success(t('Cash closed'));
                        router.reload();
                    }}
                />
            )}
        </>
    );
}

function FilterSelect({
    id,
    label,
    all,
    value,
    options,
    onChange,
}: {
    id: string;
    label: string;
    all: string;
    value?: string | number;
    options: { id: string | number; name: string }[];
    onChange: (value: string) => void;
}) {
    return (
        <div className="min-w-0 space-y-1 sm:w-44">
            <Label htmlFor={id}>{label}</Label>
            <NativeSelect
                id={id}
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value)}
            >
                <option value="">{all}</option>
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.name}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}

function FilterDate({
    id,
    label,
    value,
    onChange,
}: {
    id: string;
    label: string;
    value?: string | number;
    onChange: (value: string) => void;
}) {
    return (
        <div className="min-w-0 space-y-1 sm:w-40">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type="date"
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value)}
                className="bg-card"
            />
        </div>
    );
}

CashShiftsIndex.layout = {
    breadcrumbs: [{ title: 'Cash shifts', href: '/cash-shifts' }],
};
