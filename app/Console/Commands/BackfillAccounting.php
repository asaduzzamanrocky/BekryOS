<?php

namespace App\Console\Commands;

use App\Models\Sale;
use App\Services\Accounting;
use App\Services\AccountResolver;
use App\Support\Money;
use Illuminate\Console\Command;

class BackfillAccounting extends Command
{
    protected $signature = 'accounting:backfill';
    protected $description = 'Post missing accounting entries for existing sales';

    public function handle(Accounting $accounting, AccountResolver $resolver): int
    {
        $count = 0;
        Sale::query()->with(['payments', 'tenant', 'branch'])->chunkById(100, function ($sales) use ($accounting, $resolver, &$count) {
            foreach ($sales as $sale) {
                $payment = $sale->payments->first();
                $code = $payment?->method ?? 'cash';
                $total = Money::fromPaisa(Money::toPaisa((string) $sale->total));
                $asset = $resolver->payment($sale->tenant_id, $sale->branch_id, $code);
                $salesAccount = $resolver->sales($sale->tenant_id, $sale->branch_id);
                $vatPaisa = Money::toPaisa((string) $sale->vat_amount);
                $lines = [['account_id' => $asset->id, 'debit' => $total]];
                $salesPaisa = Money::toPaisa((string) $sale->total) - $vatPaisa;
                $lines[] = ['account_id' => $salesAccount->id, 'credit' => Money::fromPaisa(max(0, $salesPaisa))];
                if ($vatPaisa > 0) {
                    $lines[] = ['account_id' => $resolver->vat($sale->tenant_id, $sale->branch_id)->id, 'credit' => Money::fromPaisa($vatPaisa)];
                }
                $before = $count;
                $accounting->post($sale->tenant_id, $sale->branch_id, null, 'sale', $sale->id,
                    'Backfill POS sale '.$sale->invoice_no, $lines);
                $count++;
            }
        });
        $this->info("Accounting backfill complete. Reviewed {$count} sales.");
        return self::SUCCESS;
    }
}
