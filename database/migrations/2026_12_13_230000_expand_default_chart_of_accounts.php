<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $accounts = [
            ['1000', 'Cash', 'Asset', 'cash'],
            ['1010', 'Bank', 'Asset', 'bank'],
            ['1020', 'bKash', 'Asset', 'mobile_wallet'],
            ['1030', 'Nagad', 'Asset', 'mobile_wallet'],
            ['1040', 'Rocket', 'Asset', 'mobile_wallet'],
            ['1050', 'Card clearing', 'Asset', 'card_clearing'],
            ['1200', 'Inventory', 'Asset', 'inventory'],
            ['2100', 'VAT payable', 'Liability', 'vat_payable'],
            ['3000', 'Owner equity', 'Equity', 'equity'],
            ['4000', 'Sales revenue', 'Income', 'sales'],
            ['4100', 'Delivery income', 'Income', 'delivery_income'],
            ['4900', 'Other income', 'Income', 'other_income'],
            ['5100', 'Cost of goods and wastage', 'Expense', 'wastage'],
            ['6000', 'General expense', 'Expense', 'expense'],
            ['6900', 'Cash over/short', 'Expense', 'cash_over_short'],
        ];

        foreach (DB::table('branches')->get(['id', 'tenant_id']) as $branch) {
            foreach ($accounts as [$code, $name, $type, $subtype]) {
                $exists = DB::table('accounting_accounts')
                    ->where('tenant_id', $branch->tenant_id)
                    ->where('branch_id', $branch->id)
                    ->where('code', $code)
                    ->exists();
                if (! $exists) {
                    DB::table('accounting_accounts')->insert([
                        'tenant_id' => $branch->tenant_id,
                        'branch_id' => $branch->id,
                        'code' => $code,
                        'name' => $name,
                        'type' => $type,
                        'subtype' => $subtype,
                        'is_cash' => in_array($subtype, ['cash', 'bank', 'mobile_wallet', 'card_clearing'], true),
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            foreach (['1020' => 'bkash', '1030' => 'nagad', '1040' => 'rocket', '1050' => 'card'] as $code => $methodCode) {
                $accountId = DB::table('accounting_accounts')
                    ->where('tenant_id', $branch->tenant_id)
                    ->where('branch_id', $branch->id)
                    ->where('code', $code)
                    ->value('id');
                if ($accountId) {
                    DB::table('payment_methods')
                        ->where('tenant_id', $branch->tenant_id)
                        ->where('code', $methodCode)
                        ->update(['accounting_account_id' => $accountId]);
                }
            }
            $cashId = DB::table('accounting_accounts')->where('tenant_id', $branch->tenant_id)->where('branch_id', $branch->id)->where('code', '1000')->value('id');
            DB::table('payment_methods')->where('tenant_id', $branch->tenant_id)->where('code', 'cash')->update(['accounting_account_id' => $cashId]);
            $cardId = DB::table('accounting_accounts')->where('tenant_id', $branch->tenant_id)->where('branch_id', $branch->id)->where('code', '1050')->value('id');
            DB::table('payment_methods')->where('tenant_id', $branch->tenant_id)->where('code', 'card')->update(['accounting_account_id' => $cardId]);
        }
    }

    public function down(): void
    {
        // Chart expansion is additive and retained for existing data.
    }
};
