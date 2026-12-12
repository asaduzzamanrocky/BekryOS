@php
    $tenant = $shift->branch->tenant;
    $money = fn (int $paisa): string => $display->money(\App\Support\Money::fromPaisa($paisa), $tenant->currency_code);
    $sums = $summary['movements'];
    $difference = \App\Support\Money::toPaisa((string) $shift->difference);
@endphp
<x-print-page
    :title="__('Z-report')"
    :width="$shift->branch->settings->paper_width"
    :back="auth()->user()->can('view-reports') ? '/cash-shifts' : '/pos'"
    :back-label="__('Back')"
    :print-label="__('Print report')"
>
    <header class="center">
        <h1>{{ $tenant->name }}</h1>
        <p class="muted">{{ $shift->branch->name }} · {{ $shift->register->name }}</p>
        <h2>{{ $shift->isOpen() ? __('Shift so far (not closed)') : __('Z-report') }}</h2>
        <p class="muted">{{ __('Shift no. :number', ['number' => $display->digits($shift->id)]) }}</p>
    </header>
    <hr class="rule">
    <section class="totals">
        <div><span>{{ __('Cashier') }}</span><span>{{ $shift->opener->name }}</span></div>
        <div><span>{{ __('Opened') }}</span><span>{{ $display->dateTime($shift->opened_at, $timezone) }}</span></div>
        @if ($shift->closed_at)
            <div><span>{{ __('Closed') }}</span><span>{{ $display->dateTime($shift->closed_at, $timezone) }}</span></div>
            @if ($shift->closed_by !== $shift->opened_by)
                <div><span>{{ __('Closed by') }}</span><span>{{ $shift->closer->name }}</span></div>
            @endif
        @endif
    </section>
    <hr class="rule">
    <section class="totals">
        <h2>{{ __('Sales') }}</h2>
        <div><span>{{ __('Number of sales') }}</span><span>{{ $display->digits($summary['sales_count']) }}</span></div>
        @foreach ($summary['methods'] as $method)
            <div><span>{{ $method['label'] }}</span><span>{{ $money($method['paisa']) }}</span></div>
        @endforeach
        <div class="grand-total"><span>{{ __('Total sales') }}</span><span>{{ $money($summary['sales_paisa']) }}</span></div>
    </section>
    <hr class="rule">
    <section class="totals">
        <h2>{{ __('Cash in the drawer') }}</h2>
        <div><span>{{ __('Opening cash') }}</span><span>{{ $money($sums['opening']) }}</span></div>
        <div><span>{{ __('Cash sales') }}</span><span>{{ $money($sums['sale']) }}</span></div>
        <div><span>{{ __('Refunds') }}</span><span>{{ $money(-$sums['refund']) }}</span></div>
        <div><span>{{ __('Cash in') }}</span><span>{{ $money($sums['cash_in']) }}</span></div>
        <div><span>{{ __('Cash out') }}</span><span>{{ $money(-$sums['cash_out']) }}</span></div>
        <div class="grand-total"><span>{{ __('Expected cash') }}</span><span>{{ $money($summary['expected_paisa']) }}</span></div>
        @unless ($shift->isOpen())
            <div><span>{{ __('Counted cash') }}</span><span>{{ $money(\App\Support\Money::toPaisa($shift->counted_cash)) }}</span></div>
            <div><span><strong>{{ __('Difference') }}</strong></span><span><strong>{{ $difference > 0 ? '+' : '' }}{{ $money($difference) }}</strong></span></div>
        @endunless
    </section>
    @if ($movements->isNotEmpty())
        <hr class="rule">
        <section class="totals">
            <h2>{{ __('Cash movements') }}</h2>
            @foreach ($movements as $movement)
                <div>
                    <span>
                        {{ __($movement->type->text()) }}: {{ $movement->reason }}
                        @if ($movement->approver)
                            ({{ __('approved by :name', ['name' => $movement->approver->name]) }})
                        @endif
                    </span>
                    <span>{{ $money(($movement->type->takesCashOut() ? -1 : 1) * \App\Support\Money::toPaisa($movement->amount)) }}</span>
                </div>
            @endforeach
        </section>
    @endif
    @if ($shift->notes)
        <hr class="rule">
        <p class="muted pre">{{ __('Note') }}: {{ $shift->notes }}</p>
    @endif
    @if ($shift->approver)
        <p class="muted">{{ __('Difference approved by :name', ['name' => $shift->approver->name]) }}</p>
    @endif
    <hr class="rule">
    <p class="muted">{{ __('Cashier signature') }}: ________________</p>
    <p class="muted">{{ __('Manager signature') }}: ________________</p>
</x-print-page>
