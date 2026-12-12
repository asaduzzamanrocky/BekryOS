<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_parcels') && Schema::hasTable('delivery_orders')) {
            foreach (DB::table('delivery_parcels')->get() as $parcel) {
                $exists = DB::table('delivery_orders')
                    ->where('tenant_id', $parcel->tenant_id)
                    ->where('branch_id', $parcel->branch_id)
                    ->where('tracking_id', $parcel->tracking_id)
                    ->where('courier_name', $parcel->courier_name)
                    ->exists();
                if (! $exists) {
                    DB::table('delivery_orders')->insert([
                        'tenant_id' => $parcel->tenant_id,
                        'branch_id' => $parcel->branch_id,
                        'sale_id' => null,
                        'zone_id' => null,
                        'rider_id' => null,
                        'order_type' => 'delivery',
                        'customer_name' => $parcel->courier_name,
                        'customer_phone' => '',
                        'address' => null,
                        'delivery_charge' => $parcel->charge,
                        'scheduled_at' => null,
                        'time_slot' => null,
                        'note' => null,
                        'payment_mode' => 'paid',
                        'cod_amount' => $parcel->cod_amount,
                        'cod_settled_at' => null,
                        'courier_name' => $parcel->courier_name,
                        'tracking_id' => $parcel->tracking_id,
                        'status' => in_array($parcel->status, ['pending', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'returned', 'cancelled'], true)
                            ? $parcel->status
                            : ($parcel->status === 'on_the_way' ? 'out_for_delivery' : 'pending'),
                        'created_at' => $parcel->created_at,
                        'updated_at' => $parcel->updated_at,
                    ]);
                }
            }
            Schema::dropIfExists('delivery_parcels');
        }

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_en', 100);
            $table->string('name_bn', 100);
            $table->string('type', 20);
            $table->string('icon_path')->nullable();
            $table->string('qr_path')->nullable();
            $table->string('wallet_number', 30)->nullable();
            $table->string('account_kind', 20)->nullable();
            $table->decimal('fee_percent', 5, 2)->default(0);
            $table->boolean('customer_pays_fee')->default(false);
            $table->boolean('requires_trx_id')->default(false);
            $table->foreignId('accounting_account_id')->nullable()->constrained('accounting_accounts')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('branch_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_method_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('wallet_number_override', 30)->nullable();
            $table->timestamps();
            $table->unique(['branch_id', 'payment_method_id']);
        });

        foreach (DB::table('tenants')->get(['id']) as $tenant) {
            $systems = [
                ['cash', 'Cash', 'নগদ', 'cash', 1000, 'বনজ'],
                ['card', 'Card', 'কার্ড', 'card', 1050, 'কার্ড ক্লিয়ারিং'],
                ['bkash', 'bKash', 'বিকাশ', 'mobile_wallet', 1020, 'বিকাশ'],
                ['nagad', 'Nagad', 'নগদ', 'mobile_wallet', 1030, 'নগদ'],
                ['rocket', 'Rocket', 'রকেট', 'mobile_wallet', 1040, 'রকেট'],
            ];
            foreach ($systems as $index => [$code, $en, $bn, $type, $accountCode, $accountName]) {
                $methodId = DB::table('payment_methods')->insertGetId([
                    'tenant_id' => $tenant->id,
                    'code' => $code,
                    'name_en' => $en,
                    'name_bn' => $bn,
                    'type' => $type,
                    'wallet_number' => null,
                    'account_kind' => null,
                    'fee_percent' => 0,
                    'customer_pays_fee' => false,
                    'requires_trx_id' => $type === 'mobile_wallet',
                    'accounting_account_id' => null,
                    'sort_order' => $index,
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach (DB::table('branches')->where('tenant_id', $tenant->id)->get(['id']) as $branch) {
                    $settings = DB::table('branch_settings')->where('branch_id', $branch->id)->value('payment_methods');
                    $stored = is_string($settings) ? (json_decode($settings, true) ?: []) : (array) $settings;
                    DB::table('branch_payment_methods')->insert([
                        'branch_id' => $branch->id,
                        'payment_method_id' => $methodId,
                        'is_active' => $code === 'cash' ? true : (bool) ($stored[$code]['enabled'] ?? false),
                        'wallet_number_override' => $stored[$code]['number'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_payment_methods');
        Schema::dropIfExists('payment_methods');
    }
};
