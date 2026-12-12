import { Head, router } from '@inertiajs/react';
import { PageHeader } from '@/components/page-header';
import { Card, CardContent } from '@/components/ui/card';
import { t } from '@/lib/i18n';
import type {
    StockLedgerFilters,
    StockMovementSummary,
    StockProductOption,
} from '@/types/stock';

export default function Ledger({
    movements,
    products,
    filters,
}: {
    movements: StockMovementSummary[];
    products: StockProductOption[];
    filters: StockLedgerFilters;
}) {
    function filter(next: Partial<StockLedgerFilters>) {
        router.get(
            '/stock-ledger',
            { ...filters, ...next },
            { preserveState: true },
        );
    }
    return (
        <>
            <Head title={t('Stock ledger')} />
            <main className="space-y-5 p-4 md:p-8">
                <PageHeader title={t('Stock ledger')} />
                <div className="flex flex-wrap gap-2">
                    <select
                        className="h-11 rounded-xl border bg-background px-3"
                        value={filters.product ?? ''}
                        onChange={(e) => filter({ product: e.target.value })}
                    >
                        <option value="">All products</option>
                        {products.map((p) => (
                            <option key={p.id} value={p.id}>
                                {p.name}
                            </option>
                        ))}
                    </select>
                    <select
                        className="h-11 rounded-xl border bg-background px-3"
                        value={filters.type ?? ''}
                        onChange={(e) => filter({ type: e.target.value })}
                    >
                        <option value="">All types</option>
                        {[
                            'production_in',
                            'sale_out',
                            'wastage_out',
                            'transfer_in',
                            'transfer_out',
                            'adjustment',
                            'return_in',
                        ].map((type) => (
                            <option key={type}>{type}</option>
                        ))}
                    </select>
                </div>
                <Card className="rounded-2xl">
                    <CardContent className="divide-y p-0 md:p-4">
                        {movements.map((movement) => (
                            <div
                                key={movement.id}
                                className="grid gap-1 px-4 py-3 text-sm md:grid-cols-4"
                            >
                                <span>{movement.batch?.product?.name}</span>
                                <span>{movement.type}</span>
                                <span>{movement.quantity}</span>
                                <span className="text-muted-foreground">
                                    {movement.created_at}
                                </span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
