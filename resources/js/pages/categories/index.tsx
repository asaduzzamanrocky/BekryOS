import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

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

    return (
        <>
            <Head title="Categories" />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title="Categories"
                    description="Organize the products sold by your bakery."
                    action={
                        <Button asChild>
                            <Link href="/categories/create">
                                <Plus aria-hidden="true" />
                                New category
                            </Link>
                        </Button>
                    }
                />

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {errors?.category && (
                            <p
                                role="alert"
                                className="border-b border-destructive/20 bg-destructive/5 px-5 py-3 text-sm text-destructive"
                            >
                                {errors.category}
                            </p>
                        )}
                        {items.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title="No categories yet"
                                    description="Create a category before adding your first products."
                                    icon={Pencil}
                                />
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b bg-muted/50 text-muted-foreground">
                                        <tr>
                                            <th className="px-5 py-3 font-medium">
                                                Category
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                Products
                                            </th>
                                            <th className="px-5 py-3 text-right font-medium">
                                                Actions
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
                                                    {category.products_count}
                                                </td>
                                                <td className="px-5 py-4">
                                                    <div className="flex justify-end gap-2">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Edit ${category.name}`}
                                                            asChild
                                                        >
                                                            <Link
                                                                href={`/categories/${category.id}/edit`}
                                                            >
                                                                <Pencil aria-hidden="true" />
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Delete ${category.name}`}
                                                            onClick={() => {
                                                                if (
                                                                    window.confirm(
                                                                        `Delete ${category.name}?`,
                                                                    )
                                                                ) {
                                                                    router.delete(
                                                                        `/categories/${category.id}`,
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            <Trash2 aria-hidden="true" />
                                                        </Button>
                                                    </div>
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
        </>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Categories', href: '/categories' }],
};
