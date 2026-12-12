import { LoaderCircle, ShoppingBag } from 'lucide-react';
import { useEffect, useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { HttpError, requestJson } from '@/lib/http';
import { displayDigits, t } from '@/lib/i18n';
import { CartPanel } from '@/pos/cart-panel';
import { usePosCart } from '@/pos/cart-store';
import { PosHeader } from '@/pos/pos-header';
import { ProductBrowser } from '@/pos/product-browser';
import { SaleCompleted } from '@/pos/sale-completed';
import type { PosCatalog, PosReceipt } from '@/pos/types';

export default function PosApp() {
    const [catalog, setCatalog] = useState<PosCatalog | null>(null);
    const [loadError, setLoadError] = useState<string | null>(null);

    useEffect(() => {
        const controller = new AbortController();

        requestJson(
            'GET',
            '/api/v1/pos/catalog',
            undefined,
            controller.signal,
        ).then(
            (data) => setCatalog(data as PosCatalog),
            (error: unknown) => {
                if (!controller.signal.aborted) {
                    setLoadError(
                        error instanceof HttpError
                            ? error.message
                            : t('Something went wrong. Please try again.'),
                    );
                }
            },
        );

        return () => controller.abort();
    }, []);

    if (loadError) {
        return (
            <main className="mx-auto flex min-h-screen max-w-xl items-center justify-center px-4">
                <EmptyState
                    title={t('POS unavailable')}
                    description={loadError}
                    icon={ShoppingBag}
                    action={
                        <Button onClick={() => window.location.reload()}>
                            {t('Reload POS')}
                        </Button>
                    }
                />
            </main>
        );
    }

    if (!catalog) {
        return (
            <main className="flex min-h-screen items-center justify-center">
                <p
                    role="status"
                    className="flex items-center gap-3 text-muted-foreground"
                >
                    <LoaderCircle
                        className="size-5 animate-spin"
                        aria-hidden="true"
                    />
                    {t('Loading products…')}
                </p>
            </main>
        );
    }

    return <PosScreen catalog={catalog} />;
}

function PosScreen({ catalog }: { catalog: PosCatalog }) {
    const [receipt, setReceipt] = useState<PosReceipt | null>(null);

    return (
        <main className="min-h-screen bg-background p-4 max-lg:pb-24 md:p-6 md:max-lg:pb-24">
            <div className="mx-auto max-w-[1600px] space-y-5">
                <PosHeader branch={catalog.branch} />
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1fr)_420px]">
                    <ProductBrowser catalog={catalog} />
                    <CartPanel catalog={catalog} onCompleted={setReceipt} />
                </div>
            </div>
            <CartShortcut currencyCode={catalog.tenant.currency_code} />
            <SaleCompleted receipt={receipt} onClose={() => setReceipt(null)} />
        </main>
    );
}

/** Below the two-column layout the cart sits under the products, out of sight. */
function CartShortcut({ currencyCode }: { currencyCode: string }) {
    const items = usePosCart((state) => state.items);

    if (items.length === 0) {
        return null;
    }

    const count = items.reduce((sum, item) => sum + item.quantity, 0);
    const subtotal = items.reduce(
        (sum, item) => sum + item.product.price_paisa * item.quantity,
        0,
    );

    return (
        <Button
            asChild
            className="fixed inset-x-4 bottom-4 z-40 min-h-14 justify-between text-base shadow-lg lg:hidden"
        >
            <a href="#cart">
                <span>
                    {t('View cart (:count)', { count: displayDigits(count) })}
                </span>
                <MoneyText amountPaisa={subtotal} currencyCode={currencyCode} />
            </a>
        </Button>
    );
}
