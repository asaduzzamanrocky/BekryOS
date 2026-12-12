import { useForm, usePage } from '@inertiajs/react';
import { FormField } from '@/components/form-field';
import { FormModal } from '@/components/form-modal';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/products';
import type { PriceBranch, Product } from '@/types';

type Props = {
    open: boolean;
    product: Product | null;
    categories: { id: number; name: string }[];
    /** The active branch, or every branch in the "All branches" view. */
    priceBranches: PriceBranch[];
    onClose: () => void;
};

export function ProductFormModal({
    open,
    product,
    categories,
    priceBranches,
    onClose,
}: Props) {
    const { tenant, allBranches } = usePage().props;
    const initialPrices: Record<string, string> = Object.fromEntries(
        priceBranches.map((branch) => [
            branch.id,
            product?.prices[branch.id] ?? '',
        ]),
    );
    const form = useForm({
        name: product?.name ?? '',
        sku: product?.sku ?? '',
        category_id: product ? String(product.category_id) : '',
        image_url: product?.image_url ?? '',
        is_active: product?.is_active ?? true,
        prices: initialPrices,
    });
    const errors: Partial<Record<string, string>> = form.errors;
    const currency = tenant?.currency_code ?? 'BDT';

    function submit() {
        form.transform(({ prices, ...data }) =>
            allBranches
                ? { ...data, prices }
                : { ...data, price: prices[priceBranches[0].id] },
        );
        form.submit(product ? update(product.id) : store(), {
            preserveScroll: true,
            preserveState: true,
            only: ['products'],
            onSuccess: onClose,
        });
    }

    return (
        <FormModal
            open={open}
            title={product ? 'Edit product' : 'Add product'}
            description={
                allBranches
                    ? 'Set a price for each shop. Leave a price empty if the product is not sold there.'
                    : `The price applies to ${priceBranches[0]?.name}.`
            }
            submitLabel={product ? 'Save changes' : 'Add product'}
            isDirty={form.isDirty}
            processing={form.processing}
            onSubmit={submit}
            onClose={onClose}
        >
            <div className="grid gap-5 sm:grid-cols-2">
                <FormField
                    id="product-name"
                    label="Product name"
                    error={errors.name}
                    className="sm:col-span-2"
                >
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            maxLength={150}
                            required
                        />
                    )}
                </FormField>

                <FormField id="product-sku" label="SKU" error={errors.sku}>
                    {(field) => (
                        <Input
                            {...field}
                            value={form.data.sku}
                            onChange={(event) =>
                                form.setData('sku', event.target.value)
                            }
                            maxLength={64}
                            required
                        />
                    )}
                </FormField>

                <FormField
                    id="product-category"
                    label="Category"
                    error={errors.category_id}
                >
                    {(field) => (
                        <select
                            {...field}
                            value={form.data.category_id}
                            onChange={(event) =>
                                form.setData('category_id', event.target.value)
                            }
                            required
                            className="h-11 w-full min-w-0 rounded-md border border-input bg-card px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive md:text-sm"
                        >
                            <option value="" disabled>
                                {categories.length === 0
                                    ? 'Add a category first'
                                    : 'Choose a category'}
                            </option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    )}
                </FormField>

                {priceBranches.map((branch) => (
                    <FormField
                        key={branch.id}
                        id={`product-price-${branch.id}`}
                        label={
                            allBranches
                                ? `${branch.name} price (${currency})`
                                : `Price (${currency})`
                        }
                        error={
                            allBranches
                                ? errors[`prices.${branch.id}`]
                                : errors.price
                        }
                        className={
                            priceBranches.length === 1 ? 'sm:col-span-2' : ''
                        }
                    >
                        {(field) => (
                            <Input
                                {...field}
                                type="number"
                                inputMode="decimal"
                                min="0"
                                step="0.01"
                                value={form.data.prices[branch.id]}
                                onChange={(event) =>
                                    form.setData('prices', {
                                        ...form.data.prices,
                                        [branch.id]: event.target.value,
                                    })
                                }
                                required={!allBranches}
                            />
                        )}
                    </FormField>
                ))}

                <FormField
                    id="product-image"
                    label="Image URL (optional)"
                    error={errors.image_url}
                    className="sm:col-span-2"
                >
                    {(field) => (
                        <Input
                            {...field}
                            type="url"
                            value={form.data.image_url}
                            onChange={(event) =>
                                form.setData('image_url', event.target.value)
                            }
                        />
                    )}
                </FormField>

                <Label
                    htmlFor="product-active"
                    className="flex min-h-11 cursor-pointer items-center gap-3 sm:col-span-2"
                >
                    <Checkbox
                        id="product-active"
                        checked={form.data.is_active}
                        onCheckedChange={(checked) =>
                            form.setData('is_active', checked === true)
                        }
                    />
                    Active (can be sold in the POS)
                </Label>
            </div>
        </FormModal>
    );
}
