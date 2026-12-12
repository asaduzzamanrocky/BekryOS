<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('bin_number', 50)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->decimal('vat_rate', 5, 2)->default(0);
            $table->boolean('prices_include_vat')->default(true);
            $table->timestamps();
        });

        Schema::create('branch_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('address', 500)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('receipt_header', 500)->nullable();
            $table->string('receipt_footer', 500)->nullable();
            $table->unsignedTinyInteger('paper_width')->default(80);
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_vat')->default(true);
            $table->json('payment_methods')->nullable();
            $table->timestamps();
        });

        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('locale', 5)->nullable();
            $table->string('theme', 10)->nullable();
            $table->boolean('sound_enabled')->default(true);
            $table->unsignedTinyInteger('sound_volume')->default(40);
            $table->boolean('bangla_digits')->default(false);
            $table->timestamps();
        });

        Schema::table('tenant_users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('vat_rate', 5, 2)->default(0)->after('discount');
            $table->decimal('vat_amount', 12, 2)->default(0)->after('vat_rate');
            $table->boolean('prices_include_vat')->default(true)->after('vat_amount');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('reference', 64)->nullable()->after('method');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('reference'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn([
            'vat_rate', 'vat_amount', 'prices_include_vat',
        ]));
        Schema::table('tenant_users', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('branch_settings');
        Schema::dropIfExists('tenant_settings');
    }
};
