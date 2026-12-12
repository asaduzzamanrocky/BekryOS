import { Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { ProductCard } from '@/components/product-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { t } from '@/lib/i18n';
import { usePosCart } from '@/pos/cart-store';
import type { PosCatalog } from '@/pos/types';

export function ProductBrowser({ catalog }: { catalog: PosCatalog }) {
    const addProduct = usePosCart((state) => state.addProduct);
    const [search, setSearch] = useState('');
    const [categoryId, setCategoryId] = useState<number | null>(null);
    const products = useMemo(() => {
        const query = search.trim().toLocaleLowerCase();

        return catalog.products.filter(
            (product) =>
                (categoryId === null || product.category_id === categoryId) &&
                (query === '' ||
                    product.name.toLocaleLowerCase().includes(query) ||
                    product.sku.toLocaleLowerCase().includes(query)),
        );
    }, [catalog, categoryId, search]);

    return (
        <section
            className="min-w-0 space-y-5"
            aria-label={t('Product catalog')}
        >
            <div className="relative">
                <Search
                    aria-hidden="true"
                    className="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    id="pos-search"
                    type="search"
                    aria-label={t('Search products')}
                    placeholder={t('Search products or SKU…')}
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    className="h-12 pl-12 text-base"
                />
            </div>

            <nav
                aria-label={t('Product categories')}
                className="flex gap-2 overflow-x-auto pb-1"
            >
                {[
                    { id: null, name: t('All items') },
                    ...catalog.categories,
                ].map((category) => (
                    <Button
                        key={category.id ?? 'all'}
                        type="button"
                        variant={
                            categoryId === category.id ? 'default' : 'outline'
                        }
                        aria-pressed={categoryId === category.id}
                        onClick={() => setCategoryId(category.id)}
                        className="min-h-12 shrink-0"
                    >
                        {category.name}
                    </Button>
                ))}
            </nav>

            {products.length === 0 ? (
                <EmptyState
                    title={t('No products found')}
                    description={t('Try another search or category.')}
                    icon={Search}
                />
            ) : (
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    {products.map((product) => (
                        <ProductCard
                            key={product.id}
                            name={product.name}
                            category={product.category}
                            pricePaisa={product.price_paisa}
                            currencyCode={catalog.tenant.currency_code}
                            imageUrl={product.image_url}
                            action={
                                <Button
                                    type="button"
                                    onClick={() => addProduct(product)}
                                    aria-label={t('Add :name', {
                                        name: product.name,
                                    })}
                                    className="min-h-12 w-full"
                                >
                                    <Plus aria-hidden="true" />
                                    {t('Add')}
                                </Button>
                            }
                        />
                    ))}
                </div>
            )}
        </section>
    );
}
