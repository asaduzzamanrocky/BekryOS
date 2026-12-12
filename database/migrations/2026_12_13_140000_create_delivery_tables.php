<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('driver', 20);
            $table->boolean('is_enabled')->default(false);
            // Encrypted by the model.
            $table->text('credentials')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'driver']);
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('charge', 12, 2);
            $table->timestamps();

            $table->unique(['branch_id', 'name']);
        });

        Schema::create('delivery_parcels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('driver', 20);
            $table->string('courier_name', 100);
            $table->string('tracking_id', 100)->nullable();
            $table->decimal('charge', 12, 2);
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->string('status', 20);
            $table->timestamps();

            $table->index(['tenant_id', 'branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_parcels');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('delivery_partners');
    }
};
