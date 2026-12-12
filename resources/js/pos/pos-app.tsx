import { LoaderCircle, ShoppingBag } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Animation } from '@/components/animation';
import { EmptyState } from '@/components/empty-state';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { HttpError, requestJson } from '@/lib/http';
import { displayDigits, t } from '@/lib/i18n';
import { useRecordDialog } from '@/hooks/use-record-dialog';
import { playPrinter, playSuccess } from '@/lib/sound';
import type { ClosedShift } from '@/components/cash/close-shift-modal';
import { CartPanel } from '@/pos/cart-panel';
import { usePosCart } from '@/pos/cart-store';
import { CashMenu, ShiftClosedDialog } from '@/pos/cash-menu';
import { OpenShiftModal } from '@/pos/open-shift-modal';
import { leavePos, PosHeader } from '@/pos/pos-header';
import { ProductBrowser } from '@/pos/product-browser';
import { RecentSales } from '@/pos/recent-sales';
import { SaleCompleted } from '@/pos/sale-completed';
import type { PosCatalog, PosReceipt } from '@/pos/types';
import { useShift } from '@/pos/use-shift';
import type { ShiftState } from '@/pos/use-shift';

export default function PosApp() {
    const [catalog, setCatalog] = useState<PosCatalog | null>(null);
    const [loadError, setLoadError] = useState<string | null>(null);
    const shift = useShift();
    const error = loadError ?? shift.error;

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

    if (error) {
        return (
            <main className="mx-auto flex min-h-screen max-w-xl items-center justify-center px-4">
                <EmptyState
                    title={t('POS unavailable')}
                    description={error}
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

    if (!catalog || !shift.state) {
        return (
            <main className="flex min-h-screen items-center justify-center">
                <div
                    role="status"
                    className="flex flex-col items-center gap-3 text-muted-foreground"
                >
                    <Animation name="loading" className="h-[70px] w-[140px]">
                        <LoaderCircle className="size-6 animate-spin" />
                    </Animation>
                    {t('Loading products…')}
                </div>
            </main>
        );
    }

    return (
        <PosScreen
            catalog={catalog}
            shift={shift.state}
            reloadShift={shift.reload}
        />
    );
}

function PosScreen({
    catalog,
    shift,
    reloadShift,
}: {
    catalog: PosCatalog;
    shift: ShiftState;
    reloadShift: () => Promise<void>;
}) {
    const currency = catalog.tenant.currency_code;
    const [closed, setClosed] = useState<ClosedShift | null>(null);
    const receipt = useRecordDialog<PosReceipt>();

    return (
        <main className="min-h-screen bg-background p-4 max-lg:pb-24 md:p-6 md:max-lg:pb-24">
            <div className="mx-auto max-w-[1600px] space-y-5">
                <PosHeader branch={catalog.branch}>
                    <RecentSales currencyCode={currency} />
                    {shift.shift && (
                        <CashMenu
                            state={shift}
                            shift={shift.shift}
                            currencyCode={currency}
                            onClosed={(result) => {
                                setClosed(result);
                                void reloadShift();
                            }}
                        />
                    )}
                </PosHeader>
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_360px] xl:grid-cols-[minmax(0,1fr)_420px]">
                    <ProductBrowser catalog={catalog} />
                    <CartPanel
                        catalog={catalog}
                        onCompleted={(sale) => {
                            receipt.show(sale);

                            if (
                                window.matchMedia(
                                    '(prefers-reduced-motion: reduce)',
                                ).matches
                            ) {
                                playSuccess();
                            } else {
                                playPrinter();
                            }
                        }}
                        onShiftMissing={() => void reloadShift()}
                    />
                </div>
            </div>
            <CartShortcut currencyCode={currency} />
            {receipt.record && (
                <SaleCompleted
                    key={receipt.key}
                    open={receipt.open}
                    receipt={receipt.record}
                    canSms={catalog.sms_receipts}
                    onClose={receipt.close}
                />
            )}
            <ShiftClosedDialog
                result={closed}
                currencyCode={currency}
                onClose={() => setClosed(null)}
            />
            <OpenShiftModal
                key={shift.shift?.id ?? 'none'}
                open={shift.shift === null && closed === null}
                registers={shift.registers}
                currencyCode={currency}
                onLeave={() => void leavePos()}
                onOpened={reloadShift}
            />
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
