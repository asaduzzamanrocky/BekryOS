export type Locale = 'en' | 'bn';

type I18nConfig = {
    locale: Locale;
    /** English text => translation. Empty in English. */
    messages: Record<string, string>;
    /** Show ০১২৩ instead of 0123. Display only. */
    banglaDigits: boolean;
};

let config: I18nConfig = { locale: 'en', messages: {}, banglaDigits: false };

/**
 * Called once before the app renders. Changing language reloads the page, so
 * nothing needs to react to a change while it is running.
 */
export function configureI18n(next: I18nConfig): void {
    config = next;
}

export function currentLocale(): Locale {
    return config.locale;
}

/** Translates the English source text and fills in `:name` placeholders. */
export function t(
    text: string,
    values: Record<string, string | number> = {},
): string {
    let message = config.messages[text] ?? text;

    // Longest names first, so `:number` is not cut short by `:num`.
    for (const name of Object.keys(values).sort(
        (a, b) => b.length - a.length,
    )) {
        message = message.replaceAll(`:${name}`, String(values[name]));
    }

    return message;
}

const BANGLA_DIGITS = '০১২৩৪৫৬৭৮৯';

/** For text shown on screen only. Never use it on a value that is sent. */
export function displayDigits(value: string | number): string {
    const text = String(value);

    return config.banglaDigits
        ? text.replace(/\d/g, (digit) => BANGLA_DIGITS[Number(digit)])
        : text;
}

/** Lets people type with a Bangla keyboard: ১২.৫ becomes 12.5. */
export function toAsciiDigits(value: string): string {
    return value.replace(/[০-৯]/g, (digit) =>
        String(BANGLA_DIGITS.indexOf(digit)),
    );
}

const CURRENCY_SYMBOLS: Record<string, string> = {
    BDT: '৳',
    INR: '₹',
    USD: '$',
    EUR: '€',
    GBP: '£',
};

/** 125000 paisa => "৳ 1,250.00". */
export function formatMoney(amountPaisa: number, currencyCode = 'BDT'): string {
    const absolute = Math.abs(amountPaisa);
    const whole = Math.floor(absolute / 100)
        .toString()
        .replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const fraction = String(absolute % 100).padStart(2, '0');
    const symbol = CURRENCY_SYMBOLS[currencyCode] ?? currencyCode;

    return displayDigits(
        `${amountPaisa < 0 ? '−' : ''}${symbol} ${whole}.${fraction}`,
    );
}
