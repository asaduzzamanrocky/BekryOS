<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('branches')->get(['id', 'tenant_id']) as $branch) {
            $exists = DB::table('accounting_accounts')
                ->where('tenant_id', $branch->tenant_id)
                ->where('branch_id', $branch->id)
                ->where('code', '1100')
                ->exists();
            if (! $exists) {
                DB::table('accounting_accounts')->insert([
                    'tenant_id' => $branch->tenant_id,
                    'branch_id' => $branch->id,
                    'code' => '1100',
                    'name' => 'COD receivable',
                    'type' => 'Asset',
                    'subtype' => 'cod_receivable',
                    'is_cash' => false,
                    'is_active' => true,
                    'is_system' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Retain seeded accounts because journal entries may already reference them.
    }
};
