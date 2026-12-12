import { Minus, Plus, ShoppingBag, Trash2, Truck } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { MoneyText } from '@/components/money-text';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { PaymentReferenceDialog } from '@/pos/payment-reference-dialog';
import { SplitPaymentEditor } from '@/pos/split-payment-editor';
import type { SplitPaymentDraft } from '@/pos/split-payment-editor';
import {
    DeliveryDetailsDialog,
    type DeliveryDraft,
} from '@/pos/delivery-details-dialog';
import { useShortcut } from '@/hooks/use-shortcut';
import { HttpError, requestJson } from '@/lib/http';
import { displayDigits, formatMoney, t, toAsciiDigits } from '@/lib/i18n';
import { usePosCart } from '@/pos/cart-store';
import type { CartLine } from '@/pos/cart-store';
import { MAX_AMOUNT_PAISA, parsePaisa } from '@/lib/money';
import { cartTotals } from '@/pos/totals';
import type { PosCatalog, PosReceipt } from '@/pos/types';

type CartPanelProps = {
    catalog: PosCatalog;
    onCompleted: (receipt: PosReceipt) => void;
    /** The shift was closed somewhere else, for example by a manager. */
    onShiftMissing: () => void;
};

export function CartPanel({
    catalog,
    onCompleted,
    onShiftMissing,
}: CartPanelProps) {
    const items = usePosCart((state) => state.items);
    const clearCart = usePosCart((state) => state.clearCart);

    return (
        <section
            id="cart"
            aria-label={t('Current sale')}
            className="flex min-h-0 flex-col rounded-2xl border border-border/70 bg-card text-card-foreground shadow-sm lg:sticky lg:top-4 lg:max-h-[calc(100dvh-2rem)]"
        >
            <div className="flex min-h-14 items-center justify-between gap-3 px-4 pt-2">
                <h2 className="flex items-center gap-2 font-semibold">
                    <ShoppingBag aria-hidden="true" className="size-5" />
                    {t('Current sale')}
                </h2>
                {items.length > 0 && (
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={clearCart}
                        className="min-h-12"
                    >
                        {t('Clear')}
                    </Button>
                )}
            </div>
            {items.length === 0 ? (
                <div className="p-4">
                    <EmptyState
                        title={t('Cart is empty')}
                        description={t(
                            'Choose products from the catalog to begin a sale.',
                        )}
                        icon={ShoppingBag}
                        className="px-3 py-8"
                    />
                </div>
            ) : (
                <>
                    <ul className="min-h-28 flex-1 divide-y overflow-y-auto px-4">
                        {items.map((item) => (
                            <CartRow
                                key={item.product.id}
                                item={item}
                                currencyCode={catalog.tenant.currency_code}
                            />
                        ))}
                    </ul>
                    <CheckoutForm
                        items={items}
                        catalog={catalog}
                        onCompleted={onCompleted}
                        onShiftMissing={onShiftMissing}
                    />
                </>
            )}
        </section>
    );
}

/** Mounted with the first item, so every sale starts with empty fields. */
function CheckoutForm({
    items,
    catalog,
    onCompleted,
    onShiftMissing,
}: CartPanelProps & { items: CartLine[] }) {
    const currency = catalog.tenant.currency_code;
    const clearCart = usePosCart((state) => state.clearCart);
    const [discountInput, setDiscountInput] = useState('');
    const [cashInput, setCashInput] = useState('');
    const [reference, setReference] = useState('');
    const [senderNumber, setSenderNumber] = useState('');
    const [referenceDialogOpen, setReferenceDialogOpen] = useState(false);
    const [splitEnabled, setSplitEnabled] = useState(false);
    const [splitRows, setSplitRows] = useState<SplitPaymentDraft[]>([]);
    const [customerPhone, setCustomerPhone] = useState('');
    const [customerName, setCustomerName] = useState('');
    const [sendSms, setSendSms] = useState(false);
    const [orderType, setOrderType] = useState<
        'walk_in' | 'pickup' | 'delivery'
    >('walk_in');
    const [deliveryDialogOpen, setDeliveryDialogOpen] = useState(false);
    const [deliveryConfirmed, setDeliveryConfirmed] = useState(false);
    const [deliveryErrors, setDeliveryErrors] = useState<
        Record<string, string>
    >({});
    const [delivery, setDelivery] = useState<DeliveryDraft>(() => {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        const date = `${tomorrow.getFullYear()}-${String(tomorrow.getMonth() + 1).padStart(2, '0')}-${String(tomorrow.getDate()).padStart(2, '0')}`;
        return {
            customerName: '',
            customerPhone: '',
            address: '',
            zoneId: null,
            scheduledDate: date,
            timeSlot:
                catalog.delivery_time_slots.length === 0 ? t('Any time') : '',
            note: '',
            paymentMode: 'paid',
        };
    });
    const [methodValue, setMethodValue] = useState(
        catalog.payment_methods[0]?.value,
    );
    const [error, setError] = useState<string>();
    const [processing, setProcessing] = useState(false);

    const method = catalog.payment_methods.find(
        ({ value }) => value === methodValue,
    );
    const receiptPhone =
        orderType === 'delivery' ? delivery.customerPhone : customerPhone;
    const isCod = orderType === 'delivery' && delivery.paymentMode === 'cod';
    const isCash = !isCod && !splitEnabled && method?.type === 'cash';
    const deliveryZone = catalog.delivery_zones.find(
        ({ id }) => id === delivery.zoneId,
    );
    const deliveryCharge =
        orderType === 'delivery' ? (deliveryZone?.charge_paisa ?? 0) : 0;
    const discount = parsePaisa(discountInput);
    const cash = parsePaisa(cashInput);
    const {
        subtotal,
        vat,
        total: goodsTotal,
    } = cartTotals(items, discount ?? 0, catalog.tax);
    const total = goodsTotal + deliveryCharge;
    const discountInvalid = discount === null || discount > subtotal;
    const splitFee = splitRows.reduce((sum, row) => {
        const rowMethod = catalog.payment_methods.find(
            (item) => item.value === row.method,
        );
        const rowAmount = parsePaisa(row.amount) ?? 0;
        return (
            sum +
            (rowMethod?.customer_pays_fee
                ? Math.round((rowAmount * rowMethod.fee_percent) / 100)
                : 0)
        );
    }, 0);
    const fee = isCod
        ? 0
        : splitEnabled
          ? splitFee
          : method?.customer_pays_fee
            ? Math.round((total * method.fee_percent) / 100)
            : 0;
    const splitBaseTotal = splitRows.reduce(
        (sum, row) => sum + (parsePaisa(row.amount) ?? 0),
        0,
    );
    const splitDetailsValid = splitRows.every((row) => {
        const rowMethod = catalog.payment_methods.find(
            (item) => item.value === row.method,
        );
        return (
            !rowMethod?.requires_trx_id ||
            (row.reference.trim() !== '' &&
                toAsciiDigits(row.senderNumber).replace(/\D/g, '').length >= 11)
        );
    });
    const splitValid =
        !splitEnabled ||
        (splitRows.length >= 2 &&
            splitRows.every((row) =>
                catalog.payment_methods.some(
                    (item) => item.value === row.method,
                ),
            ) &&
            splitBaseTotal === total &&
            splitDetailsValid &&
            splitRows.every((row) => (parsePaisa(row.amount) ?? 0) > 0));
    const amountDue = total + fee;
    const cashShort = cashInput !== '' && (cash === null || cash < amountDue);
    const overLimit = total > MAX_AMOUNT_PAISA;
    const canPay =
        !processing &&
        !discountInvalid &&
        !overLimit &&
        (orderType !== 'delivery' ||
            (deliveryConfirmed &&
                delivery.customerName.trim() !== '' &&
                delivery.customerPhone.trim() !== '' &&
                delivery.address.trim() !== '' &&
                deliveryZone !== undefined &&
                delivery.scheduledDate !== '' &&
                delivery.timeSlot !== '')) &&
        (isCod || (splitEnabled ? splitValid : method !== undefined)) &&
        (splitEnabled || !isCash || (cash !== null && cash >= amountDue)) &&
        (!sendSms || toAsciiDigits(receiptPhone).trim() !== '') &&
        (isCod ||
            splitEnabled ||
            !method?.requires_trx_id ||
            (reference.trim() !== '' &&
                toAsciiDigits(senderNumber).replace(/\D/g, '').length >= 11));

    async function pay() {
        if (!canPay || (!method && !splitEnabled && !isCod)) {
            return;
        }

        setProcessing(true);
        setError(undefined);

        try {
            const receipt = await requestJson('POST', '/api/v1/pos/sales', {
                items: items.map(({ product, quantity }) => ({
                    product_id: product.id,
                    quantity,
                })),
                discount_paisa: discount,
                customer_phone: toAsciiDigits(receiptPhone).trim() || null,
                customer_name:
                    (orderType === 'delivery'
                        ? delivery.customerName
                        : customerName
                    ).trim() || null,
                send_sms: sendSms,
                sms_phone: sendSms
                    ? toAsciiDigits(receiptPhone).trim() || null
                    : null,
                order_type: orderType,
                payment_mode:
                    orderType === 'delivery' ? delivery.paymentMode : 'paid',
                ...(orderType === 'delivery'
                    ? {
                          delivery_address: delivery.address.trim(),
                          delivery_zone_id: delivery.zoneId,
                          delivery_scheduled_at: delivery.scheduledDate,
                          delivery_time_slot: delivery.timeSlot,
                          delivery_note: delivery.note.trim() || null,
                      }
                    : {}),
                payment_method: isCod
                    ? 'cod'
                    : splitEnabled
                      ? splitRows[0].method
                      : method?.value,
                ...(splitEnabled
                    ? {
                          payments: splitRows.map((row) => ({
                              method: row.method,
                              amount_paisa: parsePaisa(row.amount),
                              reference: row.reference || null,
                              sender_number:
                                  toAsciiDigits(row.senderNumber) || null,
                          })),
                      }
                    : isCash
                      ? { cash_tendered_paisa: cash }
                      : method?.requires_trx_id
                        ? {
                              payment_reference:
                                  toAsciiDigits(reference).trim() || null,
                              sender_number:
                                  toAsciiDigits(senderNumber).trim() || null,
                          }
                        : {}),
            });

            clearCart();
            onCompleted(receipt as PosReceipt);
        } catch (failure) {
            if (failure instanceof HttpError && failure.errors.shift) {
                onShiftMissing();
            }

            const fieldErrors =
                failure instanceof HttpError ? failure.fieldErrors() : {};
            const deliveryFields = [
                'customer_name',
                'customer_phone',
                'delivery_address',
                'delivery_zone_id',
                'delivery_scheduled_at',
                'delivery_time_slot',
            ];
            const deliveryFieldErrors = Object.fromEntries(
                Object.entries(fieldErrors).filter(([field]) =>
                    deliveryFields.includes(field),
                ),
            );
            if (Object.keys(deliveryFieldErrors).length > 0) {
                setDeliveryErrors(deliveryFieldErrors);
                setDeliveryConfirmed(false);
                setDeliveryDialogOpen(true);
                setError(undefined);
            } else {
                setError(
                    failure instanceof HttpError
                        ? failure.message
                        : t('Something went wrong. Please try again.'),
                );
            }
            setProcessing(false);
        }
    }

    useShortcut('F9', () => {
        // The usual thing that is still missing is the cash.
        if (isCash && (cash === null || cash < amountDue || cashInput === '')) {
            document.getElementById('cash-tendered')?.focus();
        } else {
            void pay();
        }
    });

    return (
        <>
            <form
                className="space-y-3 border-t p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    void pay();
                }}
            >
                <fieldset className="space-y-2">
                    <legend className="text-sm font-medium">
                        {t('Order type')}
                    </legend>
                    <div className="grid grid-cols-3 gap-2">
                        {(
                            [
                                ['walk_in', t('Walk-in')],
                                ['pickup', t('Pickup')],
                                ['delivery', t('Delivery')],
                            ] as const
                        ).map(([type, label]) => (
                            <Button
                                key={type}
                                type="button"
                                variant={
                                    orderType === type ? 'default' : 'outline'
                                }
                                className="min-h-12 px-2"
                                onClick={() => {
                                    setOrderType(type);
                                    if (type === 'delivery') {
                                        setDeliveryDialogOpen(true);
                                    } else {
                                        setDeliveryConfirmed(false);
                                    }
                                }}
                            >
                                {type === 'delivery' && (
                                    <Truck
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                )}
                                {label}
                            </Button>
                        ))}
                    </div>
                    {orderType === 'delivery' && (
                        <Button
                            type="button"
                            variant="link"
                            className="min-h-11 px-0"
                            onClick={() => setDeliveryDialogOpen(true)}
                        >
                            {deliveryConfirmed
                                ? t('Edit delivery details')
                                : t('Enter delivery details')}
                        </Button>
                    )}
                </fieldset>
                <div className="flex justify-between text-sm">
                    <span className="text-muted-foreground">
                        {t('Subtotal')}
                    </span>
                    <MoneyText amountPaisa={subtotal} currencyCode={currency} />
                </div>
                <div className="space-y-1">
                    <div className="flex items-center justify-between gap-4">
                        <Label htmlFor="discount">{t('Discount')}</Label>
                        <Input
                            id="discount"
                            inputMode="decimal"
                            autoComplete="off"
                            placeholder="0.00"
                            value={discountInput}
                            onChange={(event) =>
                                setDiscountInput(event.target.value)
                            }
                            aria-invalid={discountInvalid}
                            aria-describedby="discount-error"
                            className="h-12 w-36 text-right"
                        />
                    </div>
                    <InputError
                        id="discount-error"
                        message={
                            discountInvalid
                                ? t(
                                      'Enter a valid discount no greater than the subtotal.',
                                  )
                                : undefined
                        }
                    />
                </div>
                {vat > 0 && (
                    <div className="flex justify-between text-sm text-muted-foreground">
                        <span>
                            {t(
                                catalog.tax.included
                                    ? 'Includes VAT (:rate%)'
                                    : 'VAT (:rate%)',
                                {
                                    rate: displayDigits(
                                        catalog.tax.basis_points / 100,
                                    ),
                                },
                            )}
                        </span>
                        <MoneyText amountPaisa={vat} currencyCode={currency} />
                    </div>
                )}
                <div className="flex justify-between text-lg font-semibold">
                    <span>{t('Total due')}</span>
                    <MoneyText
                        amountPaisa={amountDue}
                        currencyCode={currency}
                    />
                </div>
                {deliveryCharge > 0 && (
                    <div className="flex justify-between text-sm text-muted-foreground">
                        <span>{t('Delivery charge')}</span>
                        <MoneyText
                            amountPaisa={deliveryCharge}
                            currencyCode={currency}
                        />
                    </div>
                )}
                {fee > 0 && (
                    <div className="flex justify-between text-sm text-muted-foreground">
                        <span>{t('Payment fee')}</span>
                        <MoneyText amountPaisa={fee} currencyCode={currency} />
                    </div>
                )}

                {!isCod && (
                    <label className="flex min-h-11 items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={splitEnabled}
                            onChange={(event) => {
                                const enabled = event.target.checked;
                                setSplitEnabled(enabled);
                                if (enabled) {
                                    const first =
                                        catalog.payment_methods[0]?.value ?? '';
                                    const second =
                                        catalog.payment_methods[1]?.value ??
                                        first;
                                    const firstPaisa = Math.floor(total / 2);
                                    setSplitRows([
                                        {
                                            id: Date.now(),
                                            method: first,
                                            amount: (firstPaisa / 100).toFixed(
                                                2,
                                            ),
                                            reference: '',
                                            senderNumber: '',
                                        },
                                        {
                                            id: Date.now() + 1,
                                            method: second,
                                            amount: (
                                                (total - firstPaisa) /
                                                100
                                            ).toFixed(2),
                                            reference: '',
                                            senderNumber: '',
                                        },
                                    ]);
                                }
                            }}
                        />
                        {t('Split payment')}
                    </label>
                )}

                {isCod ? (
                    <p className="rounded-lg bg-muted p-3 text-sm">
                        {t('The customer will pay the rider on delivery.')}
                    </p>
                ) : splitEnabled ? (
                    <SplitPaymentEditor
                        methods={catalog.payment_methods}
                        rows={splitRows}
                        totalPaisa={total}
                        currencyCode={currency}
                        onChange={setSplitRows}
                    />
                ) : (
                    catalog.payment_methods.length > 1 && (
                        <fieldset className="flex flex-wrap gap-2">
                            <legend className="sr-only">
                                {t('Payment method')}
                            </legend>
                            {catalog.payment_methods.map(({ value, label }) => (
                                <label
                                    key={value}
                                    className="flex min-h-12 min-w-16 flex-1 cursor-pointer items-center justify-center rounded-lg border border-input px-2 text-sm font-medium has-checked:border-primary has-checked:bg-primary has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
                                >
                                    <input
                                        type="radio"
                                        name="payment-method"
                                        value={value}
                                        checked={value === methodValue}
                                        onChange={() => {
                                            setMethodValue(value);
                                            setError(undefined);
                                            setReference('');
                                            setSenderNumber('');
                                            if (
                                                catalog.payment_methods.find(
                                                    (item) =>
                                                        item.value === value,
                                                )?.requires_trx_id
                                            ) {
                                                setReferenceDialogOpen(true);
                                            }
                                        }}
                                        className="sr-only"
                                    />
                                    {label}
                                </label>
                            ))}
                        </fieldset>
                    )
                )}

                {isCash && (
                    <div className="space-y-2">
                        <div className="flex items-center gap-2">
                            <Label htmlFor="cash-tendered" className="mr-auto">
                                {t('Cash received')}
                            </Label>
                            <Button
                                type="button"
                                variant="outline"
                                className="min-h-12"
                                onClick={() =>
                                    setCashInput((amountDue / 100).toFixed(2))
                                }
                            >
                                {t('Exact')}
                            </Button>
                            <Input
                                id="cash-tendered"
                                inputMode="decimal"
                                autoComplete="off"
                                placeholder="0.00"
                                value={cashInput}
                                onChange={(event) =>
                                    setCashInput(event.target.value)
                                }
                                aria-invalid={cashShort}
                                className="h-12 w-36 text-right"
                            />
                        </div>
                        <div className="flex justify-between text-sm">
                            <span className="text-muted-foreground">
                                {t('Change')}
                            </span>
                            <MoneyText
                                amountPaisa={Math.max(0, (cash ?? 0) - total)}
                                currencyCode={currency}
                            />
                        </div>
                    </div>
                )}

                {!isCod && !splitEnabled && method?.requires_trx_id && (
                    <Button
                        type="button"
                        variant="outline"
                        className="w-full"
                        onClick={() => setReferenceDialogOpen(true)}
                    >
                        {reference && senderNumber
                            ? t('Payment details entered')
                            : t('Enter TrxID and sender number')}
                    </Button>
                )}

                {!isCod &&
                    !splitEnabled &&
                    method &&
                    !isCash &&
                    !method.requires_trx_id && (
                        <div className="space-y-2">
                            {method.number && (
                                <p className="text-sm">
                                    {t('Ask the customer to pay :amount to', {
                                        amount: formatMoney(total, currency),
                                    })}{' '}
                                    <strong className="whitespace-nowrap">
                                        {displayDigits(method.number)}
                                    </strong>{' '}
                                    (
                                    {method.account_type === 'personal'
                                        ? t('Personal')
                                        : t('Merchant')}
                                    )
                                </p>
                            )}
                            <div className="flex items-center gap-3">
                                <Label
                                    htmlFor="payment-reference"
                                    className="shrink-0"
                                >
                                    {method.is_wallet
                                        ? t('TrxID')
                                        : t('Approval code (optional)')}
                                </Label>
                                <Input
                                    id="payment-reference"
                                    autoComplete="off"
                                    maxLength={64}
                                    value={reference}
                                    onChange={(event) =>
                                        setReference(event.target.value)
                                    }
                                    className="h-12"
                                />
                            </div>
                        </div>
                    )}

                {catalog.sms_receipts && (
                    <fieldset className="space-y-2">
                        <legend className="sr-only">{t('SMS receipt')}</legend>
                        <label className="flex min-h-12 items-center gap-3 rounded-xl border px-3">
                            <input
                                type="checkbox"
                                checked={sendSms}
                                onChange={(event) =>
                                    setSendSms(event.target.checked)
                                }
                                className="size-5 accent-primary"
                            />
                            <span className="font-medium">
                                {t('Send SMS receipt')}
                            </span>
                        </label>
                        {sendSms && (
                            <div className="flex items-center gap-3">
                                <Label
                                    htmlFor="customer-phone"
                                    className="mr-auto"
                                >
                                    {t('SMS receipt to')}
                                </Label>
                                <Input
                                    id="customer-phone"
                                    type="tel"
                                    autoComplete="off"
                                    placeholder="01XXXXXXXXX"
                                    maxLength={30}
                                    value={receiptPhone}
                                    onChange={(event) => {
                                        if (orderType === 'delivery') {
                                            setDelivery((current) => ({
                                                ...current,
                                                customerPhone:
                                                    event.target.value,
                                            }));
                                            setDeliveryConfirmed(false);
                                        } else {
                                            setCustomerPhone(
                                                event.target.value,
                                            );
                                        }
                                    }}
                                    className="h-12 w-44"
                                />
                            </div>
                        )}
                        {sendSms && receiptPhone.trim() !== '' && (
                            <div className="flex items-center gap-3">
                                <Label
                                    htmlFor="customer-name"
                                    className="mr-auto"
                                >
                                    {t('Name (optional)')}
                                </Label>
                                <Input
                                    id="customer-name"
                                    autoComplete="off"
                                    maxLength={100}
                                    value={customerName}
                                    onChange={(event) =>
                                        setCustomerName(event.target.value)
                                    }
                                    className="h-12 w-44"
                                />
                            </div>
                        )}
                    </fieldset>
                )}

                <InputError
                    message={
                        overLimit
                            ? t('This sale exceeds the supported total.')
                            : error
                    }
                />
                <Button
                    type="submit"
                    disabled={!canPay}
                    aria-keyshortcuts="F9"
                    className="min-h-14 w-full text-base"
                >
                    {processing && <Spinner />}
                    {isCod ? t('Create COD order') : t('Pay')}
                    <kbd className="font-sans text-xs font-normal opacity-80 max-lg:hidden">
                        F9
                    </kbd>
                </Button>
            </form>
            <DeliveryDetailsDialog
                open={deliveryDialogOpen}
                value={delivery}
                catalog={catalog}
                errors={deliveryErrors}
                onChange={(next) => {
                    setDelivery(next);
                    setDeliveryConfirmed(false);
                    setDeliveryErrors({});
                    if (next.paymentMode === 'cod') {
                        setSplitEnabled(false);
                    }
                }}
                onSave={() => {
                    setDeliveryConfirmed(true);
                    setDeliveryErrors({});
                    setDeliveryDialogOpen(false);
                }}
                onOpenChange={setDeliveryDialogOpen}
            />
            <PaymentReferenceDialog
                method={splitEnabled || isCod ? undefined : method}
                open={referenceDialogOpen}
                reference={reference}
                senderNumber={senderNumber}
                onReferenceChange={setReference}
                onSenderNumberChange={setSenderNumber}
                onClose={() => setReferenceDialogOpen(false)}
            />
        </>
    );
}

function CartRow({
    item: { product, quantity },
    currencyCode,
}: {
    item: CartLine;
    currencyCode: string;
}) {
    const addProduct = usePosCart((state) => state.addProduct);
    const decreaseQuantity = usePosCart((state) => state.decreaseQuantity);
    const removeProduct = usePosCart((state) => state.removeProduct);

    return (
        <li className="py-2">
            <div className="flex items-start justify-between gap-3">
                <p className="min-w-0 pt-1 font-medium break-words">
                    {product.name}
                </p>
                <p className="pt-1 font-semibold">
                    <MoneyText
                        amountPaisa={product.price_paisa * quantity}
                        currencyCode={currencyCode}
                    />
                </p>
            </div>
            <div className="flex items-center gap-1">
                <p className="mr-auto text-sm text-muted-foreground">
                    {t(':price each', {
                        price: formatMoney(product.price_paisa, currencyCode),
                    })}
                </p>
                <RowButton
                    label={t('Decrease :name quantity', { name: product.name })}
                    onClick={() => decreaseQuantity(product.id)}
                    disabled={quantity <= 1}
                >
                    <Minus aria-hidden="true" />
                </RowButton>
                <span className="min-w-8 text-center font-medium">
                    {displayDigits(quantity)}
                </span>
                <RowButton
                    label={t('Increase :name quantity', { name: product.name })}
                    onClick={() => addProduct(product)}
                    disabled={quantity >= 999}
                >
                    <Plus aria-hidden="true" />
                </RowButton>
                <RowButton
                    label={t('Remove :name', { name: product.name })}
                    onClick={() => removeProduct(product.id)}
                    plain
                >
                    <Trash2 aria-hidden="true" />
                </RowButton>
            </div>
        </li>
    );
}

function RowButton({
    label,
    plain = false,
    children,
    ...props
}: {
    label: string;
    plain?: boolean;
    onClick: () => void;
    disabled?: boolean;
    children: ReactNode;
}) {
    return (
        <Button
            type="button"
            variant={plain ? 'ghost' : 'outline'}
            size="icon"
            aria-label={label}
            className="size-12 shrink-0"
            {...props}
        >
            {children}
        </Button>
    );
}
