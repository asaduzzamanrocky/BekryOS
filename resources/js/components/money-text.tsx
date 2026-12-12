import { formatMoney } from '@/lib/i18n';

type MoneyTextProps = {
    amountPaisa: number;
    currencyCode?: string;
};

export function MoneyText({ amountPaisa, currencyCode }: MoneyTextProps) {
    return (
        <span className="whitespace-nowrap tabular-nums">
            {formatMoney(amountPaisa, currencyCode)}
        </span>
    );
}
