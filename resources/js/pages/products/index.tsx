import { Head, router, usePage } from '@inertiajs/react';
import { CakeSlice, Plus } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { ProductFormModal } from '@/components/product-form-modal';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { destroy } from '@/routes/products';
import type { PriceBranch, Product } from '@/types';
import { t } from '@/lib/i18n';

type Props = {
    products: {
        data: Product[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
    categories: { id: number; name: string }[];
    priceBranches: PriceBranch[];
};

export default function ProductsIndex({
    products,
    categories,
    priceBranches,
}: Props) {
    const { allBranches } = usePage().props;
    const items = products.data;
    const formDialog = useRecordDialog<Product>();
    const deleteDialog = useRecordDialog<Product>();
    const [deleting, setDeleting] = useState(false);

    function deleteProduct() {
        if (!deleteDialog.record) {
            return;
        }

        router.visit(destroy(deleteDialog.record.id), {
            preserveScroll: true,
            preserveState: true,
            only: ['products'],
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });
    }

    return (
        <>
            <Head title={t('Products')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Products')}
                    description={
                        allBranches
                            ? t(
                                  'Manage the bakery catalog and the prices for every shop.',
                              )
                            : t(
                                  'Manage the bakery catalog and the prices for :branch.',
                                  { branch: priceBranches[0]?.name ?? '' },
                              )
                    }
                    action={
                        <Button onClick={() => formDialog.show(null)}>
                            <Plus aria-hidden="true" />
                            {t('Add product')}
                        </Button>
                    }
                />

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {items.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title={t('No products yet')}
                                    description={t(
                                        'Add bakery items to start building your catalog.',
                                    )}
                                    icon={CakeSlice}
                                    animated
                                />
                            </div>
                        ) : (
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th className="px-5 py-3 font-medium">
                                            {t('Product')}
                                        </th>
                                        <th className="hidden px-5 py-3 font-medium lg:table-cell">
                                            {t('Category')}
                                        </th>
                                        {priceBranches.map((branch) => (
                                            <th
                                                key={branch.id}
                                                className="hidden px-5 py-3 font-medium lg:table-cell"
                                            >
                                                {allBranches
                                                    ? branch.name
                                                    : t('Price')}
                                            </th>
                                        ))}
                                        <th className="hidden px-5 py-3 font-medium lg:table-cell">
                                            {t('Status')}
                                        </th>
                                        <th className="px-5 py-3 text-right font-medium">
                                            {t('Actions')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {items.map((product) => (
                                        <tr
                                            key={product.id}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-5 py-3">
                                                <ProductSummary
                                                    product={product}
                                                    priceBranches={
                                                        priceBranches
                                                    }
                                                    showBranchNames={
                                                        allBranches
                                                    }
                                                />
                                            </td>
                                            <td className="hidden px-5 py-3 text-muted-foreground lg:table-cell">
                                                {product.category}
                                            </td>
                                            {priceBranches.map((branch) => (
                                                <td
                                                    key={branch.id}
                                                    className="hidden px-5 py-3 font-medium lg:table-cell"
                                                >
                                                    <BranchPrice
                                                        price={
                                                            product.prices[
                                                                branch.id
                                                            ]
                                                        }
                                                    />
                                                </td>
                                            ))}
                                            <td className="hidden px-5 py-3 lg:table-cell">
                                                <StatusBadge
                                                    status={
                                                        product.is_active
                                                            ? 'active'
                                                            : 'inactive'
                                                    }
                                                />
                                            </td>
                                            <td className="py-3 pr-2 pl-0 lg:px-3">
                                                <RowActions
                                                    name={product.name}
                                                    onEdit={() =>
                                                        formDialog.show(product)
                                                    }
                                                    onDelete={() =>
                                                        deleteDialog.show(
                                                            product,
                                                        )
                                                    }
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                        {items.length > 0 && (
                            <Pagination
                                links={products.links}
                                currentPage={products.current_page}
                                lastPage={products.last_page}
                            />
                        )}
                    </CardContent>
                </Card>
            </main>

            <ProductFormModal
                key={formDialog.key}
                open={formDialog.open}
                product={formDialog.record}
                categories={categories}
                priceBranches={priceBranches}
                onClose={formDialog.close}
            />
            <ConfirmDialog
                open={deleteDialog.open}
                title={t('Delete :name?', {
                    name: deleteDialog.record?.name ?? '',
                })}
                description={t(
                    'It will be removed from every shop. Past sales and receipts are kept. To only stop selling it, edit the product and turn off Active.',
                )}
                confirmLabel={t('Delete product')}
                processing={deleting}
                onConfirm={deleteProduct}
                onClose={deleteDialog.close}
            />
        </>
    );
}

/** On small screens this also carries what has its own column on desktop. */
function ProductSummary({
    product,
    priceBranches,
    showBranchNames,
}: {
    product: Product;
    priceBranches: PriceBranch[];
    showBranchNames: boolean;
}) {
    return (
        <div className="flex items-center gap-3">
            {product.image_url ? (
                <img
                    src={product.image_url}
                    alt=""
                    className="size-10 shrink-0 rounded-lg object-cover"
                />
            ) : (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted text-primary">
                    <CakeSlice aria-hidden="true" className="size-5" />
                </span>
            )}
            <div className="min-w-0 space-y-1">
                <p className="font-medium wrap-anywhere">{product.name}</p>
                <p className="text-xs text-muted-foreground">
                    {product.sku}
                    <span className="lg:hidden"> · {product.category}</span>
                </p>
                <div className="space-y-1 lg:hidden">
                    {priceBranches.map((branch) => (
                        <p key={branch.id}>
                            {showBranchNames && (
                                <span className="text-muted-foreground">
                                    {branch.name}:{' '}
                                </span>
                            )}
                            <BranchPrice price={product.prices[branch.id]} />
                        </p>
                    ))}
                    {!product.is_active && <StatusBadge status="inactive" />}
                </div>
            </div>
        </div>
    );
}

function BranchPrice({ price }: { price: string | undefined }) {
    const { tenant } = usePage().props;

    return price === undefined ? (
        <span className="text-muted-foreground">{t('Not set')}</span>
    ) : (
        <MoneyText
            amountPaisa={Math.round(Number(price) * 100)}
            currencyCode={tenant?.currency_code}
        />
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: '/products' }],
};
