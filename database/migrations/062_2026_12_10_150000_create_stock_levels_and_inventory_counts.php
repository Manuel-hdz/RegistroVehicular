<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mínimo y máximo de cada material en cada almacén.
        Schema::create('warehouse_stock_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cost_center_id')->constrained('cost_centers')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->decimal('min_quantity', 12, 2)->default(0);
            $table->decimal('max_quantity', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['cost_center_id', 'part_id']);
        });

        // Liga la partida de requisición con el material del almacén (para no requisitar dos veces).
        Schema::table('requisition_items', function (Blueprint $table) {
            $table->foreignId('part_id')->nullable()->constrained('parts')->nullOnDelete();
        });

        Schema::create('inventory_counts', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->foreignId('cost_center_id')->constrained('cost_centers');
            $table->string('status', 20)->default('counting');
            $table->string('description', 180)->nullable();
            $table->string('category', 100)->nullable();
            $table->foreignId('started_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('applied_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('applied_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_count_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_count_id')->constrained('inventory_counts')->cascadeOnDelete();
            $table->foreignId('part_id')->constrained('parts')->cascadeOnDelete();
            $table->decimal('system_quantity', 12, 2);
            $table->decimal('counted_quantity', 12, 2)->nullable();
            $table->decimal('adjustment_quantity', 12, 2)->nullable();
            $table->string('comments', 255)->nullable();
            $table->timestamps();
            $table->unique(['inventory_count_id', 'part_id']);
        });

        Schema::table('warehouse_entries', function (Blueprint $table) {
            $table->foreignId('inventory_count_id')->nullable()->constrained('inventory_counts')->nullOnDelete();
        });
        Schema::table('warehouse_material_exits', function (Blueprint $table) {
            $table->foreignId('inventory_count_id')->nullable()->constrained('inventory_counts')->nullOnDelete();
        });

        // Mínimos y máximos que vinieron de SISAD: van al almacén de Indirectos Matriz.
        $matriz = DB::table('cost_centers')->where('code', 'INDIRECTOS-MATRIZ')->value('id');
        if ($matriz) {
            DB::table('parts')->where(fn ($q) => $q->where('min_stock', '>', 0)->orWhere('max_stock', '>', 0))
                ->orderBy('id')->chunkById(500, function ($parts) use ($matriz) {
                    DB::table('warehouse_stock_levels')->insertOrIgnore($parts->map(fn ($part) => [
                        'cost_center_id' => $matriz, 'part_id' => $part->id,
                        'min_quantity' => $part->min_stock ?? 0, 'max_quantity' => $part->max_stock ?? 0,
                        'created_at' => now(), 'updated_at' => now(),
                    ])->all());
                });
        }
    }

    public function down(): void
    {
        Schema::table('warehouse_material_exits', fn (Blueprint $table) => $table->dropConstrainedForeignId('inventory_count_id'));
        Schema::table('warehouse_entries', fn (Blueprint $table) => $table->dropConstrainedForeignId('inventory_count_id'));
        Schema::dropIfExists('inventory_count_lines');
        Schema::dropIfExists('inventory_counts');
        Schema::table('requisition_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('part_id'));
        Schema::dropIfExists('warehouse_stock_levels');
    }
};
