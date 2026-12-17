<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Datos para encontrar la pieza al requisitar: fabricante, su número de parte y modelos de equipo compatibles. */
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('brand', 80)->nullable();
            $table->string('part_number', 60)->nullable()->index();
            $table->string('compatible_models', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->dropIndex(['part_number']);
            $table->dropColumn(['brand', 'part_number', 'compatible_models']);
        });
    }
};
