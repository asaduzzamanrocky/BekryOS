@php
    $settings = $sale->branch->settings;
    $business = $sale->tenant->settings;
    $payment = $sale->payments->first();
    $method = \App\Enums\PaymentMethod::from($payment->method);
    $vatPaisa = \App\Support\Money::toPaisa($sale->vat_amount);
    // The receipt is for the customer, so the branch decides its language, not the cashier.
    $both = $settings->receipt_language === 'both';
    $locale = $both ? 'bn' : $settings->receipt_language;
    $display = new \App\Support\Display($both ? 'en' : $locale, $locale === 'bn' && ! $both);
    $money = fn (string $amount): string => $display->money($amount, $sale->currency_code);
    $label = function (string $text, array $values = []) use ($both, $locale): string {
        $translated = __($text, $values, $locale);
        $english = __($text, $values, 'en');

        return $both && $translated !== $english ? "{$translated} / {$english}" : $translated;
    };
    $vatRate = ['rate' => $display->digits((float) $sale->vat_rate)];
@endphp
<x-print-page
    :title="__('Receipt :number', ['number' => $sale->invoice_no])"
    :width="$settings->paper_width"
    :lang="$locale"
    back="/pos"
    :back-label="__('Back to POS')"
    :print-label="__('Print receipt')"
>
    <header class="center">
        @if ($settings->show_logo && $business->logoUrl())
            <img class="logo" src="{{ $business->logoUrl() }}" alt="">
        @endif
        <h1>{{ $sale->tenant->name }}</h1>
        <p class="muted">{{ $sale->branch->name }}</p>
        @if ($address = $settings->address ?? $business->address)
            <p class="muted pre">{{ $address }}</p>
        @endif
        @if ($phone = $settings->phone ?? $business->phone)
            <p class="muted">{{ $phone }}</p>
        @endif
        @if ($business->bin_number)
            <p class="muted">{{ __('BIN: :number', ['number' => $business->bin_number], $locale) }}</p>
        @endif
        @if ($settings->receipt_header)
            <p class="muted pre">{{ $settings->receipt_header }}</p>
        @endif
    </header>
    <hr class="rule">
    <section class="meta">
        <div>{{ $label('Invoice') }}: <strong>{{ $sale->invoice_no }}</strong></div>
        <div>{{ $label('Date') }}: {{ $display->dateTime($sale->sold_at, $timezone) }}</div>
    </section>
    <hr class="rule">
    <table>
        <thead>
            <tr>
                <th>{{ $label('Item') }}</th>
                <th class="number">{{ $label('Qty') }}</th>
                <th class="number">{{ $label('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        <div class="muted">{{ $money($item->unit_price) }} × {{ $display->digits($item->quantity) }}</div>
                    </td>
                    <td class="number">{{ $display->digits($item->quantity) }}</td>
                    <td class="number">{{ $money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <hr class="rule">
    <section class="totals">
        <div><span>{{ $label('Subtotal') }}</span><span>{{ $money($sale->subtotal) }}</span></div>
        @if (\App\Support\Money::toPaisa($sale->discount) > 0)
            <div><span>{{ $label('Discount') }}</span><span>− {{ $money($sale->discount) }}</span></div>
        @endif
        {{-- Added VAT changes the sum, so it is never hidden. --}}
        @if ($vatPaisa > 0 && ! $sale->prices_include_vat)
            <div><span>{{ $label('VAT (:rate%)', $vatRate) }}</span><span>{{ $money($sale->vat_amount) }}</span></div>
        @endif
        <div class="grand-total"><span>{{ $label('Total') }}</span><span>{{ $money($sale->total) }}</span></div>
        @if ($vatPaisa > 0 && $sale->prices_include_vat && $settings->show_vat)
            <div class="muted"><span>{{ $label('Includes VAT (:rate%)', $vatRate) }}</span><span>{{ $money($sale->vat_amount) }}</span></div>
        @endif
        <div><span>{{ $label($method->text()) }}</span><span>{{ $money($payment->tendered_amount) }}</span></div>
        @if ($payment->reference)
            <div><span>{{ $label('TrxID') }}</span><span>{{ $payment->reference }}</span></div>
        @endif
        @if ($method === \App\Enums\PaymentMethod::Cash)
            <div><span>{{ $label('Change') }}</span><span>{{ $money($payment->change_amount) }}</span></div>
        @endif
    </section>
    <hr class="rule">
    <p class="center muted pre">{{ $settings->receipt_footer ?? $label('Thank you for choosing us!') }}</p>
</x-print-page>
