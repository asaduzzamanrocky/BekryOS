import { useEffect, useMemo, useState } from 'react';
import {
    LoaderCircle,
    Minus,
    Plus,
    Search,
    ShoppingBag,
    Trash2,
} from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { ProductCard } from '@/components/product-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { usePosCart, type CartLine } from '@/pos/cart-store';
import type { PosCatalog, PosReceipt } from '@/pos/types';

const MAX_AMOUNT_PAISA = 999_999_999_999;

function parsePaisa(value: string): number | null {
    if (value === '') {
        return 0;
    }

    if (!/^\d{1,10}(?:\.\d{0,2})?$/.test(value)) {
        return null;
    }

    const [whole, fraction = ''] = value.split('.');

    return Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
}

function formatCurrency(amountPaisa: number, currencyCode: string): string {
    return new Intl.NumberFormat('en-BD', {
        style: 'currency',
        currency: currencyCode,
        currencyDisplay: 'narrowSymbol',
    }).format(amountPaisa / 100);
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null;
}

function isPosCatalog(value: unknown): value is PosCatalog {
    return (
        isRecord(value) &&
        isRecord(value.tenant) &&
        typeof value.tenant.name === 'string' &&
        typeof value.tenant.currency_code === 'string' &&
        isRecord(value.branch) &&
        typeof value.branch.id === 'number' &&
        Array.isArray(value.categories) &&
        value.categories.every(
            (category) =>
                isRecord(category) &&
                typeof category.id === 'number' &&
                typeof category.name === 'string',
        ) &&
        Array.isArray(value.products) &&
        value.products.every(
            (product) =>
                isRecord(product) &&
                typeof product.id === 'number' &&
                typeof product.name === 'string' &&
                typeof product.sku === 'string' &&
                typeof product.category_id === 'number' &&
                typeof product.category === 'string' &&
                typeof product.price_paisa === 'number',
        )
    );
}

function isPosReceipt(value: unknown): value is PosReceipt {
    return (
        isRecord(value) &&
        typeof value.uuid === 'string' &&
        typeof value.invoice_no === 'string' &&
        typeof value.total_paisa === 'number' &&
        typeof value.change_paisa === 'number' &&
        Array.isArray(value.items) &&
        value.items.every(
            (item) =>
                isRecord(item) &&
                typeof item.name === 'string' &&
                typeof item.quantity === 'number' &&
                typeof item.unit_price_paisa === 'number' &&
                typeof item.line_total_paisa === 'number',
        )
    );
}

function errorMessage(value: unknown): string {
    if (!isRecord(value)) {
        return 'The checkout could not be completed.';
    }

    const errors = isRecord(value.errors) ? value.errors : {};
    const firstError = Object.values(errors)
        .flatMap((messages) => (Array.isArray(messages) ? messages : []))
        .find((message): message is string => typeof message === 'string');

    return (
        firstError ??
        (typeof value.message === 'string' ? value.message : null) ??
        'The checkout could not be completed.'
    );
}

export default function PosApp() {
    const [catalog, setCatalog] = useState<PosCatalog | null>(null);
    const [loadError, setLoadError] = useState<string | null>(null);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [categoryId, setCategoryId] = useState<number | null>(null);
    const [discountInput, setDiscountInput] = useState('');
    const [cashInput, setCashInput] = useState('');
    const [checkoutError, setCheckoutError] = useState<string | null>(null);
    const [checkingOut, setCheckingOut] = useState(false);
    const [receipt, setReceipt] = useState<PosReceipt | null>(null);
    const items = usePosCart((state) => state.items);
    const discountPaisa = usePosCart((state) => state.discountPaisa);
    const addProduct = usePosCart((state) => state.addProduct);
    const decreaseQuantity = usePosCart((state) => state.decreaseQuantity);
    const removeProduct = usePosCart((state) => state.removeProduct);
    const setDiscountPaisa = usePosCart((state) => state.setDiscountPaisa);
    const clearCart = usePosCart((state) => state.clearCart);

    useEffect(() => {
        const controller = new AbortController();

        async function loadCatalog() {
            try {
                const response = await fetch('/api/v1/pos/catalog', {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    throw new Error(
                        response.status === 401
                            ? 'Your session expired. Sign in again to open the POS.'
                            : 'Unable to load the branch product catalog.',
                    );
                }

                const data: unknown = await response.json().catch(() => null);

                if (!isPosCatalog(data)) {
                    throw new Error('The branch catalog response was invalid.');
                }

                setCatalog(data);
            } catch (error) {
                if (!controller.signal.aborted) {
                    setLoadError(
                        error instanceof Error
                            ? error.message
                            : 'Unable to load the branch product catalog.',
                    );
                }
            } finally {
                if (!controller.signal.aborted) {
                    setLoading(false);
                }
            }
        }

        void loadCatalog();

        return () => controller.abort();
    }, []);

    const subtotalPaisa = useMemo(
        () =>
            items.reduce(
                (total, item) =>
                    total + item.product.price_paisa * item.quantity,
                0,
            ),
        [items],
    );
    const discountAmount = parsePaisa(discountInput);
    const cashTenderedPaisa = parsePaisa(cashInput);
    const totalDiscountPaisa = discountPaisa;
    const totalPaisa = subtotalPaisa - totalDiscountPaisa;
    const totalExceedsLimit = subtotalPaisa > MAX_AMOUNT_PAISA;
    const changePaisa =
        cashTenderedPaisa === null
            ? 0
            : Math.max(0, cashTenderedPaisa - totalPaisa);
    const filteredProducts = useMemo(() => {
        const products = catalog?.products ?? [];
        const query = search.trim().toLocaleLowerCase();

        return products.filter((product) => {
            const matchesCategory =
                categoryId === null || product.category_id === categoryId;
            const matchesSearch =
                query === '' ||
                product.name.toLocaleLowerCase().includes(query) ||
                product.sku.toLocaleLowerCase().includes(query);

            return matchesCategory && matchesSearch;
        });
    }, [catalog, categoryId, search]);

    function clearSale() {
        clearCart();
        setDiscountInput('');
        setCashInput('');
        setCheckoutError(null);
    }

    function addToCart(product: PosCatalog['products'][number]) {
        setReceipt(null);
        addProduct(product);
    }

    async function checkout() {
        if (
            !catalog ||
            items.length === 0 ||
            totalExceedsLimit ||
            discountAmount === null ||
            cashTenderedPaisa === null ||
            discountAmount > subtotalPaisa ||
            cashTenderedPaisa < totalPaisa
        ) {
            return;
        }

        const csrfToken = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;

        if (!csrfToken) {
            setCheckoutError(
                'Could not verify the checkout request. Reload and try again.',
            );
            return;
        }

        setCheckingOut(true);
        setCheckoutError(null);

        try {
            const response = await fetch('/api/v1/pos/sales', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    items: items.map((item) => ({
                        product_id: item.product.id,
                        quantity: item.quantity,
                    })),
                    discount_paisa: discountAmount,
                    cash_tendered_paisa: cashTenderedPaisa,
                }),
            });
            const data: unknown = await response.json().catch(() => null);

            if (!response.ok) {
                setCheckoutError(errorMessage(data));
                return;
            }

            if (!isPosReceipt(data)) {
                throw new Error(
                    'The checkout response did not include receipt details.',
                );
            }

            setReceipt(data);
            clearCart();
            setDiscountInput('');
            setCashInput('');
        } catch (error) {
            setCheckoutError(
                error instanceof Error
                    ? error.message
                    : 'The checkout request failed. Please try again.',
            );
        } finally {
            setCheckingOut(false);
        }
    }

    if (loading) {
        return (
            <main className="flex min-h-screen items-center justify-center">
                <p className="flex items-center gap-3 text-muted-foreground">
                    <LoaderCircle
                        className="size-5 animate-spin"
                        aria-hidden="true"
                    />
                    Loading branch catalog...
                </p>
            </main>
        );
    }

    if (loadError || !catalog) {
        return (
            <main className="mx-auto flex min-h-screen max-w-xl items-center px-4">
                <EmptyState
                    title="POS unavailable"
                    description={
                        loadError ?? 'The catalog could not be loaded.'
                    }
                    icon={ShoppingBag}
                    action={
                        <Button onClick={() => window.location.reload()}>
                            Reload POS
                        </Button>
                    }
                />
            </main>
        );
    }

    return (
        <main className="min-h-screen bg-background p-4 md:p-6">
            <div className="mx-auto max-w-[1600px] space-y-6">
                <header className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-muted-foreground">
                            {catalog.tenant.name}
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Point of Sale
                        </h1>
                    </div>
                    <div className="flex items-center gap-3">
                        <p className="rounded-xl bg-muted px-4 py-3 text-sm font-medium">
                            {catalog.branch.name} ({catalog.branch.code})
                        </p>
                        <Button variant="outline" asChild className="min-h-12">
                            <a href="/dashboard">Exit POS</a>
                        </Button>
                    </div>
                </header>

                {receipt && (
                    <Card
                        role="status"
                        className="border-emerald-500/30 bg-emerald-500/5"
                    >
                        <CardContent className="flex flex-wrap items-center justify-between gap-4 p-5">
                            <div>
                                <p className="font-semibold">Sale completed</p>
                                <p className="text-sm text-muted-foreground">
                                    {receipt.invoice_no} ·{' '}
                                    {formatCurrency(
                                        receipt.total_paisa,
                                        receipt.currency_code,
                                    )}
                                </p>
                            </div>
                            <div className="flex flex-wrap gap-3">
                                <Button
                                    variant="outline"
                                    asChild
                                    className="min-h-12"
                                >
                                    <a href={`/pos/receipt/${receipt.uuid}`}>
                                        View / Print receipt
                                    </a>
                                </Button>
                                <Button
                                    onClick={() => setReceipt(null)}
                                    className="min-h-12"
                                >
                                    New sale
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                )}

                <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
                    <section
                        className="min-w-0 space-y-5"
                        aria-label="Product catalog"
                    >
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                aria-label="Search products"
                                placeholder="Search products or SKU..."
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                className="h-12 pl-12 text-base"
                            />
                        </div>

                        <nav
                            aria-label="Product categories"
                            className="flex gap-2 overflow-x-auto pb-1"
                        >
                            <Button
                                type="button"
                                variant={
                                    categoryId === null ? 'default' : 'outline'
                                }
                                onClick={() => setCategoryId(null)}
                                className="min-h-12 shrink-0"
                            >
                                All items
                            </Button>
                            {catalog.categories.map((category) => (
                                <Button
                                    key={category.id}
                                    type="button"
                                    variant={
                                        categoryId === category.id
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setCategoryId(category.id)}
                                    className="min-h-12 shrink-0"
                                >
                                    {category.name}
                                </Button>
                            ))}
                        </nav>

                        {filteredProducts.length === 0 ? (
                            <EmptyState
                                title="No products found"
                                description="Try another search or category."
                                icon={Search}
                            />
                        ) : (
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
                                {filteredProducts.map((product) => (
                                    <ProductCard
                                        key={product.id}
                                        name={product.name}
                                        category={product.category}
                                        pricePaisa={product.price_paisa}
                                        imageUrl={product.image_url}
                                        action={
                                            <Button
                                                type="button"
                                                onClick={() =>
                                                    addToCart(product)
                                                }
                                                className="min-h-12 w-full"
                                            >
                                                <Plus aria-hidden="true" />
                                                Add
                                            </Button>
                                        }
                                    />
                                ))}
                            </div>
                        )}
                    </section>

                    <Card className="rounded-2xl border-border/70 shadow-sm xl:sticky xl:top-4">
                        <CardHeader className="flex flex-row items-center justify-between space-y-0">
                            <CardTitle className="flex items-center gap-2">
                                <ShoppingBag
                                    aria-hidden="true"
                                    className="size-5"
                                />
                                Current sale
                            </CardTitle>
                            {items.length > 0 && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={clearSale}
                                    className="min-h-12"
                                >
                                    Clear
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="space-y-5">
                            {receipt ? (
                                <div className="space-y-4 rounded-xl bg-muted/50 p-4">
                                    <p className="text-sm font-medium">
                                        Change due
                                    </p>
                                    <p className="text-3xl font-semibold">
                                        {formatCurrency(
                                            receipt.change_paisa,
                                            receipt.currency_code,
                                        )}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {receipt.items.length} line item
                                        {receipt.items.length === 1
                                            ? ''
                                            : 's'}{' '}
                                        recorded.
                                    </p>
                                </div>
                            ) : items.length === 0 ? (
                                <EmptyState
                                    title="Cart is empty"
                                    description="Choose products from the catalog to begin a sale."
                                    icon={ShoppingBag}
                                    className="px-3 py-8"
                                />
                            ) : (
                                <div className="max-h-[36vh] space-y-3 overflow-y-auto pr-1">
                                    {items.map((item) => (
                                        <CartRow
                                            key={item.product.id}
                                            item={item}
                                            currencyCode={
                                                catalog.tenant.currency_code
                                            }
                                            onDecrease={() =>
                                                decreaseQuantity(
                                                    item.product.id,
                                                )
                                            }
                                            onIncrease={() =>
                                                addToCart(item.product)
                                            }
                                            onRemove={() =>
                                                removeProduct(item.product.id)
                                            }
                                        />
                                    ))}
                                </div>
                            )}

                            {!receipt && items.length > 0 && (
                                <div className="space-y-4 border-t pt-4">
                                    <div className="flex justify-between text-sm">
                                        <span className="text-muted-foreground">
                                            Subtotal
                                        </span>
                                        <MoneyText
                                            amountPaisa={subtotalPaisa}
                                            currencyCode={
                                                catalog.tenant.currency_code
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="discount">
                                            Discount (
                                            {catalog.tenant.currency_code},
                                            optional)
                                        </Label>
                                        <Input
                                            id="discount"
                                            inputMode="decimal"
                                            placeholder="0.00"
                                            value={discountInput}
                                            onChange={(event) => {
                                                const value =
                                                    event.target.value;
                                                setDiscountInput(value);
                                                const parsed =
                                                    parsePaisa(value);

                                                if (parsed !== null) {
                                                    setDiscountPaisa(parsed);
                                                }
                                            }}
                                            aria-invalid={
                                                discountAmount === null ||
                                                discountAmount > subtotalPaisa
                                            }
                                            className="h-12"
                                        />
                                        {discountAmount === null ||
                                        discountAmount > subtotalPaisa ? (
                                            <p className="text-sm text-destructive">
                                                Enter a valid discount no
                                                greater than the subtotal.
                                            </p>
                                        ) : null}
                                        {totalExceedsLimit && (
                                            <p className="text-sm text-destructive">
                                                This sale exceeds the supported
                                                total.
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex justify-between border-t pt-4 text-lg font-semibold">
                                        <span>Total due</span>
                                        <span>
                                            {formatCurrency(
                                                totalPaisa,
                                                catalog.tenant.currency_code,
                                            )}
                                        </span>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="cash-tendered">
                                            Cash tendered (
                                            {catalog.tenant.currency_code})
                                        </Label>
                                        <Input
                                            id="cash-tendered"
                                            inputMode="decimal"
                                            placeholder="0.00"
                                            value={cashInput}
                                            onChange={(event) =>
                                                setCashInput(event.target.value)
                                            }
                                            aria-invalid={
                                                cashTenderedPaisa === null ||
                                                cashTenderedPaisa < totalPaisa
                                            }
                                            className="h-12"
                                        />
                                    </div>
                                    <div className="flex justify-between text-sm">
                                        <span className="text-muted-foreground">
                                            Change
                                        </span>
                                        <span>
                                            {formatCurrency(
                                                changePaisa,
                                                catalog.tenant.currency_code,
                                            )}
                                        </span>
                                    </div>
                                    {checkoutError && (
                                        <p
                                            role="alert"
                                            className="text-sm text-destructive"
                                        >
                                            {checkoutError}
                                        </p>
                                    )}
                                    <Button
                                        type="button"
                                        onClick={() => void checkout()}
                                        disabled={
                                            checkingOut ||
                                            items.length === 0 ||
                                            totalExceedsLimit ||
                                            discountAmount === null ||
                                            discountAmount > subtotalPaisa ||
                                            cashTenderedPaisa === null ||
                                            cashTenderedPaisa < totalPaisa
                                        }
                                        className="min-h-14 w-full text-base"
                                    >
                                        {checkingOut ? (
                                            <>
                                                <LoaderCircle
                                                    aria-hidden="true"
                                                    className="size-5 animate-spin"
                                                />
                                                Processing...
                                            </>
                                        ) : (
                                            'Pay'
                                        )}
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </main>
    );
}

function CartRow({
    item,
    currencyCode,
    onDecrease,
    onIncrease,
    onRemove,
}: {
    item: CartLine;
    currencyCode: string;
    onDecrease: () => void;
    onIncrease: () => void;
    onRemove: () => void;
}) {
    return (
        <div className="rounded-xl border p-3">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="truncate font-medium">{item.product.name}</p>
                    <p className="text-xs text-muted-foreground">
                        {formatCurrency(item.product.price_paisa, currencyCode)}{' '}
                        each
                    </p>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={`Remove ${item.product.name}`}
                    onClick={onRemove}
                    className="size-12 shrink-0"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </div>
            <div className="mt-2 flex items-center justify-between">
                <div className="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label={`Decrease ${item.product.name} quantity`}
                        onClick={onDecrease}
                        disabled={item.quantity <= 1}
                        className="size-12"
                    >
                        <Minus aria-hidden="true" />
                    </Button>
                    <span className="min-w-8 text-center font-medium">
                        {item.quantity}
                    </span>
                    <Button
                        type="button"
                        variant="outline"
                        size="icon"
                        aria-label={`Increase ${item.product.name} quantity`}
                        onClick={onIncrease}
                        disabled={item.quantity >= 999}
                        className="size-12"
                    >
                        <Plus aria-hidden="true" />
                    </Button>
                </div>
                <span className="font-semibold">
                    {formatCurrency(
                        item.product.price_paisa * item.quantity,
                        currencyCode,
                    )}
                </span>
            </div>
        </div>
    );
}
