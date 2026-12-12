<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'track_stock')) {
                $table->boolean('track_stock')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('products', 'shelf_life_hours')) {
                $table->unsignedInteger('shelf_life_hours')->nullable()->after('track_stock');
            }
            if (! Schema::hasColumn('products', 'stock_unit')) {
                $table->string('stock_unit', 20)->default('piece')->after('shelf_life_hours');
            }
        });

        Schema::table('product_branch_prices', function (Blueprint $table) {
            if (! Schema::hasColumn('product_branch_prices', 'low_stock_alert')) {
                $table->decimal('low_stock_alert', 12, 3)->default(0)->after('price');
            }
        });

        Schema::create('production_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('batch_no', 50);
            $table->decimal('quantity', 12, 3);
            $table->decimal('quantity_remaining', 12, 3);
            $table->timestamp('manufactured_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->decimal('cost_per_unit', 12, 2)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->unique(['branch_id', 'batch_no']);
            $table->index(['branch_id', 'product_id', 'expires_at']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained('production_batches')->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('source_type', 50)->nullable();
            $table->string('type', 30);
            $table->decimal('quantity', 12, 3);
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at');
            $table->index(['tenant_id', 'branch_id', 'product_id', 'created_at']);
            $table->index(['batch_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('production_batches');
        Schema::table('product_branch_prices', fn (Blueprint $table) => $table->dropColumn('low_stock_alert'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['track_stock', 'shelf_life_hours', 'stock_unit']));
    }
};
