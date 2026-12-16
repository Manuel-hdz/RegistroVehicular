<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Evaluación de proveedores (criterios de SISAD): entrega, producto/servicio y certificado de calidad.
        Schema::create('supplier_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedTinyInteger('delivery_points');
            $table->unsignedTinyInteger('quality_points');
            $table->unsignedTinyInteger('certificate_points');
            $table->unsignedTinyInteger('total_points');
            $table->text('comments')->nullable();
            $table->date('evaluated_on');
            $table->foreignId('evaluated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('legacy_source', 20)->nullable();
            $table->timestamps();
            $table->index(['supplier_id', 'evaluated_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_evaluations');
    }
};
