<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('driver', 20)->default('log');
            // Encrypted by the model.
            $table->text('credentials')->nullable();
            $table->string('sender_id', 20)->nullable();
            $table->string('language', 5)->default('en');
            $table->string('owner_phone', 20)->nullable();
            $table->string('summary_time', 5)->default('21:00');
            $table->date('last_summary_on')->nullable();
            $table->json('templates')->nullable();
            $table->timestamps();
        });

        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('template', 30)->nullable();
            $table->string('driver', 20);
            $table->string('to', 20);
            $table->text('message');
            $table->string('status', 10);
            $table->string('provider_response', 500)->nullable();
            $table->decimal('cost', 10, 4)->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'id']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('customer_name', 100)->nullable();
            $table->string('customer_phone', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn(['customer_name', 'customer_phone']));
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('sms_settings');
    }
};
