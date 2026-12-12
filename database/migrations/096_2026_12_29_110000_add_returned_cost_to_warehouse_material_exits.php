<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->decimal('returned_cost', 14, 2)->default(0);
        });

        // Devoluciones registradas antes de esta columna.
        DB::statement('UPDATE warehouse_material_exits SET returned_cost = (
            SELECT COALESCE(SUM(m.quantity * COALESCE(m.unit_cost, 0)), 0) FROM warehouse_entry_materials m WHERE m.returned_exit_id = warehouse_material_exits.id
        ) WHERE id IN (SELECT returned_exit_id FROM warehouse_entry_materials WHERE returned_exit_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->dropColumn('returned_cost');
        });
    }
};
