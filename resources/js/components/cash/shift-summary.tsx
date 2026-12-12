import { MoneyText } from '@/components/money-text';
import { displayDigits, t } from '@/lib/i18n';

export type ShiftSummaryData = {
    sales_count: number;
    sales_paisa: number;
    expected_paisa: number;
    movements: {
        opening: number;
        sale: number;
        refund: number;
        cash_in: number;
        cash_out: number;
    };
    methods: { method: string; label: string; paisa: number }[];
};

/** How the expected cash adds up: opening + sales − refunds + in − out. */
export function ExpectedCash({
    summary,
    currencyCode,
}: {
    summary: ShiftSummaryData;
    currencyCode: string;
}) {
    const { movements } = summary;
    const lines = [
        { label: t('Opening cash'), paisa: movements.opening },
        { label: t('Cash sales'), paisa: movements.sale },
        { label: t('Refunds'), paisa: -movements.refund },
        { label: t('Cash in'), paisa: movements.cash_in },
        { label: t('Cash out'), paisa: -movements.cash_out },
    ];

    return (
        <dl className="space-y-1.5 text-sm">
            {lines.map(({ label, paisa }) => (
                <div key={label} className="flex justify-between gap-4">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd>
                        <MoneyText
                            amountPaisa={paisa}
                            currencyCode={currencyCode}
                        />
                    </dd>
                </div>
            ))}
            <div className="flex justify-between gap-4 border-t pt-2 text-base font-semibold">
                <dt>{t('Expected cash')}</dt>
                <dd>
                    <MoneyText
                        amountPaisa={summary.expected_paisa}
                        currencyCode={currencyCode}
                    />
                </dd>
            </div>
        </dl>
    );
}

export function SalesByMethod({
    summary,
    currencyCode,
}: {
    summary: ShiftSummaryData;
    currencyCode: string;
}) {
    return (
        <dl className="space-y-1.5 text-sm">
            <div className="flex justify-between gap-4">
                <dt className="text-muted-foreground">
                    {t('Number of sales')}
                </dt>
                <dd>{displayDigits(summary.sales_count)}</dd>
            </div>
            {summary.methods.map(({ method, label, paisa }) => (
                <div key={method} className="flex justify-between gap-4">
                    <dt className="text-muted-foreground">{label}</dt>
                    <dd>
                        <MoneyText
                            amountPaisa={paisa}
                            currencyCode={currencyCode}
                        />
                    </dd>
                </div>
            ))}
            <div className="flex justify-between gap-4 border-t pt-2 text-base font-semibold">
                <dt>{t('Total sales')}</dt>
                <dd>
                    <MoneyText
                        amountPaisa={summary.sales_paisa}
                        currencyCode={currencyCode}
                    />
                </dd>
            </div>
        </dl>
    );
}
