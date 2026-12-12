<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['branch_id', 'name']);
        });

        Schema::create('cash_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('register_id')->constrained('cash_registers')->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('opened_at');
            $table->decimal('opening_cash', 12, 2);
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->nullable();
            $table->string('status', 10)->default('open');
            $table->string('notes', 500)->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            // Filled only while the shift is open. The unique indexes ignore NULL, so the
            // database itself allows one open shift per register and per person in a branch.
            $table->unsignedBigInteger('open_register_id')->nullable()->unique();
            $table->unsignedBigInteger('open_user_id')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'open_user_id']);
            $table->index(['tenant_id', 'branch_id', 'opened_at']);
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('cash_shifts')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');

            $table->index(['shift_id', 'type']);
        });

        // Sales made before shifts existed keep a null shift.
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('shift_id')->nullable()->after('branch_id')->constrained('cash_shifts')->restrictOnDelete();
        });

        Schema::table('branch_settings', function (Blueprint $table) {
            $table->decimal('cash_out_limit', 12, 2)->default(1000);
        });

        Schema::table('tenant_users', function (Blueprint $table) {
            $table->string('approval_pin')->nullable();
        });

        foreach (DB::table('branches')->get(['id', 'tenant_id']) as $branch) {
            DB::table('cash_registers')->insert([
                'tenant_id' => $branch->tenant_id,
                'branch_id' => $branch->id,
                'name' => 'Register 1',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tenant_users', fn (Blueprint $table) => $table->dropColumn('approval_pin'));
        Schema::table('branch_settings', fn (Blueprint $table) => $table->dropColumn('cash_out_limit'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropConstrainedForeignId('shift_id'));
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('cash_shifts');
        Schema::dropIfExists('cash_registers');
    }
};
