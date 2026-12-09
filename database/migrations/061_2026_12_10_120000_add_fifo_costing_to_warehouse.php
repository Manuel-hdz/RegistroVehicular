<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada partida de entrada es una capa de costo (PEPS): costo, moneda y cantidad que le queda.
        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->string('currency', 3)->default('MXN');
            $table->decimal('remaining_quantity', 12, 2)->default(0);
        });

        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('total_cost', 14, 2)->nullable();
            $table->string('currency', 3)->nullable();
        });

        // Qué capas consumió cada salida.
        Schema::create('warehouse_exit_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_material_exit_id')->constrained('warehouse_material_exits')->cascadeOnDelete();
            $table->foreignId('warehouse_entry_material_id')->nullable()->constrained('warehouse_entry_materials')->nullOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_cost', 14, 4);
            $table->string('currency', 3)->default('MXN');
            $table->timestamps();
        });

        // Costo inicial de lo ya capturado: precio del pedido si vino de uno; si no, el costo del material.
        // Las salidas anteriores se reparten con: php artisan almacen:recalcular-costos --aplicar
        DB::table('warehouse_entry_materials')->orderBy('id')->chunkById(500, function ($rows) {
            $items = DB::table('purchase_order_items as i')->join('purchase_orders as o', 'o.id', '=', 'i.purchase_order_id')
                ->whereIn('i.id', $rows->pluck('purchase_order_item_id')->filter())
                ->get(['i.id', 'i.unit_price', 'o.currency'])->keyBy('id');
            $parts = DB::table('parts')->whereIn('id', $rows->pluck('part_id'))->get(['id', 'unit_cost', 'currency'])->keyBy('id');
            foreach ($rows as $row) {
                $item = $row->purchase_order_item_id ? $items->get($row->purchase_order_item_id) : null;
                $part = $parts->get($row->part_id);
                DB::table('warehouse_entry_materials')->where('id', $row->id)->update([
                    'unit_cost' => $item?->unit_price ?? $part?->unit_cost ?? 0,
                    'currency' => $item?->currency ?? ($part?->currency ?: 'MXN'),
                    'remaining_quantity' => $row->quantity,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_exit_costs');
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->dropColumn(['unit_cost', 'total_cost', 'currency']);
        });
        Schema::table('warehouse_entry_materials', function (Blueprint $table) {
            $table->dropColumn(['unit_cost', 'currency', 'remaining_quantity']);
        });
    }
};
