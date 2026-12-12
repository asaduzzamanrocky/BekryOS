import { Head, Link, router } from '@inertiajs/react';
import { CakeSlice, Pencil, Plus, Trash2 } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { Pagination } from '@/components/pagination';
import { PageHeader } from '@/components/page-header';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Product = {
    id: number;
    name: string;
    sku: string;
    image_url: string | null;
    is_active: boolean;
    category: string;
    price: string | null;
};

type Props = {
    products: {
        data: Product[];
        links: { url: string | null }[];
        current_page: number;
        last_page: number;
    };
};

export default function ProductsIndex({ products }: Props) {
    const items = products.data;

    return (
        <>
            <Head title="Products" />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title="Products"
                    description="Manage the bakery catalog and the active branch's prices."
                    action={
                        <Button asChild>
                            <Link href="/products/create">
                                <Plus aria-hidden="true" />
                                New product
                            </Link>
                        </Button>
                    }
                />

                <Card className="overflow-hidden rounded-2xl border-border/70 py-0 shadow-sm">
                    <CardContent className="p-0">
                        {items.length === 0 ? (
                            <div className="p-5">
                                <EmptyState
                                    title="No products yet"
                                    description="Add bakery items to start building your catalog."
                                    icon={CakeSlice}
                                />
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b bg-muted/50 text-muted-foreground">
                                        <tr>
                                            <th className="px-5 py-3 font-medium">
                                                Product
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                Category
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                Branch price
                                            </th>
                                            <th className="px-5 py-3 font-medium">
                                                Status
                                            </th>
                                            <th className="px-5 py-3 text-right font-medium">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {items.map((product) => (
                                            <tr
                                                key={product.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-5 py-4">
                                                    <div className="flex items-center gap-3">
                                                        {product.image_url ? (
                                                            <img
                                                                src={
                                                                    product.image_url
                                                                }
                                                                alt=""
                                                                className="size-10 rounded-lg object-cover"
                                                            />
                                                        ) : (
                                                            <span className="flex size-10 items-center justify-center rounded-lg bg-muted text-primary">
                                                                <CakeSlice
                                                                    aria-hidden="true"
                                                                    className="size-5"
                                                                />
                                                            </span>
                                                        )}
                                                        <div>
                                                            <p className="font-medium">
                                                                {product.name}
                                                            </p>
                                                            <p className="text-xs text-muted-foreground">
                                                                {product.sku}
                                                            </p>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td className="px-5 py-4 text-muted-foreground">
                                                    {product.category}
                                                </td>
                                                <td className="px-5 py-4 font-medium">
                                                    {product.price === null ? (
                                                        'Not set'
                                                    ) : (
                                                        <MoneyText
                                                            amountPaisa={Math.round(
                                                                Number(
                                                                    product.price,
                                                                ) * 100,
                                                            )}
                                                        />
                                                    )}
                                                </td>
                                                <td className="px-5 py-4">
                                                    <StatusBadge
                                                        status={
                                                            product.is_active
                                                                ? 'active'
                                                                : 'inactive'
                                                        }
                                                    />
                                                </td>
                                                <td className="px-5 py-4">
                                                    <div className="flex justify-end gap-2">
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Edit ${product.name}`}
                                                            asChild
                                                        >
                                                            <Link
                                                                href={`/products/${product.id}/edit`}
                                                            >
                                                                <Pencil aria-hidden="true" />
                                                            </Link>
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={`Delete ${product.name}`}
                                                            onClick={() => {
                                                                if (
                                                                    window.confirm(
                                                                        `Delete ${product.name}?`,
                                                                    )
                                                                ) {
                                                                    router.delete(
                                                                        `/products/${product.id}`,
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
                                links={products.links}
                                currentPage={products.current_page}
                                lastPage={products.last_page}
                            />
                        )}
                    </CardContent>
                </Card>
            </main>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: '/products' }],
};
