<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_riders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('phone', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['branch_id', 'phone']);
        });

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('zone_id')->nullable()->constrained('delivery_zones')->nullOnDelete();
            $table->foreignId('rider_id')->nullable()->constrained('delivery_riders')->nullOnDelete();
            $table->string('order_type', 20);
            $table->string('customer_name', 100);
            $table->string('customer_phone', 30);
            $table->string('address', 500)->nullable();
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->timestamp('scheduled_at')->nullable();
            $table->string('time_slot', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('payment_mode', 20)->default('paid');
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->timestamp('cod_settled_at')->nullable();
            $table->string('courier_name', 100)->nullable();
            $table->string('tracking_id', 100)->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamps();
            $table->index(['tenant_id', 'branch_id', 'status']);
        });

        Schema::create('delivery_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at');
            $table->index(['delivery_order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_status_history');
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('delivery_riders');
    }
};
