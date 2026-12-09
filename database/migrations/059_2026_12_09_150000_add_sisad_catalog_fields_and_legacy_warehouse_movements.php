<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', function (Blueprint $table) {
            $table->string('legacy_code', 30)->nullable()->unique();
            $table->string('unit', 20)->nullable();
            $table->string('category', 100)->nullable();
            $table->string('line', 60)->nullable();
            $table->decimal('min_stock', 12, 2)->nullable();
            $table->decimal('max_stock', 12, 2)->nullable();
            $table->string('barcode', 40)->nullable();
            $table->string('currency', 10)->nullable();
        });

        // Historial de entradas y salidas de SISAD, solo para consulta: no afecta existencias.
        Schema::create('legacy_warehouse_movements', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('folio', 20);
            $table->date('moved_on');
            $table->string('material_code', 30)->nullable();
            $table->foreignId('part_id')->nullable()->constrained('parts')->nullOnDelete();
            $table->string('material_name', 150);
            $table->string('unit', 20)->nullable();
            $table->decimal('quantity', 14, 4);
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('total_cost', 14, 2)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('counterpart', 120)->nullable();
            $table->string('destination', 120)->nullable();
            $table->string('department', 60)->nullable();
            $table->string('document', 40)->nullable();
            $table->string('related_folio', 20)->nullable();
            $table->string('equipment', 30)->nullable();
            $table->timestamps();
            $table->index(['type', 'moved_on']);
            $table->index('material_code');
            $table->index('folio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_warehouse_movements');
        Schema::table('parts', function (Blueprint $table) {
            $table->dropUnique(['legacy_code']);
            $table->dropColumn(['legacy_code', 'unit', 'category', 'line', 'min_stock', 'max_stock', 'barcode', 'currency']);
        });
    }
};
