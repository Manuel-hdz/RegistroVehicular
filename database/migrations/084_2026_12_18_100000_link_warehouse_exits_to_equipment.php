<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** La salida de almacén se liga al equipo y, opcionalmente, a la orden de trabajo: así la refacción entra a su costo real. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('repair_id')->nullable()->constrained('repairs')->nullOnDelete();
        });

        // Salidas anteriores: el equipo venía como texto "IDENTIFICADOR · nombre" (o solo el identificador).
        foreach (DB::table('vehicles')->whereNotNull('identifier')->where('identifier', '!=', '')->get(['id', 'identifier']) as $vehicle) {
            DB::table('warehouse_material_exits')->whereNull('vehicle_id')
                ->where(fn ($q) => $q->where('equipment', $vehicle->identifier)->orWhere('equipment', 'like', $vehicle->identifier.' %'))
                ->update(['vehicle_id' => $vehicle->id]);
        }
    }

    public function down(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('repair_id');
            $table->dropConstrainedForeignId('vehicle_id');
        });
    }
};
