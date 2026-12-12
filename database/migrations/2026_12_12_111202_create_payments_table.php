<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->string('method', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('tendered_amount', 12, 2);
            $table->decimal('change_amount', 12, 2);
            $table->char('currency_code', 3);
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
