<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            $table->string('receipt_language', 5)->default('en')->after('paper_width');
        });
    }

    public function down(): void
    {
        Schema::table('branch_settings', fn (Blueprint $table) => $table->dropColumn('receipt_language'));
    }
};
