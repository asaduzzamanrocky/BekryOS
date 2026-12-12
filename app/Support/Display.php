<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Numbers, money and dates as people read them. For screens and paper only:
 * never store or send what these methods return.
 */
final class Display
{
    public const LOCALES = ['en', 'bn'];

    private const DIGITS = [
        '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
        '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯',
    ];

    private const SYMBOLS = ['BDT' => '৳', 'INR' => '₹', 'USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    public function __construct(
        public readonly string $locale,
        public readonly bool $banglaDigits,
    ) {}

    /** The language and digits of whoever is looking at the page. */
    public static function current(): self
    {
        $locale = App::getLocale();

        return new self($locale, $locale === 'bn' && (bool) Auth::user()?->preferences->bangla_digits);
    }

    public function digits(string|int|float $value): string
    {
        return $this->banglaDigits
            ? strtr((string) $value, self::DIGITS)
            : (string) $value;
    }

    /** "1250.00" => "৳ 1,250.00". */
    public function money(string $amount, string $currencyCode): string
    {
        $paisa = Money::toPaisa($amount);
        $absolute = abs($paisa);

        return $this->digits(
            ($paisa < 0 ? '−' : '')
            .(self::SYMBOLS[$currencyCode] ?? $currencyCode).' '
            .number_format(intdiv($absolute, 100)).'.'
            .str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT),
        );
    }

    public function dateTime(CarbonInterface $moment, string $timezone): string
    {
        return $this->digits(
            $moment->copy()->timezone($timezone)->locale($this->locale)
                ->translatedFormat($this->locale === 'bn' ? 'j M Y, A g:i' : 'j M Y, g:i A'),
        );
    }

    public function date(CarbonInterface $moment, string $timezone): string
    {
        return $this->digits(
            $moment->copy()->timezone($timezone)->locale($this->locale)->translatedFormat('j M Y'),
        );
    }

    /**
     * English text => translation, for the browser. English needs none.
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        $path = lang_path(App::getLocale().'.json');

        return is_file($path)
            ? json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)
            : [];
    }
}
