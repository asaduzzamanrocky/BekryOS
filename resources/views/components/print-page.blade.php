@props(['title', 'width' => 80, 'back', 'backLabel', 'printLabel', 'lang' => null])
{{-- A till-roll page. Always light, because it is made for paper. --}}
<!DOCTYPE html>
<html lang="{{ $lang ?? str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} - {{ config('app.name', 'BakeryOS') }}</title>
        @fonts
        <style>
            :root { color-scheme: light; font-family: 'Inter', 'Hind Siliguri', Arial, sans-serif; color: #201a16; }
            :root:lang(bn) { font-family: 'Hind Siliguri', 'Inter', Arial, sans-serif; }
            * { box-sizing: border-box; }
            body { margin: 0; background: #f5f2ee; }
            .actions { display: flex; justify-content: center; gap: 12px; padding: 20px; }
            .actions a, .actions button { border: 0; border-radius: 8px; background: #5b3a29; color: white; cursor: pointer; font: inherit; font-size: 15px; min-height: 44px; padding: 12px 18px; text-decoration: none; }
            .actions :focus-visible { outline: 3px solid #b45309; outline-offset: 2px; }
            .receipt { background: white; margin: 0 auto 32px; padding: 8mm 6mm; width: {{ $width }}mm; max-width: 100%; overflow-wrap: anywhere; }
            h1, h2, .center { text-align: center; }
            h1 { font-family: 'Playfair Display', 'Hind Siliguri', Georgia, serif; font-size: 21px; margin: 0 0 4px; }
            h2 { font-size: 14px; margin: 0 0 4px; }
            p { margin: 4px 0; }
            .logo { display: block; margin: 0 auto 8px; max-height: 22mm; max-width: 60%; }
            .muted { color: #625a54; font-size: 12px; }
            .pre { white-space: pre-line; }
            .rule { border: 0; border-top: 1px dashed #8a817a; margin: 12px 0; }
            .meta { font-size: 12px; line-height: 1.6; }
            table { border-collapse: collapse; font-size: 12px; width: 100%; }
            th, td { padding: 5px 0; vertical-align: top; }
            th { border-bottom: 1px dashed #8a817a; text-align: left; }
            .number { text-align: right; white-space: nowrap; padding-left: 6px; }
            .totals { font-size: 13px; }
            .totals div { display: flex; justify-content: space-between; gap: 8px; padding: 3px 0; }
            .totals span:last-child { text-align: right; white-space: nowrap; }
            .grand-total { border-top: 1px solid #201a16; font-size: 16px; font-weight: 700; margin-top: 5px; padding-top: 8px !important; }
            @if ($width === 58)
                .receipt { padding: 5mm 3mm; }
                h1 { font-size: 17px; }
                table, .totals { font-size: 11px; }
                .grand-total { font-size: 14px; }
            @endif
            @media print {
                @page { size: {{ $width }}mm auto; margin: 3mm; }
                body { background: white; }
                .actions { display: none; }
                .receipt { margin: 0; padding: 1mm; width: {{ $width - 6 }}mm; }
            }
        </style>
    </head>
    <body>
        <div class="actions">
            <a href="{{ $back }}">{{ $backLabel }}</a>
            <button type="button" onclick="window.print()">{{ $printLabel }}</button>
        </div>
        <main class="receipt">
            {{ $slot }}
        </main>
    </body>
</html>
