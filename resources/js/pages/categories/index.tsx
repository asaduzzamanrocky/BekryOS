import { Head, router } from '@inertiajs/react';
import { Plus, Tags } from 'lucide-react';
import { useState } from 'react';
import { CategoryFormModal } from '@/components/category-form-modal';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Pagination } from '@/components/pagination';
import { RowActions } from '@/components/row-actions';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { destroy } from '@/routes/categories';
import { displayDigits, t } from '@/lib/i18n';

type Category = {
    id: number;
    name: string;
    products_count: number;
};

type Props = {
    categories: {
        data: Category[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
    errors?: {
        category?: string;
    };
};

export default function CategoriesIndex({ categories, errors }: Props) {
    const items = categories.data;
    const formDialog = useRecordDialog<Category>();
    const deleteDialog = useRecordDialog<Category>();
    const [deleting, setDeleting] = useState(false);

    function deleteCategory() {
        if (!deleteDialog.record) {
            return;
        }

        router.visit(destroy(deleteDialog.record.id), {
            preserveScroll: true,
            preserveState: true,
            only: ['categories'],
            onStart: () => setDeleting(true),
            onFinish: () => {
                setDeleting(false);
                deleteDialog.close();
            },
        });
    }

    return (
        <>
            <Head title={t('Categories')} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={t('Categories')}
                    description={t(
                        'Organize the products sold by your bakery.',
                    )}
                    action={
                        <Button onClick={() => formDialog.show(null)}>
                            <Plus aria-hidden="true" />
                            {t('Add category')}
                        </Button>
                    }
                />

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {errors?.category && (
                            <p
                                role="alert"
                                className="border-b border-destructive/20 px-5 py-3 text-sm text-destructive"
                            >
                                {errors.category}
                            </p>
                        )}
                        {items.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title={t('No categories yet')}
                                    description={t(
                                        'Create a category before adding your first products.',
                                    )}
                                    icon={Tags}
                                />
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b bg-muted/50 text-muted-foreground">
                                        <tr>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Category')}
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                {t('Products')}
                                            </th>
                                            <th className="px-5 py-3 text-right font-medium">
                                                {t('Actions')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {items.map((category) => (
                                            <tr
                                                key={category.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-5 py-4 font-medium">
                                                    {category.name}
                                                </td>
                                                <td className="px-5 py-4 text-muted-foreground">
                                                    {displayDigits(
                                                        category.products_count,
                                                    )}
                                                </td>
                                                <td className="px-5 py-4">
                                                    <RowActions
                                                        name={category.name}
                                                        onEdit={() =>
                                                            formDialog.show(
                                                                category,
                                                            )
                                                        }
                                                        onDelete={() =>
                                                            deleteDialog.show(
                                                                category,
                                                            )
                                                        }
                                                    />
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                        {items.length > 0 && (
                            <Pagination
                                links={categories.links}
                                currentPage={categories.current_page}
                                lastPage={categories.last_page}
                            />
                        )}
                    </CardContent>
                </Card>
            </main>

            <CategoryFormModal
                key={formDialog.key}
                open={formDialog.open}
                category={formDialog.record}
                onClose={formDialog.close}
            />
            <ConfirmDialog
                open={deleteDialog.open}
                title={t('Delete :name?', {
                    name: deleteDialog.record?.name ?? '',
                })}
                description={t(
                    'This cannot be undone. A category that still has products cannot be deleted.',
                )}
                confirmLabel={t('Delete category')}
                processing={deleting}
                onConfirm={deleteCategory}
                onClose={deleteDialog.close}
            />
        </>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Categories', href: '/categories' }],
};
