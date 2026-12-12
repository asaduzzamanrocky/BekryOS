<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entry_id')->constrained('accounting_entries')->restrictOnDelete();
            $table->foreignId('reversal_entry_id')->nullable()->constrained('accounting_entries')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('category', 100)->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('occurred_on');
            $table->string('note', 500)->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'kind', 'occurred_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_transactions');
    }
};
