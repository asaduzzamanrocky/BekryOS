@php
    $settings = $sale->branch->settings;
    $business = $sale->tenant->settings;
    $payment = $sale->payments->first();
    $method = \App\Enums\PaymentMethod::from($payment->method);
    $money = fn (string $amount): string => $sale->currency_code.' '.$amount;
    $vatPaisa = \App\Support\Money::toPaisa($sale->vat_amount);
@endphp
<x-print-page
    :title="__('Receipt :number', ['number' => $sale->invoice_no])"
    :width="$settings->paper_width"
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
            <p class="muted">{{ __('BIN: :number', ['number' => $business->bin_number]) }}</p>
        @endif
        @if ($settings->receipt_header)
            <p class="muted pre">{{ $settings->receipt_header }}</p>
        @endif
    </header>
    <hr class="rule">
    <section class="meta">
        <div>{{ __('Invoice') }}: <strong>{{ $sale->invoice_no }}</strong></div>
        <div>{{ __('Date') }}: {{ $sale->sold_at->timezone($timezone)->format('d M Y, h:i A') }}</div>
    </section>
    <hr class="rule">
    <table>
        <thead>
            <tr>
                <th>{{ __('Item') }}</th>
                <th class="number">{{ __('Qty') }}</th>
                <th class="number">{{ __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        <div class="muted">{{ __(':price each', ['price' => $money($item->unit_price)]) }}</div>
                    </td>
                    <td class="number">{{ $item->quantity }}</td>
                    <td class="number">{{ $money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <hr class="rule">
    <section class="totals">
        <div><span>{{ __('Subtotal') }}</span><span>{{ $money($sale->subtotal) }}</span></div>
        @if (\App\Support\Money::toPaisa($sale->discount) > 0)
            <div><span>{{ __('Discount') }}</span><span>- {{ $money($sale->discount) }}</span></div>
        @endif
        {{-- Added VAT changes the sum, so it is never hidden. --}}
        @if ($vatPaisa > 0 && ! $sale->prices_include_vat)
            <div><span>{{ __('VAT (:rate%)', ['rate' => (float) $sale->vat_rate]) }}</span><span>{{ $money($sale->vat_amount) }}</span></div>
        @endif
        <div class="grand-total"><span>{{ __('Total') }}</span><span>{{ $money($sale->total) }}</span></div>
        @if ($vatPaisa > 0 && $sale->prices_include_vat && $settings->show_vat)
            <div class="muted"><span>{{ __('Includes VAT (:rate%)', ['rate' => (float) $sale->vat_rate]) }}</span><span>{{ $money($sale->vat_amount) }}</span></div>
        @endif
        <div><span>{{ $method->label() }}</span><span>{{ $money($payment->tendered_amount) }}</span></div>
        @if ($payment->reference)
            <div><span>{{ __('TrxID') }}</span><span>{{ $payment->reference }}</span></div>
        @endif
        @if ($method === \App\Enums\PaymentMethod::Cash)
            <div><span>{{ __('Change') }}</span><span>{{ $money($payment->change_amount) }}</span></div>
        @endif
    </section>
    <hr class="rule">
    <p class="center muted pre">{{ $settings->receipt_footer ?? __('Thank you for choosing us!') }}</p>
</x-print-page>
