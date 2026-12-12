<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->string('type', 20);
            $table->string('subtype', 30)->nullable();
            $table->boolean('is_cash')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'code']);
        });

        Schema::create('accounting_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('reversal_of_id')->nullable()->constrained('accounting_entries')->restrictOnDelete();
            $table->string('entry_no', 40);
            $table->string('source_type', 50);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('description', 500);
            $table->timestamp('posted_at');
            $table->timestamps();
            $table->unique(['tenant_id', 'entry_no']);
            $table->index(['tenant_id', 'branch_id', 'posted_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('accounting_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('accounting_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounting_accounts')->restrictOnDelete();
            $table->decimal('debit', 12, 2)->default(0);
            $table->decimal('credit', 12, 2)->default(0);
            $table->timestamps();
            $table->index(['account_id', 'entry_id']);
        });

        $defaults = [
            ['1000', 'Cash', 'Asset', 'cash', true],
            ['1010', 'Bank', 'Asset', 'bank', true],
            ['1020', 'bKash', 'Asset', 'mobile_wallet', true],
            ['1030', 'Nagad', 'Asset', 'mobile_wallet', true],
            ['1040', 'Rocket', 'Asset', 'mobile_wallet', true],
            ['2000', 'Accounts Payable', 'Liability', 'payable', false],
            ['3000', 'Opening Equity', 'Equity', 'equity', false],
            ['4000', 'Sales Revenue', 'Income', 'sales', false],
            ['5000', 'Cost of Goods Sold', 'Expense', 'cogs', false],
            ['5100', 'Wastage', 'Expense', 'wastage', false],
            ['5200', 'Operating Expenses', 'Expense', 'expense', false],
        ];

        foreach (DB::table('branches')->get(['id', 'tenant_id']) as $branch) {
            foreach ($defaults as [$code, $name, $type, $subtype, $isCash]) {
                DB::table('accounting_accounts')->insert([
                    'tenant_id' => $branch->tenant_id,
                    'branch_id' => $branch->id,
                    'code' => $code,
                    'name' => $name,
                    'type' => $type,
                    'subtype' => $subtype,
                    'is_cash' => $isCash,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_lines');
        Schema::dropIfExists('accounting_entries');
        Schema::dropIfExists('accounting_accounts');
    }
};
