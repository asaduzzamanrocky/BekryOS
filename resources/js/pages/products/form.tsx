import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type CategoryOption = {
    id: number;
    name: string;
};

type ProductValues = {
    id: number;
    category_id: number;
    name: string;
    sku: string;
    image_url: string | null;
    is_active: boolean;
    price: string | null;
};

type Props = {
    product: ProductValues | null;
    categories: CategoryOption[];
    branchName: string;
};

export default function ProductForm({
    product,
    categories,
    branchName,
}: Props) {
    const form = useForm({
        category_id: product ? String(product.category_id) : '',
        name: product?.name ?? '',
        sku: product?.sku ?? '',
        image_url: product?.image_url ?? '',
        is_active: product?.is_active ?? true,
        price: product?.price ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (product) {
            form.put(`/products/${product.id}`);
        } else {
            form.post('/products');
        }
    }

    return (
        <>
            <Head title={product ? 'Edit product' : 'New product'} />
            <main className="space-y-6 p-4 md:p-8">
                <PageHeader
                    title={product ? 'Edit product' : 'New product'}
                    description={`Set the price for ${branchName}.`}
                />
                <Card className="max-w-3xl rounded-2xl border-border/70 shadow-sm">
                    <CardContent className="p-6">
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid gap-5 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Product name</Label>
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={150}
                                        required
                                    />
                                    {form.errors.name && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.name}
                                        </p>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="sku">SKU</Label>
                                    <Input
                                        id="sku"
                                        value={form.data.sku}
                                        onChange={(event) =>
                                            form.setData(
                                                'sku',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={64}
                                        required
                                    />
                                    {form.errors.sku && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.sku}
                                        </p>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="category_id">
                                        Category
                                    </Label>
                                    <select
                                        id="category_id"
                                        value={form.data.category_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'category_id',
                                                event.target.value,
                                            )
                                        }
                                        required
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="" disabled>
                                            Choose a category
                                        </option>
                                        {categories.map((category) => (
                                            <option
                                                key={category.id}
                                                value={category.id}
                                            >
                                                {category.name}
                                            </option>
                                        ))}
                                    </select>
                                    {form.errors.category_id && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.category_id}
                                        </p>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="price">Price (BDT)</Label>
                                    <Input
                                        id="price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={form.data.price}
                                        onChange={(event) =>
                                            form.setData(
                                                'price',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />
                                    {form.errors.price && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.price}
                                        </p>
                                    )}
                                </div>
                                <div className="grid gap-2 md:col-span-2">
                                    <Label htmlFor="image_url">
                                        Image URL (optional)
                                    </Label>
                                    <Input
                                        id="image_url"
                                        type="url"
                                        value={form.data.image_url}
                                        onChange={(event) =>
                                            form.setData(
                                                'image_url',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    {form.errors.image_url && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.image_url}
                                        </p>
                                    )}
                                </div>
                                <label className="flex items-center gap-2 text-sm md:col-span-2">
                                    <input
                                        type="checkbox"
                                        checked={form.data.is_active}
                                        onChange={(event) =>
                                            form.setData(
                                                'is_active',
                                                event.target.checked,
                                            )
                                        }
                                        className="size-4 accent-primary"
                                    />
                                    Active in the catalog
                                </label>
                            </div>
                            <div className="flex justify-end gap-3">
                                <Button variant="outline" asChild>
                                    <Link href="/products">Cancel</Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {product
                                        ? 'Save product'
                                        : 'Create product'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
