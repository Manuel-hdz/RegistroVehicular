<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Trabajador que recibe material de almacén (EPP) o equipo de sistemas, para verlo en su expediente. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['warehouse_material_exits', 'equipment_custodies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['warehouse_material_exits', 'equipment_custodies'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropConstrainedForeignId('personnel_id');
            });
        }
    }
};
