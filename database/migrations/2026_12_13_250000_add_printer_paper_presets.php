<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branch_settings', function (Blueprint $table) {
            $table->string('paper_preset', 20)->default('80');
            $table->decimal('paper_width_mm', 6, 2)->nullable();
            $table->decimal('paper_height_mm', 6, 2)->nullable();
            $table->decimal('paper_margin_mm', 5, 2)->default(3);
            $table->string('font_size', 10)->default('m');
            $table->string('logo_size', 10)->default('m');
            $table->unsignedTinyInteger('copies')->default(1);
            $table->boolean('auto_print')->default(false);
            $table->unsignedSmallInteger('characters_per_line')->default(42);
        });
    }
    public function down(): void
    {
        Schema::table('branch_settings', fn (Blueprint $table) => $table->dropColumn([
            'paper_preset','paper_width_mm','paper_height_mm','paper_margin_mm','font_size','logo_size','copies','auto_print','characters_per_line',
        ]));
    }
};
