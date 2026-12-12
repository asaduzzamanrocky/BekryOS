<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('branch_settings', 'payment_methods')) {
            return;
        }

        foreach (DB::table('branch_settings')->whereNotNull('payment_methods')->get(['branch_id', 'payment_methods']) as $settings) {
            $storedMethods = is_string($settings->payment_methods)
                ? (json_decode($settings->payment_methods, true) ?: [])
                : (array) $settings->payment_methods;
            $branch = DB::table('branches')->where('id', $settings->branch_id)->first(['id', 'tenant_id']);
            if (! $branch) {
                continue;
            }

            foreach ($storedMethods as $code => $stored) {
                if (! is_array($stored)) {
                    continue;
                }

                $methodId = DB::table('payment_methods')
                    ->where('tenant_id', $branch->tenant_id)
                    ->where('code', $code)
                    ->value('id');
                if (! $methodId) {
                    $methodId = DB::table('payment_methods')->insertGetId([
                        'tenant_id' => $branch->tenant_id,
                        'code' => $code,
                        'name_en' => ucwords(str_replace('_', ' ', $code)),
                        'name_bn' => ucwords(str_replace('_', ' ', $code)),
                        'type' => isset($stored['number']) ? 'mobile_wallet' : 'bank',
                        'wallet_number' => $stored['number'] ?? null,
                        'account_kind' => $stored['account_type'] ?? null,
                        'fee_percent' => 0,
                        'customer_pays_fee' => false,
                        'requires_trx_id' => isset($stored['number']),
                        'sort_order' => 100,
                        'is_system' => false,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('branch_payment_methods')->updateOrInsert(
                    ['branch_id' => $branch->id, 'payment_method_id' => $methodId],
                    [
                        'is_active' => (bool) ($stored['enabled'] ?? false),
                        'wallet_number_override' => $stored['number'] ?? null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }
        }

        Schema::table('branch_settings', function (Blueprint $table) {
            $table->dropColumn('payment_methods');
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            $table->json('payment_methods')->nullable();
        });

        foreach (DB::table('branches')->get(['id']) as $branch) {
            $methods = DB::table('branch_payment_methods')
                ->join('payment_methods', 'payment_methods.id', '=', 'branch_payment_methods.payment_method_id')
                ->where('branch_payment_methods.branch_id', $branch->id)
                ->get([
                    'payment_methods.code',
                    'payment_methods.wallet_number',
                    'payment_methods.account_kind',
                    'branch_payment_methods.is_active',
                    'branch_payment_methods.wallet_number_override',
                ])
                ->mapWithKeys(fn ($method): array => [$method->code => [
                    'enabled' => (bool) $method->is_active,
                    'number' => $method->wallet_number_override ?? $method->wallet_number,
                    'account_type' => $method->account_kind,
                ]])
                ->all();
            DB::table('branch_settings')
                ->where('branch_id', $branch->id)
                ->update(['payment_methods' => json_encode($methods)]);
        }
    }
};
