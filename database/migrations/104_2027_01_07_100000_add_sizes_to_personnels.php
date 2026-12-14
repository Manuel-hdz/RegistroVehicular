<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tallas de ropa y calzado de trabajo para la hoja de expediente. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->string('overall_size', 10)->nullable();
            $table->string('safety_boot_size', 10)->nullable();
            $table->string('rubber_boot_size', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->dropColumn(['overall_size', 'safety_boot_size', 'rubber_boot_size']);
        });
    }
};
