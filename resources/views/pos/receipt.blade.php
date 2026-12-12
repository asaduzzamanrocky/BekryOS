<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Receipt {{ $sale->invoice_no }} - {{ config('app.name', 'BakeryOS') }}</title>
        @fonts
        <style>
            :root { color-scheme: light; font-family: Arial, sans-serif; color: #201a16; }
            * { box-sizing: border-box; }
            body { margin: 0; background: #f5f2ee; }
            .actions { display: flex; justify-content: center; gap: 12px; padding: 20px; }
            .actions a, .actions button { border: 0; border-radius: 8px; background: #5b3a29; color: white; cursor: pointer; font-size: 15px; padding: 12px 18px; text-decoration: none; }
            .receipt { background: white; margin: 0 auto 32px; padding: 8mm 6mm; width: 80mm; }
            h1, .center { text-align: center; }
            h1 { font-family: 'Playfair Display', 'Hind Siliguri', Georgia, serif; font-size: 21px; margin: 0 0 4px; }
            .muted { color: #625a54; font-size: 12px; }
            .rule { border: 0; border-top: 1px dashed #8a817a; margin: 12px 0; }
            .meta { font-size: 12px; line-height: 1.6; }
            table { border-collapse: collapse; font-size: 12px; width: 100%; }
            th, td { padding: 5px 0; }
            th { border-bottom: 1px dashed #8a817a; text-align: left; }
            .number { text-align: right; white-space: nowrap; }
            .totals { font-size: 13px; }
            .totals div { display: flex; justify-content: space-between; padding: 3px 0; }
            .grand-total { border-top: 1px solid #201a16; font-size: 16px; font-weight: 700; margin-top: 5px; padding-top: 8px !important; }
            @media print {
                @page { size: 80mm auto; margin: 3mm; }
                body { background: white; }
                .actions { display: none; }
                .receipt { margin: 0; padding: 2mm; width: 74mm; }
            }
        </style>
    </head>
    <body>
        <div class="actions">
            <a href="/pos">Back to POS</a>
            <button type="button" onclick="window.print()">Print receipt</button>
        </div>
        <main class="receipt">
            <header class="center">
                <h1>{{ $sale->tenant->name }}</h1>
                <p class="muted">{{ $sale->branch->name }}</p>
            </header>
            <hr class="rule">
            <section class="meta">
                <div>Invoice: <strong>{{ $sale->invoice_no }}</strong></div>
                <div>Date: {{ $sale->sold_at->timezone($timezone)->format('d M Y, h:i A') }}</div>
            </section>
            <hr class="rule">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="number">Qty</th>
                        <th class="number">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>
                                {{ $item->product_name }}
                                <div class="muted">{{ $sale->currency_code }} {{ $item->unit_price }} each</div>
                            </td>
                            <td class="number">{{ $item->quantity }}</td>
                            <td class="number">{{ $sale->currency_code }} {{ $item->line_total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <hr class="rule">
            @php($payment = $sale->payments->first())
            <section class="totals">
                <div><span>Subtotal</span><span>{{ $sale->currency_code }} {{ $sale->subtotal }}</span></div>
                @if (\App\Support\Money::toPaisa($sale->discount) > 0)
                    <div><span>Discount</span><span>- {{ $sale->currency_code }} {{ $sale->discount }}</span></div>
                @endif
                <div class="grand-total"><span>Total</span><span>{{ $sale->currency_code }} {{ $sale->total }}</span></div>
                <div><span>Cash</span><span>{{ $sale->currency_code }} {{ $payment?->tendered_amount ?? '0.00' }}</span></div>
                <div><span>Change</span><span>{{ $sale->currency_code }} {{ $payment?->change_amount ?? '0.00' }}</span></div>
            </section>
            <hr class="rule">
            <p class="center muted">Thank you for choosing us!</p>
        </main>
    </body>
</html>
