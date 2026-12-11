<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Llantas como componentes: costo de compra y posición en el equipo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('components', function (Blueprint $table) {
            $table->decimal('cost', 12, 2)->nullable()->after('expected_life_hours'); // costo de compra en MXN
        });
        Schema::table('component_installs', function (Blueprint $table) {
            $table->string('position', 10)->nullable()->after('vehicle_id');
        });
    }

    public function down(): void
    {
        Schema::table('component_installs', function (Blueprint $table) {
            $table->dropColumn('position');
        });
        Schema::table('components', function (Blueprint $table) {
            $table->dropColumn('cost');
        });
    }
};
