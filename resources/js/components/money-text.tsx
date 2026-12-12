type MoneyTextProps = {
    amountPaisa: number;
    currencyCode?: string;
    locale?: string;
};

export function MoneyText({
    amountPaisa,
    currencyCode = 'BDT',
    locale = 'en-BD',
}: MoneyTextProps) {
    return (
        <>
            {new Intl.NumberFormat(locale, {
                style: 'currency',
                currency: currencyCode,
                currencyDisplay: 'narrowSymbol',
            }).format(amountPaisa / 100)}
        </>
    );
}
